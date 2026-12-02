<?php

namespace App\Services;

use App\Models\Hr\Attendance;
use App\Models\Hr\Employee;
use App\Models\Hr\Holiday;
use App\Models\Hr\HrPolicy;
use App\Models\Hr\Leave;
use App\Models\Hr\Shift;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AttendanceMetricsService
{
    /**
     * Resolve effective shift start, end, grace period, and standard hours for an employee on a specific date.
     */
    public function resolveShiftWindow(Employee $employee, string $dateYmd, ?Shift $defaultShift = null): array
    {
        $shift = $employee->shift ?? $defaultShift ?? Shift::getDefault();

        $rawStart = $employee->custom_start_time
            ?: ($shift && $shift->start_time ? Carbon::parse($shift->start_time)->format('H:i:s') : '08:30:00');
        $rawEnd = $employee->custom_end_time
            ?: ($shift && $shift->end_time ? Carbon::parse($shift->end_time)->format('H:i:s') : '18:00:00');

        $startHis = Carbon::parse($rawStart)->format('H:i:s');
        $endHis = Carbon::parse($rawEnd)->format('H:i:s');

        $shiftStart = Carbon::parse($dateYmd . ' ' . $startHis);
        $shiftEnd = Carbon::parse($dateYmd . ' ' . $endHis);
        $isNightShift = false;

        if ($shiftEnd->lte($shiftStart)) {
            $shiftEnd->addDay();
            $isNightShift = true;
        }

        $graceMinutes = (int) $employee->getGraceMinutes();
        $graceEnd = $shiftStart->copy()->addMinutes($graceMinutes);

        $standardHours = 9.0;
        if (! $employee->custom_start_time && ! $employee->custom_end_time && $shift && floatval($shift->total_hours) > 0) {
            $standardHours = floatval($shift->total_hours);
        } else {
            $diffHours = round($shiftStart->diffInMinutes($shiftEnd) / 60, 2);
            if ($diffHours > 0) {
                $standardHours = $diffHours;
            }
        }

        return [
            'shift' => $shift,
            'start_his' => $startHis,
            'end_his' => $endHis,
            'shift_start' => $shiftStart,
            'shift_end' => $shiftEnd,
            'is_night_shift' => $isNightShift,
            'grace_minutes' => $graceMinutes,
            'grace_end' => $graceEnd,
            'standard_hours' => $standardHours,
        ];
    }

    /**
     * Parse a time or datetime string bound to the attendance record date.
     */
    public function parseAttendanceDateTime(string $dateYmd, ?string $timeVal): ?Carbon
    {
        if (empty($timeVal)) {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}/', trim($timeVal))) {
            return Carbon::parse($timeVal);
        }

        $timeOnly = Carbon::parse($timeVal)->format('H:i:s');

        return Carbon::parse($dateYmd . ' ' . $timeOnly);
    }

    /**
     * Evaluate late, early-in, early-leave, and total hours for check-in / check-out on a given date.
     */
    public function evaluateTimings(
        Employee $employee,
        string $dateYmd,
        ?string $checkInVal,
        ?string $checkOutVal,
        ?Shift $defaultShift = null
    ): array {
        $window = $this->resolveShiftWindow($employee, $dateYmd, $defaultShift);
        $shiftStart = $window['shift_start'];
        $shiftEnd = $window['shift_end'];
        $graceEnd = $window['grace_end'];

        $checkInDt = $this->parseAttendanceDateTime($dateYmd, $checkInVal);
        $checkOutDt = $this->parseAttendanceDateTime($dateYmd, $checkOutVal);

        // If night shift and check-in was recorded after midnight, align check-in to the post-midnight morning if needed
        if ($window['is_night_shift'] && $checkInDt && $checkInDt->lt($shiftStart->copy()->subHours(6))) {
            $checkInDt->addDay();
        }

        if ($checkInDt && $checkOutDt && $checkOutDt->lt($checkInDt)) {
            $checkOutDt->addDay();
        } elseif ($window['is_night_shift'] && ! $checkInDt && $checkOutDt && $checkOutDt->lt($shiftStart)) {
            $checkOutDt->addDay();
        }

        $isLate = false;
        $lateMinutes = 0;
        $isEarlyIn = false;
        $earlyInMinutes = 0;

        if ($checkInDt) {
            if ($checkInDt->gt($graceEnd)) {
                $isLate = true;
                $lateMinutes = min(720, (int) $shiftStart->diffInMinutes($checkInDt));
            } elseif ($checkInDt->lt($shiftStart)) {
                $isEarlyIn = true;
                $earlyInMinutes = min(720, (int) $checkInDt->diffInMinutes($shiftStart));
            }
        }

        $isEarlyLeave = false;
        $earlyLeaveMinutes = 0;
        if ($checkOutDt && $checkOutDt->lt($shiftEnd)) {
            $isEarlyLeave = true;
            $earlyLeaveMinutes = min(720, (int) $checkOutDt->diffInMinutes($shiftEnd));
        }

        $totalHours = 0.0;
        if ($checkInDt && $checkOutDt && $checkOutDt->gte($checkInDt)) {
            $totalHours = min(24.0, round($checkInDt->diffInMinutes($checkOutDt) / 60, 2));
        }

        return [
            'check_in_dt' => $checkInDt,
            'check_out_dt' => $checkOutDt,
            'is_late' => $isLate,
            'late_minutes' => $lateMinutes,
            'is_early_in' => $isEarlyIn,
            'early_in_minutes' => $earlyInMinutes,
            'is_early_leave' => $isEarlyLeave,
            'early_leave_minutes' => $earlyLeaveMinutes,
            'total_hours' => $totalHours,
            'window' => $window,
        ];
    }

    /**
     * Detect whether an isolated first punch in the day is actually an evening check-out punch
     * (i.e. employee missed morning punch-in and only punched at shift end).
     */
    public function isSinglePunchCheckOutOnly(Employee $employee, string $dateYmd, Carbon $punchTs, ?Shift $defaultShift = null): bool
    {
        $window = $this->resolveShiftWindow($employee, $dateYmd, $defaultShift);
        if ($window['is_night_shift']) {
            return false;
        }

        $shiftDurationHours = $window['shift_start']->diffInMinutes($window['shift_end']) / 60;
        if ($shiftDurationHours < 4) {
            return false;
        }

        $checkOutWindowStart = $window['shift_end']->copy()->subHours(2);

        return $punchTs->gte($checkOutWindowStart);
    }

    /**
     * Check whether a given date is a configured weekly off day for the employee.
     * Supports both numeric day indexes (0=Sun..6=Sat) and day names ('Sunday'..'Saturday').
     */
    public function isWeeklyOff(Employee $employee, Carbon $date): bool
    {
        $offDays = $employee->getWeeklyOffDays();
        $dayNum = (int) $date->dayOfWeek;
        $dayName = strtolower($date->format('l'));

        foreach ($offDays as $val) {
            if (is_numeric($val) && (int) $val === $dayNum) {
                return true;
            }
            if (is_string($val) && strtolower(trim($val)) === $dayName) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build a complete day-by-day attendance timeline and reconciled summary for an employee
     * across a date range. Missing past working days (excluding weekly offs, holidays,
     * approved leaves, and pre-joining dates) are counted accurately as Absent.
     */
    public function buildPeriodSummary(
        Employee $employee,
        Carbon $startDate,
        Carbon $endDate,
        ?Carbon $asOfDate = null,
        ?Collection $preloadedAttendances = null,
        ?Collection $preloadedHolidays = null,
        ?Collection $preloadedLeaves = null,
        ?Shift $defaultShift = null,
        ?HrPolicy $hrPolicy = null
    ): array {
        $startStr = $startDate->format('Y-m-d');
        $endStr = $endDate->format('Y-m-d');
        $asOf = ($asOfDate ?? Carbon::today())->copy()->endOfDay();
        $hrPolicy = $hrPolicy ?? HrPolicy::getEffectivePolicyForEmployee($employee->id);

        $attendances = $preloadedAttendances ?? Attendance::where('employee_id', $employee->id)
            ->whereBetween('date', [$startStr, $endStr])
            ->get();

        $attByDate = $attendances->keyBy(fn ($a) => Carbon::parse($a->date)->format('Y-m-d'));

        $holidays = $preloadedHolidays ?? Holiday::whereBetween('date', [$startStr, $endStr])->get();
        $holidaysByDate = $holidays->keyBy(fn ($h) => Carbon::parse($h->date)->format('Y-m-d'));

        $leaves = $preloadedLeaves ?? Leave::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $endStr)
            ->whereDate('end_date', '>=', $startStr)
            ->get();

        $joiningDate = $employee->joining_date ? Carbon::parse($employee->joining_date)->startOfDay() : null;

        $presentOnTime = 0;
        $lateCount = 0;
        $absentRecorded = 0;
        $absentUnrecorded = 0;
        $leaveCount = 0;
        $holidayCount = 0;
        $offDayCount = 0;
        $workingDays = 0;
        $earlyCheckOuts = 0;
        $lateMinutesTotal = 0;
        $earlyMinutesTotal = 0;
        $totalHoursWorked = 0.0;
        $missingPunchDays = 0;

        $dailyRecords = [];
        $absentRecords = [];
        $leaveRecords = [];
        $lateRecords = [];
        $earlyRecords = [];

        $current = $startDate->copy()->startOfDay();
        $endBound = $endDate->copy()->startOfDay();

        while ($current->lte($endBound)) {
            $dateYmd = $current->format('Y-m-d');
            $dayName = $current->format('l');
            $isBeforeJoining = $joiningDate && $current->lt($joiningDate);
            $isFuture = $current->gt($asOf);
            $isOffDay = $this->isWeeklyOff($employee, $current);
            $holiday = $holidaysByDate->get($dateYmd);
            $leave = $leaves->first(function ($l) use ($dateYmd) {
                return $dateYmd >= Carbon::parse($l->start_date)->format('Y-m-d')
                    && $dateYmd <= Carbon::parse($l->end_date)->format('Y-m-d');
            });

            if (! $isBeforeJoining && ! $isOffDay && ! $holiday) {
                $workingDays++;
            }

            $att = $attByDate->get($dateYmd);

            if ($att) {
                $timeIn = $att->check_in_time ?: $att->clock_in;
                $timeOut = $att->check_out_time ?: $att->clock_out;
                $rawStatus = strtolower($att->status ?? 'present');

                if ($rawStatus === 'absent') {
                    if ($isOffDay || $holiday || $isBeforeJoining) {
                        $dailyRecords[] = $this->makeDayEntry($current, $dayName, $isOffDay ? 'off-day' : ($holiday ? 'holiday' : 'not_joined'), 'dark', $att, null, null, 0, 0, false, false, $isOffDay ? 'Weekly Off' : ($holiday->name ?? ''));
                    } else {
                        $absentRecorded++;
                        $dailyRecords[] = $this->makeDayEntry($current, $dayName, 'absent', 'danger', $att, null, null, 0, 0, false, false, $att->notes ?: ($att->check_in_location ?: 'Marked Absent'));
                        $absentRecords[] = [
                            'date' => $current->format('d/m/Y'),
                            'date_ymd' => $dateYmd,
                            'day' => $dayName,
                            'status' => 'Absent',
                            'source' => 'Recorded',
                        ];
                    }
                } elseif ($rawStatus === 'leave') {
                    if (! $isOffDay && ! $holiday && ! $isBeforeJoining) {
                        $leaveCount++;
                        $leaveRecords[] = [
                            'date' => $current->format('d/m/Y'),
                            'date_ymd' => $dateYmd,
                            'day' => $dayName,
                            'status' => 'Leave',
                            'source' => 'Recorded',
                        ];
                    }
                    $dailyRecords[] = $this->makeDayEntry($current, $dayName, 'leave', 'info', $att, null, null, 0, 0, false, false, $att->notes ?: 'On Leave');
                } else {
                    // Present or Late (including incomplete single-punch records)
                    $missingCheckIn = (! $timeIn && $timeOut);
                    $missingCheckOut = ($timeIn && ! $timeOut);

                    if ($missingCheckIn || $missingCheckOut) {
                        $missingPunchDays++;
                    }

                    $eval = $this->evaluateTimings($employee, $dateYmd, $timeIn, $timeOut, $defaultShift);
                    $isLate = $missingCheckIn ? false : ($timeIn ? $eval['is_late'] : ((bool) $att->is_late || $rawStatus === 'late'));
                    $lateMins = $isLate ? ($eval['late_minutes'] ?: (int) ($att->late_minutes ?? 0)) : 0;

                    if ($isLate) {
                        $lateCount++;
                        $lateMinutesTotal += $lateMins;
                        $lateRecords[] = [
                            'date' => $current->format('d/m/Y'),
                            'date_ymd' => $dateYmd,
                            'day' => $dayName,
                            'check_in' => $timeIn ? Carbon::parse($timeIn)->format('h:i A') : 'N/A',
                            'late_minutes' => $lateMins,
                        ];
                    } else {
                        $presentOnTime++;
                    }

                    $isEarly = $timeOut ? ($eval['is_early_leave'] || (bool) $att->is_early_leave) : false;
                    $earlyMins = $isEarly ? ($eval['early_leave_minutes'] ?: (int) ($att->early_leave_minutes ?? 0)) : 0;

                    if ($isEarly) {
                        $earlyCheckOuts++;
                        $earlyMinutesTotal += $earlyMins;
                        $earlyRecords[] = [
                            'date' => $current->format('d/m/Y'),
                            'date_ymd' => $dateYmd,
                            'day' => $dayName,
                            'check_out' => Carbon::parse($timeOut)->format('h:i A'),
                            'early_minutes' => $earlyMins,
                        ];
                    }

                    $dayHours = floatval($att->total_hours ?: $eval['total_hours']);
                    $totalHoursWorked += $dayHours;

                    $noteParts = array_filter([
                        $att->check_in_location ?: null,
                        ($att->check_out_location && $att->check_out_location !== $att->check_in_location) ? ('Out: ' . $att->check_out_location) : null,
                        $missingCheckIn ? 'Missing Check-In' : ($missingCheckOut ? 'Missing Check-Out' : null),
                    ]);

                    $dailyRecords[] = $this->makeDayEntry(
                        $current,
                        $dayName,
                        $isLate ? 'late' : 'present',
                        $isLate ? 'warning' : 'success',
                        $att,
                        $timeIn,
                        $timeOut,
                        $dayHours,
                        $lateMins,
                        $missingCheckIn,
                        $missingCheckOut,
                        implode(' | ', $noteParts)
                    );
                }
            } elseif ($isBeforeJoining) {
                $dailyRecords[] = $this->makeDayEntry($current, $dayName, 'not_joined', 'secondary', null, null, null, 0, 0, false, false, 'Before Joining Date');
            } elseif ($isFuture) {
                $dailyRecords[] = $this->makeDayEntry($current, $dayName, 'upcoming', 'secondary', null, null, null, 0, 0, false, false, 'Upcoming');
            } elseif ($leave) {
                $leaveCount++;
                $leaveRecords[] = [
                    'date' => $current->format('d/m/Y'),
                    'date_ymd' => $dateYmd,
                    'day' => $dayName,
                    'status' => 'Leave (' . $leave->leave_type . ')',
                    'source' => 'Approved Leave',
                ];
                $dailyRecords[] = $this->makeDayEntry($current, $dayName, 'leave (' . $leave->leave_type . ')', 'info', null, null, null, 0, 0, false, false, $leave->reason ?: 'Approved Leave');
            } elseif ($holiday) {
                $holidayCount++;
                $dailyRecords[] = $this->makeDayEntry($current, $dayName, 'holiday', 'primary', null, null, null, 0, 0, false, false, $holiday->name);
            } elseif ($isOffDay) {
                $offDayCount++;
                $dailyRecords[] = $this->makeDayEntry($current, $dayName, 'off-day', 'dark', null, null, null, 0, 0, false, false, 'Weekly Off (' . $dayName . ')');
            } else {
                // Past/today working day with no punch and no manual record => Unrecorded Absent
                $absentUnrecorded++;
                $dailyRecords[] = $this->makeDayEntry($current, $dayName, 'absent', 'danger', null, null, null, 0, 0, false, false, 'No punch / Not marked (Absent)');
                $absentRecords[] = [
                    'date' => $current->format('d/m/Y'),
                    'date_ymd' => $dateYmd,
                    'day' => $dayName,
                    'status' => 'Absent (Unmarked)',
                    'source' => 'Unrecorded',
                ];
            }

            $current->addDay();
        }

        $totalAbsent = $absentRecorded + $absentUnrecorded;
        $totalAttended = $presentOnTime + $lateCount;

        return [
            'working_days' => $workingDays,
            'present_on_time' => $presentOnTime,
            'late' => $lateCount,
            'total_attended' => $totalAttended,
            'absent_recorded' => $absentRecorded,
            'absent_unrecorded' => $absentUnrecorded,
            'total_absent' => $totalAbsent,
            'leave' => $leaveCount,
            'holiday' => $holidayCount,
            'off_day' => $offDayCount,
            'missing_punch_days' => $missingPunchDays,
            'early_check_outs' => $earlyCheckOuts,
            'late_minutes_total' => $lateMinutesTotal,
            'early_minutes_total' => $earlyMinutesTotal,
            'total_hours' => round($totalHoursWorked, 2),
            'grace_minutes' => $employee->getGraceMinutes(),
            'hr_policy' => $hrPolicy,
            'daily_records' => $dailyRecords,
            'absent_records' => $absentRecords,
            'leave_records' => $leaveRecords,
            'late_records' => $lateRecords,
            'early_records' => $earlyRecords,
        ];
    }

    private function makeDayEntry(
        Carbon $date,
        string $dayName,
        string $status,
        string $badge,
        ?Attendance $att,
        ?string $timeIn,
        ?string $timeOut,
        float $hours,
        int $lateMins,
        bool $missingCheckIn,
        bool $missingCheckOut,
        string $notes
    ): array {
        return [
            'date' => $date->format('d/m/Y'),
            'date_ymd' => $date->format('Y-m-d'),
            'day' => $dayName,
            'status' => $status,
            'status_label' => ucfirst($status),
            'status_badge' => $badge,
            'attendance' => $att,
            'clock_in' => $timeIn ? Carbon::parse($timeIn)->format('h:i A') : '-',
            'clock_out' => $timeOut ? Carbon::parse($timeOut)->format('h:i A') : '-',
            'hours' => round($hours, 2),
            'late_mins' => $lateMins,
            'missing_check_in' => $missingCheckIn,
            'missing_check_out' => $missingCheckOut,
            'notes' => $notes,
        ];
    }
}

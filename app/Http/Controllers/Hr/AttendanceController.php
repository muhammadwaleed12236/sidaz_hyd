<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Hr\Attendance;
use App\Models\Hr\Department;
use App\Models\Hr\Designation;
use App\Models\Hr\Employee;
use App\Models\Hr\Holiday;
use App\Models\Hr\Leave;
use App\Models\Hr\Shift;
use App\Services\AttendanceMetricsService;
use App\Services\PayrollCalculationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class AttendanceController extends Controller
{
    protected AttendanceMetricsService $metrics;

    public function __construct(?AttendanceMetricsService $metrics = null)
    {
        $this->metrics = $metrics ?? app(AttendanceMetricsService::class);
    }

    public function index(Request $request)
    {
        if (! auth()->user()->can('hr.attendance.view')) {
            abort(403, 'Unauthorized action.');
        }

        // Get filter values
        $selectedDate = $request->get('date', Carbon::today()->format('Y-m-d'));
        $selectedDepartment = $request->get('department_id');
        $selectedDesignation = $request->get('designation_id');
        $selectedStatus = $request->get('status');

        $today = Carbon::parse($selectedDate);

        // Build query with filters
        $query = Employee::with(['department', 'designation', 'shift',
            'attendances' => function ($q) use ($selectedDate) {
                $q->whereDate('date', $selectedDate);
            },
            'leaves' => function ($q) use ($selectedDate) {
                $q->where('status', 'approved')
                  ->whereDate('start_date', '<=', $selectedDate)
                  ->whereDate('end_date', '>=', $selectedDate);
            },
        ])->where('status', 'active');

        if ($selectedDepartment) {
            $query->where('department_id', $selectedDepartment);
        }

        if ($selectedDesignation) {
            $query->where('designation_id', $selectedDesignation);
        }

        if ($selectedStatus) {
            $query->whereHas('attendances', function ($q) use ($selectedDate, $selectedStatus) {
                $q->whereDate('date', $selectedDate);
                if ($selectedStatus == 'late') {
                    $q->where(function ($sq) {
                        $sq->where('status', 'late')
                            ->orWhere(function ($ssq) {
                                $ssq->where('status', 'present')->where('is_late', true);
                            });
                    });
                } elseif ($selectedStatus == 'present') {
                    $q->where('status', 'present')->where('is_late', false);
                } else {
                    $q->where('status', $selectedStatus);
                }
            });
        }

        $perPage = (int) $request->get('per_page', 1000);
        $employees = $query->orderBy('first_name')->paginate($perPage)->withQueryString();

        foreach ($employees as $emp) {
            $emp->is_weekly_off_today = $this->metrics->isWeeklyOff($emp, $today);
        }

        $isHoliday = Holiday::isHoliday($today);
        $holiday = Holiday::getHoliday($today);

        // Calculate accurate summary respecting holidays, weekly offs, and joining dates
        $allAttendances = Attendance::whereDate('date', $selectedDate)->get();
        $activeEmployees = Employee::with('shift')->where('status', 'active')->get();

        // 1. Present & Late (from actual attendance records)
        $presentCount = $allAttendances->where('status', 'present')->where('is_late', false)->count();
        $lateCount = $allAttendances->filter(function ($a) {
            return $a->status == 'late' || ($a->status == 'present' && $a->is_late);
        })->count();

        $presentOrLateIds = $allAttendances->whereIn('status', ['present', 'late'])->pluck('employee_id')->flip();
        $explicitLeaveIds = $allAttendances->where('status', 'leave')->pluck('employee_id')->flip();
        $approvedLeaveIds = Leave::where('status', 'approved')
            ->whereDate('start_date', '<=', $selectedDate)
            ->whereDate('end_date', '>=', $selectedDate)
            ->pluck('employee_id')
            ->flip();

        $leaveCount = 0;
        $absentCount = 0;
        $dateStart = $today->copy()->startOfDay();

        foreach ($activeEmployees as $activeEmp) {
            if (isset($presentOrLateIds[$activeEmp->id])) {
                continue;
            }
            if (isset($explicitLeaveIds[$activeEmp->id]) || isset($approvedLeaveIds[$activeEmp->id])) {
                $leaveCount++;
                continue;
            }
            if ($isHoliday) {
                continue;
            }
            if ($activeEmp->joining_date && Carbon::parse($activeEmp->joining_date)->startOfDay()->gt($dateStart)) {
                continue;
            }
            if ($this->metrics->isWeeklyOff($activeEmp, $today)) {
                continue;
            }
            $absentCount++;
        }

        $summary = [
            'present' => $presentCount,
            'absent' => $absentCount,
            'late' => $lateCount,
            'leave' => $leaveCount,
        ];

        // Get departments and designations for filter dropdowns
        $departments = Department::orderBy('name')->get();
        $designations = Designation::orderBy('name')->get();

        return view('hr.attendance.index', compact(
            'employees', 'today', 'isHoliday', 'holiday',
            'departments', 'designations', 'summary',
            'selectedDate', 'selectedDepartment', 'selectedDesignation', 'selectedStatus'
        ));
    }

    /**
     * Complete Attendance Movement & History Ledger Report
     */
    public function ledger(Request $request)
    {
        if (! auth()->user()->can('hr.attendance.view')) {
            abort(403, 'Unauthorized action.');
        }

        // Handle Month filter or Date Range filter
        $monthStr = $request->get('month');
        if ($monthStr) {
            $startDate = Carbon::parse($monthStr . '-01')->startOfMonth()->format('Y-m-d');
            $endDate = Carbon::parse($monthStr . '-01')->endOfMonth()->format('Y-m-d');
        } else {
            $startDate = $request->get('date_from', Carbon::now()->startOfMonth()->format('Y-m-d'));
            $endDate = $request->get('date_to', Carbon::today()->format('Y-m-d'));
        }

        $startCarbon = Carbon::parse($startDate)->startOfDay();
        $endCarbon = Carbon::parse($endDate)->startOfDay();
        if ($endCarbon->lt($startCarbon)) {
            $endCarbon = $startCarbon->copy();
            $endDate = $endCarbon->format('Y-m-d');
        }

        $selectedEmployee = $request->get('employee_id');
        $selectedDepartment = $request->get('department_id');
        $selectedStatus = $request->get('status');

        $query = Attendance::with(['employee.department', 'employee.designation', 'employee.shift'])
            ->whereBetween('date', [$startDate, $endDate]);

        if ($selectedEmployee) {
            $query->where('employee_id', $selectedEmployee);
        }

        if ($selectedDepartment) {
            $query->whereHas('employee', function ($q) use ($selectedDepartment) {
                $q->where('department_id', $selectedDepartment);
            });
        }

        if ($selectedStatus) {
            if ($selectedStatus == 'late') {
                $query->where(function ($q) {
                    $q->where('status', 'late')
                      ->orWhere(function ($sq) {
                          $sq->where('status', 'present')->where('is_late', true);
                      });
                });
            } elseif ($selectedStatus == 'present') {
                $query->where('status', 'present')->where('is_late', false);
            } else {
                $query->where('status', $selectedStatus);
            }
        }

        $perPage = (int) $request->get('per_page', 1000);
        $attendances = $query->orderBy('date', 'desc')
            ->orderBy('check_in_time', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        // Preload period data once for fast, read-only reconciliation across all employees
        $defaultShift = Shift::where('is_default', true)->first();
        $preloadedHolidays = Holiday::whereBetween('date', [$startDate, $endDate])->get();
        $allPeriodAttendances = Attendance::whereBetween('date', [$startDate, $endDate])
            ->get()
            ->groupBy('employee_id');
        $allPeriodLeaves = Leave::where('status', 'approved')
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->get()
            ->groupBy('employee_id');

        $filteredEmployees = Employee::with(['department', 'designation', 'shift'])
            ->when($selectedDepartment, fn ($q) => $q->where('department_id', $selectedDepartment))
            ->when($selectedEmployee, fn ($q) => $q->where('id', $selectedEmployee))
            ->orderBy('first_name')
            ->get();

        $asOfDate = Carbon::today();
        $employeeSummaries = collect();
        $dailyTimeline = collect();

        $totalLogs = 0;
        $presentCount = 0;
        $lateCount = 0;
        $absentCount = 0;
        $absentUnrecordedCount = 0;
        $leaveCount = 0;
        $missingPunchCount = 0;
        $totalHours = 0.0;
        $totalLateMins = 0;

        foreach ($filteredEmployees as $emp) {
            $empAtts = $allPeriodAttendances->get($emp->id, collect());
            $empLeaves = $allPeriodLeaves->get($emp->id, collect());

            $reconciled = $this->metrics->buildPeriodSummary(
                $emp,
                $startCarbon,
                $endCarbon,
                $asOfDate,
                $empAtts,
                $preloadedHolidays,
                $empLeaves,
                $defaultShift
            );

            $totalLogs += $empAtts->count();
            $presentCount += $reconciled['present_on_time'];
            $lateCount += $reconciled['late'];
            $absentCount += $reconciled['total_absent'];
            $absentUnrecordedCount += $reconciled['absent_unrecorded'];
            $leaveCount += $reconciled['leave'];
            $missingPunchCount += $reconciled['missing_punch_days'];
            $totalHours += $reconciled['total_hours'];
            $totalLateMins += $reconciled['late_minutes_total'];

            $employeeSummaries->push((object) [
                'id' => $emp->id,
                'full_name' => $emp->full_name,
                'code' => $emp->employee_code ?? ('#' . $emp->id),
                'department_name' => $emp->department->name ?? 'N/A',
                'designation_name' => $emp->designation->name ?? 'N/A',
                'shift_name' => $emp->shift->name ?? 'Default',
                'total_logs' => $empAtts->count(),
                'present_on_time' => $reconciled['present_on_time'],
                'late' => $reconciled['late'],
                'total_attended' => $reconciled['total_attended'],
                'absent' => $reconciled['total_absent'],
                'absent_unrecorded' => $reconciled['absent_unrecorded'],
                'leave' => $reconciled['leave'],
                'missing_punch_days' => $reconciled['missing_punch_days'],
                'total_hours' => round($reconciled['total_hours'], 1),
                'total_late_mins' => $reconciled['late_minutes_total'],
            ]);

            if ($selectedEmployee && (int) $emp->id === (int) $selectedEmployee) {
                $timeline = collect($reconciled['daily_records'])->reverse()->values();
                if ($selectedStatus) {
                    $timeline = $timeline->filter(function ($row) use ($selectedStatus) {
                        $st = strtolower($row['status']);
                        if ($selectedStatus === 'leave') {
                            return str_starts_with($st, 'leave');
                        }
                        return $st === $selectedStatus;
                    })->values();
                }
                $dailyTimeline = $timeline;
            }
        }

        $summary = [
            'total_logs' => $totalLogs,
            'present' => $presentCount,
            'late' => $lateCount,
            'absent' => $absentCount,
            'absent_unrecorded' => $absentUnrecordedCount,
            'leave' => $leaveCount,
            'missing_punches' => $missingPunchCount,
            'total_hours' => round($totalHours, 2),
            'total_late_mins' => $totalLateMins,
        ];

        $selectedEmployeeModel = $selectedEmployee ? Employee::with(['department', 'designation', 'shift'])->find($selectedEmployee) : null;

        $employees = Employee::orderBy('first_name')->get();
        $departments = Department::orderBy('name')->get();

        return view('hr.attendance.ledger', compact(
            'attendances', 'employees', 'departments', 'summary', 'employeeSummaries', 'selectedEmployeeModel', 'dailyTimeline',
            'startDate', 'endDate', 'monthStr',
            'selectedEmployee', 'selectedDepartment', 'selectedStatus'
        ));
    }

    public function store(Request $request)
    {
        if (! auth()->user()->can('hr.attendance.create')) {
            return response()->json(['error' => 'Unauthorized action.'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'attendance' => 'required|array',
            'attendance.*.status' => 'nullable|in:present,absent,late,leave',
            'attendance.*.clock_in' => 'nullable|date_format:H:i',
            'attendance.*.clock_out' => 'nullable|date_format:H:i',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $attendanceDate = $request->input('date', 'today');
            $dateParsed = Carbon::parse($attendanceDate);
            $dateYmd = $dateParsed->format('Y-m-d');

            // Optimization: Fetch all needed employees with shifts and existing attendance in two queries
            $empIds = array_keys($request->attendance);
            \Log::info('Manual Attendance Save Request', ['date' => $dateYmd, 'count' => count($request->attendance)]);
            $employees = Employee::with('shift')->whereIn('id', $empIds)->get()->keyBy('id');
            $existingAttendances = Attendance::whereIn('employee_id', $empIds)
                ->whereDate('date', $dateYmd)
                ->get()
                ->keyBy('employee_id');

            $dailyPayrollQueue = [];

            \DB::beginTransaction();

            foreach ($request->attendance as $empId => $data) {
                $isDirty = isset($data['is_dirty']) && $data['is_dirty'] == '1';
                if (! $isDirty) {
                    continue;
                }

                $employee = $employees[$empId] ?? null;
                if (! $employee) {
                    continue;
                }

                $existingAtt = $existingAttendances->get($empId);
                $reqStatus = $data['status'] ?? null;
                $clockIn = isset($data['clock_in']) && $data['clock_in'] !== '' ? $data['clock_in'] : null;
                $clockOut = isset($data['clock_out']) && $data['clock_out'] !== '' ? $data['clock_out'] : null;

                // Handle 'Absent' Override - Check for Approved Leave First
                if ($reqStatus === 'absent') {
                    if (Leave::hasApprovedLeave($empId, $dateParsed)) {
                        \DB::rollBack();
                        $leave = Leave::getApprovedLeave($empId, $dateParsed);

                        return response()->json([
                            'error' => "Cannot mark {$employee->full_name} as absent. Employee has approved {$leave->leave_type} leave from " .
                                      Carbon::parse($leave->start_date)->format('d/m') . ' to ' .
                                      Carbon::parse($leave->end_date)->format('d/m/Y') . '.',
                        ], 422);
                    }

                    Attendance::updateOrCreate(
                        ['employee_id' => $empId, 'date' => $dateYmd],
                        [
                            'status' => 'absent',
                            'clock_in' => null,
                            'clock_out' => null,
                            'check_in_time' => null,
                            'check_out_time' => null,
                            'check_in_location' => 'Manual (HR)',
                            'check_out_location' => null,
                            'is_late' => false,
                            'late_minutes' => 0,
                            'is_early_in' => false,
                            'early_in_minutes' => 0,
                            'is_early_leave' => false,
                            'early_leave_minutes' => 0,
                            'total_hours' => 0,
                            'notes' => 'Marked Absent manually by HR',
                        ]
                    );
                    continue;
                }

                // Handle Approved Leave or explicit Leave status
                if ($reqStatus === 'leave' || (Leave::hasApprovedLeave($empId, $dateParsed) && empty($clockIn) && empty($clockOut))) {
                    Attendance::updateOrCreate(
                        ['employee_id' => $empId, 'date' => $dateYmd],
                        [
                            'status' => 'leave',
                            'clock_in' => null,
                            'clock_out' => null,
                            'check_in_time' => null,
                            'check_out_time' => null,
                            'check_in_location' => 'Manual (HR)',
                            'check_out_location' => null,
                            'is_late' => false,
                            'late_minutes' => 0,
                            'is_early_in' => false,
                            'early_in_minutes' => 0,
                            'is_early_leave' => false,
                            'early_leave_minutes' => 0,
                            'total_hours' => 0,
                        ]
                    );
                    continue;
                }

                // If marked present/late with both times empty, default check-in to employee's shift start
                if (in_array($reqStatus, ['present', 'late']) && empty($clockIn) && empty($clockOut)) {
                    $clockIn = Carbon::parse($employee->getStartTime())->format('H:i');
                }

                // Preserve existing biometric seconds & source when HR did not modify that specific field
                $existingInHi = ($existingAtt && $existingAtt->check_in_time)
                    ? Carbon::parse($existingAtt->check_in_time)->format('H:i')
                    : null;
                $existingOutHi = ($existingAtt && $existingAtt->check_out_time)
                    ? Carbon::parse($existingAtt->check_out_time)->format('H:i')
                    : null;

                if ($clockIn && $existingInHi === $clockIn) {
                    $finalCheckIn = $existingAtt->check_in_time;
                    $finalCheckInLoc = $existingAtt->check_in_location ?: 'Manual (HR)';
                } elseif ($clockIn) {
                    $finalCheckIn = Carbon::parse($dateYmd . ' ' . $clockIn)->toDateTimeString();
                    $finalCheckInLoc = 'Manual (HR)';
                } else {
                    $finalCheckIn = null;
                    $finalCheckInLoc = null;
                }

                if ($clockOut && $existingOutHi === $clockOut) {
                    $finalCheckOut = $existingAtt->check_out_time;
                    $finalCheckOutLoc = $existingAtt->check_out_location ?: 'Manual (HR)';
                } elseif ($clockOut) {
                    $finalCheckOut = Carbon::parse($dateYmd . ' ' . $clockOut)->toDateTimeString();
                    $finalCheckOutLoc = 'Manual (HR)';
                } else {
                    $finalCheckOut = null;
                    $finalCheckOutLoc = null;
                }

                $eval = $this->metrics->evaluateTimings($employee, $dateYmd, $finalCheckIn, $finalCheckOut);

                $finalStatus = $reqStatus ?: ($eval['is_late'] ? 'late' : 'present');
                if ($finalCheckIn && $eval['is_late']) {
                    $finalStatus = 'late';
                } elseif ($finalCheckIn && ! $eval['is_late'] && $reqStatus === 'late') {
                    // Respect explicit manual 'late' if HR chose it, otherwise present
                    $finalStatus = 'late';
                } elseif (! $finalCheckIn && $finalCheckOut) {
                    $finalStatus = 'present';
                }

                $notes = ($existingAtt && $existingAtt->notes) ? $existingAtt->notes : null;
                if ($finalCheckIn && in_array($notes, ['Biometric Check-Out only (Missing Check-In)', 'Marked Absent manually by HR'])) {
                    $notes = null;
                } elseif (! $finalCheckIn && $finalCheckOut) {
                    $notes = 'Manual Check-Out only (Missing Check-In)';
                }

                $updateData = [
                    'status' => $finalStatus,
                    'clock_in' => $clockIn,
                    'clock_out' => $clockOut,
                    'check_in_time' => $finalCheckIn,
                    'check_out_time' => $finalCheckOut,
                    'check_in_location' => $finalCheckInLoc,
                    'check_out_location' => $finalCheckOutLoc,
                    'is_late' => $finalCheckIn ? $eval['is_late'] : false,
                    'late_minutes' => $finalCheckIn ? $eval['late_minutes'] : 0,
                    'is_early_in' => $finalCheckIn ? $eval['is_early_in'] : false,
                    'early_in_minutes' => $finalCheckIn ? $eval['early_in_minutes'] : 0,
                    'is_early_leave' => $finalCheckOut ? $eval['is_early_leave'] : false,
                    'early_leave_minutes' => $finalCheckOut ? $eval['early_leave_minutes'] : 0,
                    'total_hours' => ($finalCheckIn && $finalCheckOut) ? $eval['total_hours'] : 0,
                    'notes' => $notes,
                ];

                $attendanceRecord = Attendance::updateOrCreate(
                    ['employee_id' => $empId, 'date' => $dateYmd],
                    $updateData
                );

                if (! empty($clockOut) && $attendanceRecord) {
                    $dailyPayrollQueue[] = [$employee, $attendanceRecord];
                }
            }

            \DB::commit();

            foreach ($dailyPayrollQueue as [$empItem, $attItem]) {
                $this->autoGenerateDailyPayroll($empItem, $attItem);
            }

            return response()->json([
                'success' => 'Attendance updated successfully.',
                'reload' => true,
            ]);
        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Show the attendance kiosk page
     */
    public function kiosk()
    {
        if (! auth()->user()->can('hr.attendance.create')) {
            abort(403, 'Unauthorized action.');
        }

        return view('hr.attendance.kiosk');
    }

    /**
     * Mark attendance via kiosk (with photo)
     */
    public function markAttendance(Request $request)
    {
        if (! auth()->user()->can('hr.attendance.create')) {
            return response()->json(['error' => 'Unauthorized action.'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'type' => 'required|in:check_in,check_out',
            'photo' => 'nullable|string',
            'employee_id' => 'nullable|exists:hr_employees,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $type = $request->input('type'); // 'check_in' or 'check_out'
        $photo = $request->input('photo');

        // For now, we'll use a simple employee selection approach
        // In phase 2, we'll integrate face recognition to identify the employee

        // Get employee from session or use a demo employee
        $employeeId = $request->input('employee_id');

        if (! $employeeId) {
            // For demo purposes, get the first active employee
            // In production, this would be determined by face recognition
            $employee = Employee::where('status', 'active')->first();
            if (! $employee) {
                return response()->json(['error' => 'No employees found in system']);
            }
            $employeeId = $employee->id;
        }

        try {
            $employee = Employee::with(['department', 'shift'])->findOrFail($employeeId);
            $today = Carbon::today();
            $now = Carbon::now();

            // Check if today is a holiday
            if (Holiday::isHoliday($today)) {
                $holiday = Holiday::getHoliday($today);

                return response()->json([
                    'error' => 'Today is a holiday: '.$holiday->name,
                ]);
            }

            // Get or create today's attendance
            $attendance = Attendance::firstOrNew([
                'employee_id' => $employee->id,
                'date' => $today->format('Y-m-d'),
            ]);

            // Save photo
            $photoPath = null;
            if ($photo) {
                $photoData = explode(',', $photo);
                if (count($photoData) > 1) {
                    $imageData = base64_decode($photoData[1]);
                    $fileName = 'attendance_'.$employee->id.'_'.$type.'_'.time().'.jpg';
                    $path = 'uploads/attendance/'.date('Y/m/');

                    if (! file_exists(public_path($path))) {
                        mkdir(public_path($path), 0755, true);
                    }
                    file_put_contents(public_path($path.$fileName), $imageData);
                    $photoPath = $path.$fileName;
                }
            }

            $isLate = false;
            $lateMinutes = 0;
            $isEarlyLeave = false;
            $earlyLeaveMinutes = 0;

            if ($type === 'check_in') {
                // Check if already checked in
                if ($attendance->check_in_time) {
                    return response()->json([
                        'error' => 'Already checked in today at '.Carbon::parse($attendance->check_in_time)->format('h:i A'),
                    ]);
                }

                // Start - Late Check Restriction
                $shiftEndForCheck = $employee->getEndTime();
                $shiftLabel = $employee->custom_end_time ? 'Custom Shift' : 'Shift';
                $shiftEndTimeForCheck = Carbon::parse($today->format('Y-m-d').' '.Carbon::parse($shiftEndForCheck)->format('H:i:s'));

                if ($now->gt($shiftEndTimeForCheck)) {
                    return response()->json([
                        'error' => "Cannot check in. Your {$shiftLabel} ended at ".$shiftEndTimeForCheck->format('h:i A'),
                    ]);
                }
                // End - Late Check Restriction

                $attendance->check_in_time = $now->format('H:i:s');
                $attendance->check_in_photo = $photoPath;
                $attendance->status = 'present';

                // Check if late
                $shiftStart = $employee->getStartTime();
                $graceMinutes = $employee->getGraceMinutes();
                // Parse specifically for TODAY
                $shiftStartTime = Carbon::parse($today->format('Y-m-d').' '.Carbon::parse($shiftStart)->format('H:i:s'));
                $graceEndTime = $shiftStartTime->copy()->addMinutes($graceMinutes);

                $checkInDateTime = Carbon::parse($today->format('Y-m-d').' '.$attendance->check_in_time);
                if ($checkInDateTime->gt($graceEndTime)) {
                    $isLate = true;
                    $lateMinutes = min(300, (int) $checkInDateTime->diffInMinutes($shiftStartTime));
                    $attendance->is_late = true;
                    $attendance->late_minutes = $lateMinutes;
                    $attendance->status = 'late';
                }
            } else {
                // Check out
                if (! $attendance->check_in_time) {
                    return response()->json([
                        'error' => 'Please check in first before checking out',
                    ]);
                }

                if ($attendance->check_out_time) {
                    return response()->json([
                        'error' => 'Already checked out today at '.Carbon::parse($attendance->check_out_time)->format('h:i A'),
                    ]);
                }

                $attendance->check_out_time = $now->format('H:i:s');
                $attendance->check_out_photo = $photoPath;

                // Calculate total hours
                $checkIn = Carbon::parse($attendance->check_in_time);
                $checkOut = Carbon::parse($attendance->check_out_time);
                $attendance->total_hours = round($checkOut->diffInMinutes($checkIn) / 60, 2);

                // Check if early leave
                $shiftEnd = $employee->getEndTime();
                // Parse specificially for TODAY
                $shiftEndTime = Carbon::parse($today->format('Y-m-d').' '.Carbon::parse($shiftEnd)->format('H:i:s'));

                if ($now->lt($shiftEndTime)) {
                    $isEarlyLeave = true;
                    $earlyLeaveMinutes = $now->diffInMinutes($shiftEndTime);
                    $attendance->is_early_leave = true;
                    $attendance->early_leave_minutes = $earlyLeaveMinutes;
                } else {
                    $isEarlyLeave = false;
                    $earlyLeaveMinutes = 0;
                    $attendance->is_early_leave = false;
                    $attendance->early_leave_minutes = 0;
                }
            }
        } catch (\Exception $e) {
            return response()->json(['error' => 'Server Error: '.$e->getMessage()], 400);
        }

        $attendance->save();

        // Auto-generate daily payroll when checking out
        if ($type === 'check_out') {
            $this->autoGenerateDailyPayroll($employee, $attendance);
        }

        return response()->json([
            'success' => true,
            'message' => $type === 'check_in' ?
                'Check-in recorded at '.$now->format('h:i A') :
                'Check-out recorded at '.$now->format('h:i A'),
            'is_late' => $isLate,
            'late_minutes' => $lateMinutes,
            'is_early_leave' => $isEarlyLeave,
            'early_leave_minutes' => $earlyLeaveMinutes,
            'total_hours' => $attendance->total_hours,
            'employee' => [
                'name' => $employee->full_name,
                'department' => $employee->department->name ?? 'N/A',
                'photo' => $employee->face_photo ? asset($employee->face_photo) : null,
            ],
        ]);
    }

    /**
     * Show my attendance page (for logged-in users)
     */
    public function myAttendance()
    {
        $user = auth()->user();
        $employee = Employee::where('user_id', $user->id)->with(['department', 'designation', 'shift'])->first();

        $attendance = null;
        $requiresLocation = false;

        if ($employee) {
            $attendance = Attendance::where('employee_id', $employee->id)
                ->whereDate('date', Carbon::today())
                ->first();

            // Check if employee's designation requires location
            $requiresLocation = $employee->designation && $employee->designation->requires_location;
        }

        return view('hr.attendance.my-attendance', compact('employee', 'attendance', 'requiresLocation'));
    }

    /**
     * Mark my own attendance
     */
    public function markMyAttendance(Request $request)
    {
        try {
            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
                'type' => 'required|in:check_in,check_out',
                'photo' => 'nullable|string',
                'latitude' => 'nullable|numeric',
                'longitude' => 'nullable|numeric',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $user = auth()->user();
            $employee = Employee::where('user_id', $user->id)->with(['shift', 'designation'])->first();

            if (! $employee) {
                return response()->json(['error' => 'No employee profile found for your account'], 400);
            }

            $type = $request->input('type');
            $today = Carbon::today();
            $now = Carbon::now();

            // Check if today is a holiday
            if (Holiday::isHoliday($today)) {
                $holiday = Holiday::getHoliday($today);

                return response()->json([
                    'error' => 'Today is a holiday: '.$holiday->name,
                ]);
            }

            // Get or create today's attendance
            $attendance = Attendance::firstOrNew([
                'employee_id' => $employee->id,
                'date' => $today->format('Y-m-d'),
            ]);

            // Save photo if provided
            $photoPath = null;
            $photo = $request->input('photo');
            if ($photo) {
                $photoData = explode(',', $photo);
                if (count($photoData) > 1) {
                    $imageData = base64_decode($photoData[1]);
                    $fileName = 'my_attendance_'.$employee->id.'_'.$type.'_'.time().'.jpg';
                    $path = 'uploads/attendance/'.date('Y/m/');

                    if (! file_exists(public_path($path))) {
                        mkdir(public_path($path), 0755, true);
                    }
                    file_put_contents(public_path($path.$fileName), $imageData);
                    $photoPath = $path.$fileName;
                }
            }
            // Get location data
            $latitude = $request->input('latitude');
            $longitude = $request->input('longitude');
            $locationName = null;

            // Check if employee's designation requires location
            $requiresLocation = $employee->designation && $employee->designation->requires_location;

            if ($requiresLocation) {
                // Location is mandatory for this designation
                if (! $latitude || ! $longitude) {
                    return response()->json([
                        'error' => 'Location is required for your designation. Please enable GPS and try again.',
                    ]);
                }
                $locationName = $this->getLocationName($latitude, $longitude);
            } else {
                // Location is optional, default to "On-Site" if not provided
                if ($latitude && $longitude) {
                    $locationName = $this->getLocationName($latitude, $longitude);
                } else {
                    $locationName = 'On-Site';
                    $latitude = null;
                    $longitude = null;
                }
            }

            if ($type === 'check_in') {
                if ($attendance->check_in_time) {
                    return response()->json([
                        'error' => 'Already checked in today at '.Carbon::parse($attendance->check_in_time)->format('h:i A'),
                    ]);
                }

                // Start - Late Check Restriction
                $shiftEndForCheck = $employee->getEndTime();
                $shiftLabel = $employee->custom_end_time ? 'Custom Shift' : 'Shift';
                $shiftEndTimeForCheck = Carbon::parse($today->format('Y-m-d').' '.Carbon::parse($shiftEndForCheck)->format('H:i:s'));

                if ($now->gt($shiftEndTimeForCheck)) {
                    return response()->json([
                        'error' => "Cannot check in. Your {$shiftLabel} ended at ".$shiftEndTimeForCheck->format('h:i A'),
                    ]);
                }
                // End - Late Check Restriction

                $attendance->check_in_time = $now->format('H:i:s');
                $attendance->check_in_photo = $photoPath;
                $attendance->check_in_latitude = $latitude;
                $attendance->check_in_longitude = $longitude;
                $attendance->check_in_location = $locationName;
                $attendance->status = 'present';

                // Check if late
                $shiftStart = $employee->getStartTime();
                $graceMinutes = $employee->getGraceMinutes();
                $shiftStartTime = Carbon::parse($today->format('Y-m-d').' '.Carbon::parse($shiftStart)->format('H:i:s'));
                $graceEndTime = $shiftStartTime->copy()->addMinutes($graceMinutes);

                $checkInDateTime = Carbon::parse($today->format('Y-m-d').' '.$attendance->check_in_time);
                if ($checkInDateTime->gt($graceEndTime)) {
                    $attendance->is_late = true;
                    $attendance->late_minutes = min(300, (int) $checkInDateTime->diffInMinutes($shiftStartTime));
                    $attendance->status = 'late';
                }
            } else {
                if (! $attendance->check_in_time) {
                    return response()->json([
                        'error' => 'Please check in first before checking out',
                    ]);
                }

                if ($attendance->check_out_time) {
                    return response()->json([
                        'error' => 'Already checked out today at '.Carbon::parse($attendance->check_out_time)->format('h:i A'),
                    ]);
                }

                $attendance->check_out_time = $now->format('H:i:s');
                $attendance->check_out_photo = $photoPath;
                $attendance->check_out_latitude = $latitude;
                $attendance->check_out_longitude = $longitude;
                $attendance->check_out_location = $locationName;

                // Calculate total hours
                $checkIn = Carbon::parse($attendance->check_in_time);
                $checkOut = Carbon::parse($attendance->check_out_time);
                $attendance->total_hours = round($checkOut->diffInMinutes($checkIn) / 60, 2);

                // Check if early leave
                $shiftEnd = $employee->getEndTime();
                $shiftEndTime = Carbon::parse($today->format('Y-m-d').' '.Carbon::parse($shiftEnd)->format('H:i:s'));

                if ($now->lt($shiftEndTime)) {
                    $attendance->is_early_leave = true;
                    $attendance->early_leave_minutes = $now->diffInMinutes($shiftEndTime);
                } else {
                    $attendance->is_early_leave = false;
                    $attendance->early_leave_minutes = 0;
                }
            }

            $attendance->save();

            // Auto-generate daily payroll when checking out
            if ($type === 'check_out') {
                $this->autoGenerateDailyPayroll($employee, $attendance);
            }

            return response()->json([
                'success' => true,
                'message' => $type === 'check_in' ?
                    'Checked in at '.$now->format('h:i A') :
                    'Checked out at '.$now->format('h:i A').'. Total: '.$attendance->total_hours.' hrs',
                'location' => $locationName,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Server Error: '.$e->getMessage()], 400);
        }
    }

    /**
     * Get location name from coordinates using OpenStreetMap
     */
    private function getLocationName($latitude, $longitude)
    {
        try {
            $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat={$latitude}&lon={$longitude}&zoom=10";

            $opts = [
                'http' => [
                    'method' => 'GET',
                    'header' => 'User-Agent: AttendanceApp/1.0',
                ],
            ];
            $context = stream_context_create($opts);
            $response = @file_get_contents($url, false, $context);

            if ($response) {
                $data = json_decode($response, true);
                if (isset($data['address'])) {
                    $address = $data['address'];
                    $parts = [];

                    if (isset($address['suburb'])) {
                        $parts[] = $address['suburb'];
                    } elseif (isset($address['neighbourhood'])) {
                        $parts[] = $address['neighbourhood'];
                    }

                    if (isset($address['city'])) {
                        $parts[] = $address['city'];
                    } elseif (isset($address['town'])) {
                        $parts[] = $address['town'];
                    } elseif (isset($address['county'])) {
                        $parts[] = $address['county'];
                    }

                    return implode(', ', $parts) ?: ($data['display_name'] ?? null);
                }
            }
        } catch (\Exception $e) {
            \Log::error('Geocoding error: '.$e->getMessage());
        }

        return null;
    }

    /**
     * Pull attendance from all devices
     */
    public function pullFromDevices()
    {
        if (! auth()->user()->can('hr.biometric.devices.edit')) {
            return response()->json(['error' => 'Unauthorized action.'], 403);
        }

        // Increase execution time for biometric pull (can take 30-120 seconds)
        set_time_limit(180);
        ini_set('max_execution_time', 180);

        try {
            $devices = \App\Models\BiometricDevice::where('is_active', true)->get();

            if ($devices->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'error'   => 'No active biometric devices found. Please add/activate a device in Biometric Settings.',
                ], 422);
            }

            $syncService = app(\App\Services\BiometricSyncService::class);

            $results = [
                'created'    => 0,
                'duplicates' => 0,
                'failed'     => 0,
            ];
            $deviceMessages = [];

            foreach ($devices as $device) {
                try {
                    $result = $syncService->pullAttendanceFromDevice($device);
                    $results['created']    += $result['created']    ?? 0;
                    $results['duplicates'] += $result['duplicates'] ?? 0;
                    $results['failed']     += $result['failed']     ?? 0;
                    $deviceMessages[] = "{$device->name}: " . ($result['message'] ?? 'Done');
                } catch (\Exception $deviceEx) {
                    $results['failed']++;
                    $deviceMessages[] = "{$device->name}: FAILED — " . $deviceEx->getMessage();
                    \Log::error("Pull failed for device {$device->name}: " . $deviceEx->getMessage());
                }
            }

            $summary = "Synced: {$results['created']}, Duplicates: {$results['duplicates']}, Failed: {$results['failed']}.";
            if (count($deviceMessages) > 0) {
                $summary .= "\n" . implode("\n", $deviceMessages);
            }

            $overallSuccess = ($results['failed'] === 0 || $results['created'] > 0);

            return response()->json([
                'success' => $overallSuccess,
                'message' => $summary,
                'created' => $results['created'],
                'duplicates' => $results['duplicates'],
                'failed' => $results['failed'],
            ], $overallSuccess ? 200 : 422);

        } catch (\Exception $e) {
            \Log::error('Pull attendance critical error: ' . $e->getMessage());
            return response()->json(['error' => 'Pull failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Auto-generate or update daily payroll when employee checks out
     */
    private function autoGenerateDailyPayroll($employee, $attendance)
    {
        try {
            // Check if employee uses daily wages
            $employee->load('salaryStructure');
            
            if (!$employee->salaryStructure || !$employee->salaryStructure->use_daily_wages) {
                return;
            }

            // Check if payroll already exists for this date
            $attDateYmd = Carbon::parse($attendance->date)->format('Y-m-d');
            $payroll = \App\Models\Hr\Payroll::where('employee_id', $employee->id)
                ->where('payroll_type', 'daily')
                ->where('month', $attDateYmd)
                ->first();

            $payrollService = app(PayrollCalculationService::class);
            
            \DB::beginTransaction();

            if ($payroll) {
                // UPDATE Existing Payroll
                // 1. Snapshot old values for delta calculation
                $oldCarriedForwardToNext = $payroll->carried_forward_to_next ?? 0;

                // 2. Temporarily set employee pending deductions to what it was for THIS payroll
                // This ensures re-calculation uses the correct starting point
                $currentGlobalPending = $employee->pending_deductions;
                $employee->pending_deductions = $payroll->carried_forward_deduction ?? 0;

                // 3. Recalculate
                $payrollData = $payrollService->calculateDailyPayroll($employee, $attendance);

                // 4. Restore employee global pending (memory only, DB update comes later)
                $employee->pending_deductions = $currentGlobalPending;

                // 5. Update Payroll Record
                $payroll->update(Arr::except($payrollData, [
                    'allowance_details', 'deduction_details', 'new_pending_deductions'
                ]));

                // 6. Refresh Details (Delete old, add new)
                $payroll->details()->delete();
                $payrollService->savePayrollDetails(
                    $payroll,
                    $payrollData['allowance_details'] ?? [],
                    $payrollData['deduction_details'] ?? []
                );

                // 7. Update Employee Pending Deductions (Delta Logic)
                // We apply the DIFFERENCE between new and old result to the current global balance
                $newCarriedForwardToNext = $payrollData['new_pending_deductions'] ?? 0;
                $delta = $newCarriedForwardToNext - $oldCarriedForwardToNext;

                if ($delta != 0) {
                    // Fetch fresh instance to ensure atomicity/accuracy
                    $freshEmployee = Employee::find($employee->id);
                    $freshEmployee->update([
                        'pending_deductions' => $freshEmployee->pending_deductions + $delta
                    ]);
                }

                \Log::info("Daily payroll updated for employee {$employee->full_name} (ID: {$employee->id}). Delta: {$delta}");

            } else {
                // CREATE New Payroll
                $payrollData = $payrollService->calculateDailyPayroll($employee, $attendance);

                $payroll = \App\Models\Hr\Payroll::create(array_merge(
                    ['employee_id' => $employee->id],
                    Arr::except($payrollData, ['allowance_details', 'deduction_details', 'new_pending_deductions'])
                ));

                $payrollService->savePayrollDetails(
                    $payroll,
                    $payrollData['allowance_details'] ?? [],
                    $payrollData['deduction_details'] ?? []
                );

                $payrollService->updatePendingDeductions(
                    $employee,
                    $payrollData['new_pending_deductions'] ?? 0
                );
                
                \Log::info("Daily payroll auto-generated for employee {$employee->full_name} (ID: {$employee->id})");
            }

            \DB::commit();
            
        } catch (\Exception $e) {
            \DB::rollBack();
            \Log::error('Auto-generate daily payroll failed: ' . $e->getMessage());
        }
    }

    /**
     * Manually trigger mark absent command for the selected date (defaults to today)
     */
    public function markAbsent(Request $request)
    {
        if (! auth()->user()->can('hr.attendance.create')) {
            return response()->json(['error' => 'Unauthorized action.'], 403);
        }

        try {
            $date = $request->input('date') ? Carbon::parse($request->input('date'))->format('Y-m-d') : date('Y-m-d');
            \Illuminate\Support\Facades\Artisan::call('attendance:mark-absent', ['date' => $date]);

            return response()->json([
                'success' => true,
                'message' => "Absent marking process completed for {$date}.",
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}

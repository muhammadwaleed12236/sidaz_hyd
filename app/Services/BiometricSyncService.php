<?php

namespace App\Services;

use App\Models\BiometricDevice;
use App\Models\Hr\Attendance;
use App\Models\Hr\Employee;
use App\Models\Hr\HrSetting;
use Carbon\Carbon;

class BiometricSyncService
{
    protected BiometricDeviceService $deviceService;
    protected AttendanceMetricsService $metrics;

    public function __construct(BiometricDeviceService $deviceService, ?AttendanceMetricsService $metrics = null)
    {
        $this->deviceService = $deviceService;
        $this->metrics = $metrics ?? app(AttendanceMetricsService::class);
    }

    /**
     * Sync single employee to device
     */
    public function syncEmployeeToDevice(Employee $employee, BiometricDevice $device): array
    {
        // Generate device user ID if not exists
        if (! $employee->device_user_id) {
            $employee->device_user_id = $this->generateDeviceUserId($device);
        } else {
            // Check for potential duplicate ID conflict on this device
            $conflict = Employee::where('biometric_device_id', $device->id)
                ->where('device_user_id', $employee->device_user_id)
                ->where('id', '!=', $employee->id)
                ->exists();

            if ($conflict) {
                // ID conflict detected! Regenerate ID for this user
                $employee->device_user_id = $this->generateDeviceUserId($device);
            }
        }

        // Ensure strictly linked to this device
        if ($employee->biometric_device_id !== $device->id) {
            $employee->biometric_device_id = $device->id;
            $employee->save();
        }

        // Add user to device
        $success = $this->deviceService->addUserToDevice(
            $device,
            $employee->device_user_id,
            $employee->full_name
        );

        if ($success) {
            $employee->last_device_sync_at = now();
            $employee->save();

            return [
                'success' => true,
                'message' => 'Employee synced successfully. Device User ID: '.$employee->device_user_id,
                'device_user_id' => $employee->device_user_id,
            ];
        }

        return [
            'success' => false,
            'message' => 'Failed to sync employee to device.',
        ];
    }

    /**
     * Sync all employees to device
     */
    public function syncAllEmployeesToDevice(BiometricDevice $device): array
    {
        $employees = Employee::where('status', 'active')->get();
        $synced = 0;
        $failed = 0;

        if ($this->deviceService->isZkTeco($device)) {
            $zk = $this->deviceService->getZkClient($device, 6);
            if (! $zk->connect()) {
                return [
                    'success' => false,
                    'synced' => 0,
                    'failed' => $employees->count(),
                    'message' => "Could not connect to device {$device->name} ({$device->ip_address}:{$device->port}).",
                ];
            }

            try {
                $existingUsers = $zk->getUser();
                $existingUserIds = [];
                if (is_array($existingUsers)) {
                    foreach ($existingUsers as $u) {
                        $uidStr = trim((string) ($u['userid'] ?? $u['uid'] ?? ''));
                        if ($uidStr !== '') {
                            $existingUserIds[$uidStr] = true;
                        }
                    }
                }

                foreach ($employees as $employee) {
                    if (! $employee->device_user_id) {
                        $employee->device_user_id = $this->generateDeviceUserId($device);
                    }

                    if ($employee->biometric_device_id !== $device->id) {
                        $employee->biometric_device_id = $device->id;
                    }

                    $devId = (string) $employee->device_user_id;
                    $uid = (int) $devId;

                    $res = true;
                    // If not already registered on machine, add user to device
                    if (! isset($existingUserIds[$devId])) {
                        $res = (bool) $zk->setUser($uid, $devId, substr($employee->full_name, 0, 24), '');
                    }

                    if ($res) {
                        $employee->last_device_sync_at = now();
                        $employee->save();
                        $synced++;
                    } else {
                        $failed++;
                    }
                }
            } finally {
                $zk->disconnect();
            }

            return [
                'success' => true,
                'synced' => $synced,
                'failed' => $failed,
                'message' => "Successfully synced {$synced} employees to {$device->name}." . ($failed > 0 ? " Failed: {$failed}" : ''),
            ];
        }

        // Hikvision fallback
        foreach ($employees as $employee) {
            $result = $this->syncEmployeeToDevice($employee, $device);
            if ($result['success']) {
                $synced++;
            } else {
                $failed++;
            }
        }

        return [
            'success' => true,
            'synced' => $synced,
            'failed' => $failed,
            'message' => "Synced {$synced} employees. Failed: {$failed}",
        ];
    }

    /**
     * Get punch gap minutes from global settings
     */
    protected function getPunchGapMinutes(): int
    {
        return HrSetting::getPunchGapMinutes();
    }

    /**
     * Helper to parse Carbon datetime strictly bound to attendance record date
     */
    protected function getAttendanceDateTime(string $dateStr, ?string $timeVal): ?Carbon
    {
        if (empty($timeVal)) {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $timeVal)) {
            return Carbon::parse($timeVal);
        }

        $timeOnly = Carbon::parse($timeVal)->format('H:i:s');
        return Carbon::parse($dateStr . ' ' . $timeOnly);
    }

    /**
     * Pull attendance logs from device and create/merge attendance records
     */
    public function pullAttendanceFromDevice(BiometricDevice $device): array
    {
        try {
            $logs = $this->deviceService->getAttendanceLogs($device);
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'created' => 0,
                'skipped' => 0,
                'duplicates' => 0,
                'failed' => 1,
            ];
        }

        $pullStats = $this->deviceService->getLastPullStats();
        $result = $this->processAttendanceLogs($logs, $device);

        // Update device last sync time
        $device->last_sync_at = now();
        $device->save();

        $streamNote = '';
        if (! empty($pullStats['expected']) && empty($pullStats['complete'])) {
            $streamNote = " (Warning: partial UDP stream {$pullStats['received']}/{$pullStats['expected']} bytes — click Pull again if needed)";
        }

        $result['message'] .= $streamNote;

        return $result;
    }

    /**
     * Process normalized punch logs into hr_attendances while respecting Manual (HR) overrides,
     * single evening check-out punches, and overnight shifts.
     */
    public function processAttendanceLogs(array $logs, ?BiometricDevice $device = null): array
    {
        if (empty($logs)) {
            return [
                'success' => true,
                'message' => 'No attendance logs found on device.',
                'created' => 0,
                'skipped' => 0,
                'duplicates' => 0,
                'failed' => 0,
            ];
        }

        // Sort logs chronologically so first punch vs later punch pairing is deterministic
        usort($logs, function ($a, $b) {
            return strtotime($a['timestamp']) <=> strtotime($b['timestamp']);
        });

        // 1. Preload all employees mapped by device_user_id in a single query
        $employeesByDeviceUserId = Employee::with('shift')
            ->whereNotNull('device_user_id')
            ->get()
            ->keyBy(fn ($e) => (string) $e->device_user_id);

        $defaultShift = \App\Models\Hr\Shift::where('is_default', true)->first();
        $gap = $this->getPunchGapMinutes();

        // 2. Filter to recent logs (last 60 days) to prevent re-querying ancient history on every sync
        $cutoffDate = Carbon::now()->subDays(60)->startOfDay();
        $recentLogs = array_filter($logs, function ($l) use ($cutoffDate) {
            try {
                return Carbon::parse($l['timestamp'])->gte($cutoffDate);
            } catch (\Exception $e) {
                return false;
            }
        });
        $logsToProcess = ! empty($recentLogs) ? array_values($recentLogs) : $logs;

        // 3. Preload all relevant attendance records (including 1 day prior for night-shift check-outs)
        $employeeIds = $employeesByDeviceUserId->pluck('id')->toArray();
        $minDateStr = ! empty($logsToProcess)
            ? Carbon::parse($logsToProcess[0]['timestamp'])->subDay()->toDateString()
            : $cutoffDate->copy()->subDay()->toDateString();

        $existingAttendances = Attendance::whereIn('employee_id', $employeeIds)
            ->where('date', '>=', $minDateStr)
            ->get()
            ->keyBy(fn ($a) => $a->employee_id . '_' . Carbon::parse($a->date)->format('Y-m-d'));

        $created = 0;
        $skipped = 0;
        $duplicates = 0;
        $lastLogDate = null;

        foreach ($logsToProcess as $log) {
            $deviceUserId = (string) ($log['id'] ?? '');
            $employee = $employeesByDeviceUserId->get($deviceUserId);

            if (! $employee) {
                // Auto-fallback: check if an employee exists with this primary ID
                $fallbackEmp = Employee::with('shift')->find((int) $deviceUserId);
                if ($fallbackEmp) {
                    $fallbackEmp->device_user_id = $deviceUserId;
                    if ($fallbackEmp->status !== 'active') {
                        $fallbackEmp->status = 'active';
                    }
                    $fallbackEmp->save();
                    $employeesByDeviceUserId->put($deviceUserId, $fallbackEmp);
                    $employee = $fallbackEmp;
                } else {
                    $skipped++;
                    continue;
                }
            }

            if ($employee->status !== 'active') {
                $employee->status = 'active';
                $employee->save();
            }

            $timestamp = Carbon::parse($log['timestamp']);
            $date = $timestamp->toDateString();
            $lastLogDate = $date;

            // Night-shift check-out pairing: early morning punch belongs to previous day's open night shift
            $shiftWindow = $this->metrics->resolveShiftWindow($employee, $date, $defaultShift);
            if ($shiftWindow['is_night_shift'] && $timestamp->hour < 12) {
                $prevDate = $timestamp->copy()->subDay()->toDateString();
                $prevKey = $employee->id . '_' . $prevDate;
                $prevAtt = $existingAttendances[$prevKey] ?? null;

                if ($prevAtt && $prevAtt->check_in_time && $prevAtt->status !== 'leave') {
                    $prevIn = $this->metrics->parseAttendanceDateTime($prevDate, $prevAtt->check_in_time);
                    if ($prevIn && $prevIn->diffInMinutes($timestamp) >= $gap) {
                        if ($prevAtt->check_out_location === 'Manual (HR)' && ! empty($prevAtt->check_out_time)) {
                            $duplicates++;
                            continue;
                        }
                        $prevOut = $this->metrics->parseAttendanceDateTime($prevDate, $prevAtt->check_out_time);
                        if ($prevOut && $prevOut->lt($prevIn)) {
                            $prevOut->addDay();
                        }
                        if (! $prevOut || $timestamp->gt($prevOut)) {
                            $eval = $this->metrics->evaluateTimings($employee, $prevDate, $prevAtt->check_in_time, $timestamp->toDateTimeString(), $defaultShift);
                            $prevAtt->check_out_time = $timestamp->toDateTimeString();
                            $prevAtt->clock_out = $timestamp->format('H:i');
                            $prevAtt->check_out_location = 'Biometric Device';
                            $prevAtt->is_early_leave = $eval['is_early_leave'];
                            $prevAtt->early_leave_minutes = $eval['early_leave_minutes'];
                            $prevAtt->total_hours = $eval['total_hours'];
                            $prevAtt->save();
                            $created++;
                            continue;
                        }
                        $duplicates++;
                        continue;
                    }
                }
            }

            $attKey = $employee->id . '_' . $date;
            if (isset($existingAttendances[$attKey])) {
                $attendance = $existingAttendances[$attKey];
            } else {
                $attendance = Attendance::firstOrCreate([
                    'employee_id' => $employee->id,
                    'date' => $date,
                ], [
                    'status' => 'present',
                ]);
                $existingAttendances[$attKey] = $attendance;
            }

            // Never override approved/manual leave records
            if ($attendance->status === 'leave') {
                $duplicates++;
                continue;
            }

            // Case 1: Record has neither check-in nor check-out yet
            if (! $attendance->check_in_time && ! $attendance->check_out_time) {
                if ($this->metrics->isSinglePunchCheckOutOnly($employee, $date, $timestamp, $defaultShift)) {
                    // Late evening punch with missed morning check-in -> record as check-out, not fake late check-in
                    $eval = $this->metrics->evaluateTimings($employee, $date, null, $timestamp->toDateTimeString(), $defaultShift);
                    $attendance->check_out_time = $timestamp->toDateTimeString();
                    $attendance->clock_out = $timestamp->format('H:i');
                    $attendance->check_out_location = 'Biometric Device';
                    $attendance->status = 'present';
                    $attendance->is_late = false;
                    $attendance->late_minutes = 0;
                    $attendance->is_early_leave = $eval['is_early_leave'];
                    $attendance->early_leave_minutes = $eval['early_leave_minutes'];
                    $attendance->notes = 'Biometric Check-Out only (Missing Check-In)';
                    $attendance->save();
                    $created++;
                    continue;
                }

                $eval = $this->metrics->evaluateTimings($employee, $date, $timestamp->toDateTimeString(), null, $defaultShift);
                $attendance->is_late = $eval['is_late'];
                $attendance->late_minutes = $eval['late_minutes'];
                $attendance->is_early_in = $eval['is_early_in'];
                $attendance->early_in_minutes = $eval['early_in_minutes'];
                $attendance->status = $eval['is_late'] ? 'late' : 'present';
                $attendance->check_in_time = $timestamp->toDateTimeString();
                $attendance->clock_in = $timestamp->format('H:i');
                $attendance->check_in_location = 'Biometric Device';
                $attendance->save();
                $created++;
                continue;
            }

            // Case 2: Record has a biometric check-out only (morning check-in was missed)
            if (! $attendance->check_in_time && $attendance->check_out_time) {
                $existingOut = $this->metrics->parseAttendanceDateTime($date, $attendance->check_out_time);

                if ($existingOut && $timestamp->lt($existingOut) && $timestamp->diffInMinutes($existingOut) >= $gap) {
                    $eval = $this->metrics->evaluateTimings($employee, $date, $timestamp->toDateTimeString(), $existingOut->toDateTimeString(), $defaultShift);
                    $attendance->check_in_time = $timestamp->toDateTimeString();
                    $attendance->clock_in = $timestamp->format('H:i');
                    $attendance->check_in_location = 'Biometric Device';
                    $this->applyFullEvaluation($attendance, $eval);
                    $this->clearMissingCheckInNote($attendance);
                    $attendance->save();
                    $created++;
                    continue;
                }

                if ($existingOut && $timestamp->gt($existingOut) && $existingOut->diffInMinutes($timestamp) >= $gap
                    && $attendance->check_out_location !== 'Manual (HR)') {
                    // Two punches arrived in the evening window -> earlier was check-in, newer is check-out
                    $eval = $this->metrics->evaluateTimings($employee, $date, $existingOut->toDateTimeString(), $timestamp->toDateTimeString(), $defaultShift);
                    $attendance->check_in_time = $existingOut->toDateTimeString();
                    $attendance->clock_in = $existingOut->format('H:i');
                    $attendance->check_in_location = $attendance->check_out_location ?: 'Biometric Device';
                    $attendance->check_out_time = $timestamp->toDateTimeString();
                    $attendance->clock_out = $timestamp->format('H:i');
                    $attendance->check_out_location = 'Biometric Device';
                    $this->applyFullEvaluation($attendance, $eval);
                    $this->clearMissingCheckInNote($attendance);
                    $attendance->save();
                    $created++;
                    continue;
                }

                $duplicates++;
                continue;
            }

            // Case 3: Check-in already exists (Manual HR or Biometric) -> safely attach/update Biometric Check-Out
            $checkInTime = $this->metrics->parseAttendanceDateTime($date, $attendance->check_in_time);

            if ($checkInTime && ($timestamp->lte($checkInTime) || $checkInTime->diffInMinutes($timestamp) < $gap)) {
                $duplicates++;
                continue;
            }

            // Respect Manual (HR) check-out override
            if ($attendance->check_out_location === 'Manual (HR)' && ! empty($attendance->check_out_time)) {
                $duplicates++;
                continue;
            }

            $checkOutTime = $this->metrics->parseAttendanceDateTime($date, $attendance->check_out_time);
            if ($checkOutTime && $checkInTime && $checkOutTime->lt($checkInTime)) {
                $checkOutTime->addDay();
            }

            if ($checkOutTime && $timestamp->lte($checkOutTime)) {
                $duplicates++;
                continue;
            }

            $eval = $this->metrics->evaluateTimings($employee, $date, $attendance->check_in_time, $timestamp->toDateTimeString(), $defaultShift);
            $attendance->check_out_time = $timestamp->toDateTimeString();
            $attendance->clock_out = $timestamp->format('H:i');
            $attendance->check_out_location = 'Biometric Device';
            $attendance->is_early_leave = $eval['is_early_leave'];
            $attendance->early_leave_minutes = $eval['early_leave_minutes'];
            $attendance->total_hours = $eval['total_hours'];
            $this->clearMissingCheckInNote($attendance);
            $attendance->save();
            $created++;
        }

        $devName = $device ? $device->name : 'Manual Log Batch';
        \Log::info("Biometric pull completed for {$devName}: Created/Updated {$created}, Duplicates {$duplicates}, Skipped {$skipped}.");

        return [
            'success' => true,
            'created' => $created,
            'skipped' => $skipped,
            'duplicates' => $duplicates,
            'failed' => 0,
            'last_log_date' => $lastLogDate,
            'message' => "Processed attendance. Synced: {$created}, Skipped (no employee): {$skipped}, Duplicates ignored: {$duplicates}" . ($lastLogDate ? ". Latest Date: $lastLogDate" : ''),
        ];
    }

    private function applyFullEvaluation(Attendance $attendance, array $eval): void
    {
        $attendance->is_late = $eval['is_late'];
        $attendance->late_minutes = $eval['late_minutes'];
        $attendance->is_early_in = $eval['is_early_in'];
        $attendance->early_in_minutes = $eval['early_in_minutes'];
        $attendance->is_early_leave = $eval['is_early_leave'];
        $attendance->early_leave_minutes = $eval['early_leave_minutes'];
        $attendance->total_hours = $eval['total_hours'];
        $attendance->status = $eval['is_late'] ? 'late' : 'present';
    }

    private function clearMissingCheckInNote(Attendance $attendance): void
    {
        if ($attendance->notes === 'Biometric Check-Out only (Missing Check-In)') {
            $attendance->notes = null;
        }
    }

    /**
     * Calculate and set total hours worked
     */
    protected function calculateTotalHours(Attendance $attendance): void
    {
        if ($attendance->check_in_time && $attendance->check_out_time) {
            $checkIn = $this->getAttendanceDateTime($attendance->date, $attendance->check_in_time);
            $checkOut = $this->getAttendanceDateTime($attendance->date, $attendance->check_out_time);
            if ($checkIn && $checkOut) {
                if ($checkOut->lt($checkIn)) {
                    $checkOut->addDay();
                }
                $attendance->total_hours = min(24, round($checkOut->diffInMinutes($checkIn) / 60, 2));
            }
        }
    }

    /**
     * Generate unique device user ID
     */
    protected function generateDeviceUserId(BiometricDevice $device): string
    {
        // Get the highest device_user_id for this device
        $lastEmployee = Employee::where('biometric_device_id', $device->id)
            ->whereNotNull('device_user_id')
            ->orderByRaw('CAST(device_user_id AS UNSIGNED) DESC')
            ->first();

        $nextId = $lastEmployee ? (int) $lastEmployee->device_user_id + 1 : 1;

        return (string) $nextId;
    }
}

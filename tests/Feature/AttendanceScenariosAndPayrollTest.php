<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\BiometricDevice;
use App\Models\Hr\Attendance;
use App\Models\Hr\Department;
use App\Models\Hr\Designation;
use App\Models\Hr\Employee;
use App\Models\Hr\EmployeeSalaryStructure;
use App\Models\Hr\Holiday;
use App\Models\Hr\HrPolicy;
use App\Models\Hr\Leave;
use App\Models\Hr\Payroll;
use App\Models\Hr\SalaryStructure;
use App\Models\Hr\Shift;
use App\Models\User;
use App\Services\BiometricDeviceService;
use App\Services\BiometricSyncService;
use App\Services\PayrollCalculationService;
use Carbon\Carbon;
use Fsuuaas\Zkteco\Lib\Helper\Util as ZkUtil;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Arr;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AttendanceScenariosAndPayrollTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createAuthorizedHrUser(): User
    {
        $perms = [
            'hr.attendance.view',
            'hr.attendance.create',
            'hr.payroll.view',
            'hr.payroll.create',
            'hr.payroll.edit',
            'hr.employees.view',
            'hr.employees.create',
            'hr.holidays.view',
            'hr.holidays.create',
            'hr.leaves.view',
            'hr.leaves.create',
            'hr.leaves.approve',
        ];

        foreach ($perms as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create();
        $user->givePermissionTo($perms);

        return $user;
    }

    private function createShift(string $start = '08:30:00', string $end = '18:00:00', int $grace = 5, array $offDays = [5]): Shift
    {
        return Shift::create([
            'name' => 'Test Shift ' . uniqid(),
            'start_time' => $start,
            'end_time' => $end,
            'grace_minutes' => $grace,
            'weekly_off_days' => $offDays,
            'is_default' => false,
        ]);
    }

    private function createEmployee(Shift $shift, array $overrides = []): Employee
    {
        $dept = Department::firstOrCreate(['name' => 'Test Attendance Dept']);
        $desig = Designation::firstOrCreate(['name' => 'Test Attendance Role']);

        return Employee::create(array_merge([
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'shift_id' => $shift->id,
            'first_name' => 'TestEmp',
            'last_name' => uniqid(),
            'email' => 'emp_' . uniqid() . '@example.test',
            'phone' => '03001234567',
            'joining_date' => '2026-10-01',
            'status' => 'active',
            'weekly_off_days' => $shift->weekly_off_days,
        ], $overrides));
    }

    private function createSpecificPolicy(Employee $employee, array $overrides = []): HrPolicy
    {
        return HrPolicy::create(array_merge([
            'name' => 'Test Policy ' . uniqid(),
            'applies_to' => 'specific',
            'employee_ids' => [$employee->id],
            'is_default' => false,
            'is_active' => true,
            'overtime_enabled' => true,
            'overtime_min_minutes' => 60,
            'overtime_rate_type' => 'fixed',
            'overtime_multiplier' => 1.5,
            'overtime_fixed_rate' => 100,
            'late_grace_minutes' => 15,
            'late_penalty_type' => '3_lates_1_day',
            'late_penalty_amount' => 0,
            'absence_deduction_type' => 'salary_divided_by_30',
            'absence_fixed_amount' => 0,
            'early_checkout_penalty_type' => '3_earlies_1_day',
            'early_checkout_penalty_amount' => 0,
            'min_hours_half_day' => 4,
            'half_day_deduction_type' => 'none',
            'half_day_fixed_amount' => 0,
        ], $overrides));
    }

    private function buildZkRecord(int $uid, string $userId, int $state, string $timestamp): string
    {
        $rec = str_repeat("\0", 40);
        // Bytes 0..1: UID (little-endian uint16)
        $rec = substr_replace($rec, pack('v', $uid), 0, 2);
        // Bytes 2..10: User ID string padded with NULs
        $idPadded = str_pad(substr($userId, 0, 9), 9, "\0");
        $rec = substr_replace($rec, $idPadded, 2, 9);
        // Byte 26: Verification state
        $rec[26] = chr($state);
        // Bytes 27..30: Encoded timestamp (little-endian uint32)
        $encodedTime = ZkUtil::encodeTime($timestamp);
        $rec = substr_replace($rec, pack('V', $encodedTime), 27, 4);

        return $rec;
    }

    public function test_zkteco_binary_packet_parser_handles_header_years_and_packet_drop(): void
    {
        $service = app(BiometricDeviceService::class);

        // Two clean aligned 40-byte records including year 2027
        $r0 = $this->buildZkRecord(1, '4', 1, '2026-11-16 08:30:15');
        $r1 = $this->buildZkRecord(2, '11', 1, '2027-01-05 18:05:10');
        $r2 = $this->buildZkRecord(3, '25', 1, '2026-11-18 09:01:22');

        $expectedTotalBytes = (3 * 40) + 4; // 124 bytes total payload announced by ZKTeco
        $declaredPayloadSize = $expectedTotalBytes - 4; // 120 bytes inside Packet 0 bytes 8..11

        $packet0 = str_repeat("\x11", 8) . pack('V', $declaredPayloadSize) . $r0 . substr($r1, 0, 20);
        $packet1 = str_repeat("\x22", 8) . substr($r1, 20, 20) . $r2;

        $parsed = $service->parseZkTecoAttendancePackets([$packet0, $packet1], $expectedTotalBytes);

        $this->assertCount(3, $parsed);
        $this->assertSame(['id' => '4', 'timestamp' => '2026-11-16 08:30:15', 'state' => 1, 'uid' => '1'], $parsed[0]);
        $this->assertSame(['id' => '11', 'timestamp' => '2027-01-05 18:05:10', 'state' => 1, 'uid' => '2'], $parsed[1]);
        $this->assertSame(['id' => '25', 'timestamp' => '2026-11-18 09:01:22', 'state' => 1, 'uid' => '3'], $parsed[2]);

        // Simulate mid-stream UDP packet loss shifting alignment by 13 junk bytes before $r2
        $shiftedPacket1 = str_repeat("\x33", 8) . str_repeat("\xFF", 13) . $r2;
        $recovered = $service->parseZkTecoAttendancePackets([$shiftedPacket1], 0);

        $this->assertCount(1, $recovered);
        $this->assertSame('25', $recovered[0]['id']);
        $this->assertSame('2026-11-18 09:01:22', $recovered[0]['timestamp']);
    }

    public function test_scenario_1_device_check_in_and_out_plus_night_shift_pairing(): void
    {
        $dayShift = $this->createShift('08:30:00', '18:00:00', 5, [5]);
        $dayEmp = $this->createEmployee($dayShift, ['device_user_id' => '9101']);
        $this->createSpecificPolicy($dayEmp, ['late_grace_minutes' => 15]);

        $nightShift = $this->createShift('20:00:00', '08:00:00', 15, [5]);
        $nightEmp = $this->createEmployee($nightShift, ['device_user_id' => '9102']);
        $this->createSpecificPolicy($nightEmp, ['late_grace_minutes' => 15]);

        $dDay = Carbon::today()->subDays(4)->format('Y-m-d');
        $dNightIn = Carbon::today()->subDays(3)->format('Y-m-d');
        $dNightOut = Carbon::today()->subDays(2)->format('Y-m-d');

        $syncService = app(BiometricSyncService::class);
        $res = $syncService->processAttendanceLogs([
            // Day shift: morning check-in within grace + evening check-out
            ['id' => '9101', 'timestamp' => "{$dDay} 08:32:20", 'state' => 1, 'uid' => '1'],
            ['id' => '9101', 'timestamp' => "{$dDay} 18:10:45", 'state' => 1, 'uid' => '2'],
            // Night shift: check-in at 20:05 and next-morning check-out at 08:15
            ['id' => '9102', 'timestamp' => "{$dNightIn} 20:05:00", 'state' => 1, 'uid' => '3'],
            ['id' => '9102', 'timestamp' => "{$dNightOut} 08:15:00", 'state' => 1, 'uid' => '4'],
        ]);

        $this->assertTrue($res['success']);

        $dayAtt = Attendance::where('employee_id', $dayEmp->id)->whereDate('date', $dDay)->first();
        $this->assertNotNull($dayAtt);
        $this->assertSame('present', $dayAtt->status);
        $this->assertFalse((bool) $dayAtt->is_late);
        $this->assertSame('Biometric Device', $dayAtt->check_in_location);
        $this->assertSame('Biometric Device', $dayAtt->check_out_location);
        $this->assertEqualsWithDelta(9.63, (float) $dayAtt->total_hours, 0.03);

        // Night shift checkout should pair onto $dNightIn and NOT create a phantom morning check-in on $dNightOut
        $nightAtt = Attendance::where('employee_id', $nightEmp->id)->whereDate('date', $dNightIn)->first();
        $this->assertNotNull($nightAtt);
        $this->assertSame('present', $nightAtt->status);
        $this->assertStringContainsString('20:05:00', $nightAtt->check_in_time);
        $this->assertStringContainsString('08:15:00', $nightAtt->check_out_time);
        $this->assertEqualsWithDelta(12.17, (float) $nightAtt->total_hours, 0.03);

        $phantomNextDay = Attendance::where('employee_id', $nightEmp->id)->whereDate('date', $dNightOut)->first();
        $this->assertNull($phantomNextDay);
    }

    public function test_scenario_2a_manual_check_in_first_then_biometric_check_out_pull(): void
    {
        $user = $this->createAuthorizedHrUser();
        $shift = $this->createShift('08:30:00', '18:00:00', 5, [5]);
        $emp = $this->createEmployee($shift, ['device_user_id' => '9201']);
        $this->createSpecificPolicy($emp, ['late_grace_minutes' => 15]);

        $targetDate = Carbon::today()->subDays(2)->format('Y-m-d');

        // Step 1: Employee forgot morning punch; HR manually enters check-in only
        $resp = $this->actingAs($user)->postJson(route('hr.attendance.store'), [
            'date' => $targetDate,
            'attendance' => [
                $emp->id => [
                    'is_dirty' => '1',
                    'status' => 'present',
                    'clock_in' => '08:30',
                    'clock_out' => '',
                ],
            ],
        ]);
        $resp->assertStatus(200);

        $att = Attendance::where('employee_id', $emp->id)->whereDate('date', $targetDate)->first();
        $this->assertNotNull($att);
        $this->assertSame('present', $att->status);
        $this->assertSame('Manual (HR)', $att->check_in_location);
        $this->assertNull($att->check_out_time);

        // Step 2: Evening punch arrives on biometric device and HR clicks Pull
        $syncService = app(BiometricSyncService::class);
        $syncService->processAttendanceLogs([
            ['id' => '9201', 'timestamp' => "{$targetDate} 18:05:33", 'state' => 1, 'uid' => '1'],
        ]);

        $att->refresh();
        $this->assertStringContainsString('08:30:00', $att->check_in_time);
        $this->assertSame('Manual (HR)', $att->check_in_location);
        $this->assertStringContainsString('18:05:33', $att->check_out_time);
        $this->assertSame('Biometric Device', $att->check_out_location);
        $this->assertEqualsWithDelta(9.58, (float) $att->total_hours, 0.03);
        $this->assertFalse((bool) $att->is_late);

        // Re-pulling logs later must not overwrite Manual (HR) check-in
        $syncService->processAttendanceLogs([
            ['id' => '9201', 'timestamp' => "{$targetDate} 09:45:00", 'state' => 1, 'uid' => '2'],
            ['id' => '9201', 'timestamp' => "{$targetDate} 18:05:33", 'state' => 1, 'uid' => '3'],
        ]);
        $att->refresh();
        $this->assertStringContainsString('08:30:00', $att->check_in_time);
        $this->assertSame('Manual (HR)', $att->check_in_location);
    }

    public function test_scenario_2b_biometric_evening_check_out_pull_first_then_manual_check_in(): void
    {
        $user = $this->createAuthorizedHrUser();
        $shift = $this->createShift('08:30:00', '18:00:00', 5, [5]);
        $emp = $this->createEmployee($shift, ['device_user_id' => '9202']);
        $this->createSpecificPolicy($emp, ['late_grace_minutes' => 15]);

        $targetDate = Carbon::today()->subDays(2)->format('Y-m-d');

        // Step 1: Employee only punched at evening (forgot morning check-in) and HR pulls first
        $syncService = app(BiometricSyncService::class);
        $syncService->processAttendanceLogs([
            ['id' => '9202', 'timestamp' => "{$targetDate} 18:05:20", 'state' => 1, 'uid' => '1'],
        ]);

        $att = Attendance::where('employee_id', $emp->id)->whereDate('date', $targetDate)->first();
        $this->assertNotNull($att);
        $this->assertNull($att->check_in_time);
        $this->assertStringContainsString('18:05:20', $att->check_out_time);
        $this->assertSame('Biometric Device', $att->check_out_location);
        $this->assertSame('present', $att->status);
        $this->assertFalse((bool) $att->is_late);
        $this->assertSame(0, (int) $att->late_minutes);
        $this->assertSame('Biometric Check-Out only (Missing Check-In)', $att->notes);

        // Step 2: HR opens Daily Attendance and adds manual morning clock_in = 08:30 alongside existing 18:05
        $resp = $this->actingAs($user)->postJson(route('hr.attendance.store'), [
            'date' => $targetDate,
            'attendance' => [
                $emp->id => [
                    'is_dirty' => '1',
                    'status' => 'present',
                    'clock_in' => '08:30',
                    'clock_out' => '18:05',
                ],
            ],
        ]);
        $resp->assertStatus(200);

        $att->refresh();
        $this->assertStringContainsString('08:30:00', $att->check_in_time);
        $this->assertSame('Manual (HR)', $att->check_in_location);
        // Check-out seconds (:20) and Biometric Device source are preserved because HR kept 18:05
        $this->assertStringContainsString('18:05:20', $att->check_out_time);
        $this->assertSame('Biometric Device', $att->check_out_location);
        $this->assertEqualsWithDelta(9.58, (float) $att->total_hours, 0.03);
        $this->assertNull($att->notes);
    }

    public function test_scenario_2c_biometric_check_in_and_manual_check_out_never_overwritten(): void
    {
        $user = $this->createAuthorizedHrUser();
        $shift = $this->createShift('08:30:00', '18:00:00', 5, [5]);
        $emp = $this->createEmployee($shift, ['device_user_id' => '9203']);
        $this->createSpecificPolicy($emp, ['late_grace_minutes' => 15]);

        $targetDate = Carbon::today()->subDays(2)->format('Y-m-d');
        $syncService = app(BiometricSyncService::class);

        // Step 1: Biometric pull captures morning punch with seconds
        $syncService->processAttendanceLogs([
            ['id' => '9203', 'timestamp' => "{$targetDate} 08:25:42", 'state' => 1, 'uid' => '1'],
        ]);

        // Step 2: HR manually saves evening check-out 18:10 while leaving clock_in at 08:25
        $resp = $this->actingAs($user)->postJson(route('hr.attendance.store'), [
            'date' => $targetDate,
            'attendance' => [
                $emp->id => [
                    'is_dirty' => '1',
                    'status' => 'present',
                    'clock_in' => '08:25',
                    'clock_out' => '18:10',
                ],
            ],
        ]);
        $resp->assertStatus(200);

        $att = Attendance::where('employee_id', $emp->id)->whereDate('date', $targetDate)->first();
        $this->assertStringContainsString('08:25:42', $att->check_in_time);
        $this->assertSame('Biometric Device', $att->check_in_location);
        $this->assertStringContainsString('18:10:00', $att->check_out_time);
        $this->assertSame('Manual (HR)', $att->check_out_location);

        // Step 3: Later pull with another timestamp must NOT overwrite Manual (HR) check-out
        $syncService->processAttendanceLogs([
            ['id' => '9203', 'timestamp' => "{$targetDate} 18:45:00", 'state' => 1, 'uid' => '2'],
        ]);
        $att->refresh();
        $this->assertStringContainsString('18:10:00', $att->check_out_time);
        $this->assertSame('Manual (HR)', $att->check_out_location);
    }

    public function test_scenario_3_manual_both_times_night_shift_and_mark_absent_for_selected_date(): void
    {
        $user = $this->createAuthorizedHrUser();
        $nightShift = $this->createShift('20:00:00', '08:00:00', 15, [5]);
        $nightEmp = $this->createEmployee($nightShift, ['joining_date' => '2026-10-01']);
        $this->createSpecificPolicy($nightEmp, ['late_grace_minutes' => 15]);

        $thursday = '2026-11-12';
        $fridayOff = '2026-11-06'; // Carbon::FRIDAY === 5
        $tuesday = '2026-11-03';

        // Both manual check-in & check-out across midnight (night shift)
        $resp = $this->actingAs($user)->postJson(route('hr.attendance.store'), [
            'date' => $thursday,
            'attendance' => [
                $nightEmp->id => [
                    'is_dirty' => '1',
                    'status' => 'present',
                    'clock_in' => '20:00',
                    'clock_out' => '08:00',
                ],
            ],
        ]);
        $resp->assertStatus(200);

        $nightAtt = Attendance::where('employee_id', $nightEmp->id)->whereDate('date', $thursday)->first();
        $this->assertNotNull($nightAtt);
        $this->assertSame('present', $nightAtt->status);
        $this->assertFalse((bool) $nightAtt->is_late);
        $this->assertFalse((bool) $nightAtt->is_early_leave);
        $this->assertEqualsWithDelta(12.0, (float) $nightAtt->total_hours, 0.01);

        // Approved leave prevents manually marking absent on that day
        Leave::create([
            'employee_id' => $nightEmp->id,
            'leave_type' => 'Sick',
            'start_date' => $tuesday,
            'end_date' => $tuesday,
            'reason' => 'Fever',
            'status' => 'approved',
        ]);

        $absentBlocked = $this->actingAs($user)->postJson(route('hr.attendance.store'), [
            'date' => $tuesday,
            'attendance' => [
                $nightEmp->id => [
                    'is_dirty' => '1',
                    'status' => 'absent',
                    'clock_in' => '',
                    'clock_out' => '',
                ],
            ],
        ]);
        $absentBlocked->assertStatus(422);

        // mark-absent on Friday weekly off [5] skips creating Absent for $nightEmp
        $markFriday = $this->actingAs($user)->postJson(route('hr.attendance.mark-absent'), [
            'date' => $fridayOff,
        ]);
        $markFriday->assertStatus(200);
        $this->assertNull(Attendance::where('employee_id', $nightEmp->id)->whereDate('date', $fridayOff)->first());

        // mark-absent on Tuesday working day with approved leave marks 'leave', while another unmarked emp gets 'absent'
        $dayEmp = $this->createEmployee($this->createShift('08:30:00', '18:00:00', 5, [5]), ['joining_date' => '2026-10-01']);
        $markTuesday = $this->actingAs($user)->postJson(route('hr.attendance.mark-absent'), [
            'date' => $tuesday,
        ]);
        $markTuesday->assertStatus(200);

        $leaveAtt = Attendance::where('employee_id', $nightEmp->id)->whereDate('date', $tuesday)->first();
        $this->assertNotNull($leaveAtt);
        $this->assertSame('leave', $leaveAtt->status);

        $absentAtt = Attendance::where('employee_id', $dayEmp->id)->whereDate('date', $tuesday)->first();
        $this->assertNotNull($absentAtt);
        $this->assertSame('absent', $absentAtt->status);
    }

    public function test_ledger_monthly_detail_and_payroll_reconciliation_for_missing_days_and_friday_off(): void
    {
        $user = $this->createAuthorizedHrUser();

        // Shift has grace_minutes=5, but HrPolicy overrides to 20 -> verify 08:48 is NOT late!
        $shift = $this->createShift('08:30:00', '18:00:00', 5, [5]);
        $emp = $this->createEmployee($shift, [
            'joining_date' => '2026-11-01',
            'weekly_off_days' => [5], // Friday
        ]);

        $this->createSpecificPolicy($emp, [
            'late_grace_minutes' => 20,
            'late_penalty_type' => '3_lates_1_day',
            'absence_deduction_type' => 'salary_divided_by_30',
            'early_checkout_penalty_type' => 'none',
            'overtime_enabled' => true,
            'overtime_min_minutes' => 60,
            'overtime_rate_type' => 'fixed',
            'overtime_fixed_rate' => 100,
        ]);

        $structure = SalaryStructure::create([
            'employee_id' => $emp->id,
            'name' => 'Test Monthly Structure',
            'salary_type' => 'salary',
            'base_salary' => 30000, // 1000/day
            'use_daily_wages' => false,
            'allowances' => [],
            'deductions' => [],
        ]);
        EmployeeSalaryStructure::create([
            'employee_id' => $emp->id,
            'salary_structure_id' => $structure->id,
            'start_date' => '2026-11-01',
            'is_active' => true,
            'is_custom' => false,
        ]);

        // Holiday on Nov 9 (Monday) & Approved Leave on Nov 12 (Thursday)
        // Nov 2026 Fridays: Nov 06, 13, 20, 27 (4 Fridays) -> total calendar days = 30
        // Working days in Nov 2026 = 30 - 4 Fridays - 1 Holiday (Nov 09) = 25 working days
        Holiday::firstOrCreate(['date' => '2026-11-09'], [
            'name' => 'Test Holiday Nov 9',
            'type' => 'public',
        ]);
        Leave::create([
            'employee_id' => $emp->id,
            'leave_type' => 'Casual',
            'start_date' => '2026-11-12',
            'end_date' => '2026-11-12',
            'reason' => 'Personal',
            'status' => 'approved',
        ]);

        // Build punches on specific Nov 2026 working days:
        // Borderline 08:48 on Nov 01 (within 20m HrPolicy grace -> must stay on-time, not mutated to late)
        // 3 Late punches (> 08:50): Nov 02 (08:52), Nov 03 (08:55), Nov 04 (09:00)
        // 1 OT day: Nov 05 (08:30 - 20:00 => 2 hrs OT = Rs. 200)
        // Recorded Absent on Nov 10
        // Remaining 18 working days left completely UNRECORDED (Nov 11, 14..19, 21..26, 28..30 -> Wait let's count exactly!)
        $punched = [
            '2026-11-01' => ['in' => '08:48:00', 'out' => '18:00:00', 'status' => 'present'],
            '2026-11-02' => ['in' => '08:52:00', 'out' => '18:00:00', 'status' => 'late'],
            '2026-11-03' => ['in' => '08:55:00', 'out' => '18:00:00', 'status' => 'late'],
            '2026-11-04' => ['in' => '09:00:00', 'out' => '18:00:00', 'status' => 'late'],
            '2026-11-05' => ['in' => '08:30:00', 'out' => '20:00:00', 'status' => 'present'],
        ];

        foreach ($punched as $d => $p) {
            Attendance::create([
                'employee_id' => $emp->id,
                'date' => $d,
                'status' => $p['status'],
                'clock_in' => substr($p['in'], 0, 5),
                'clock_out' => substr($p['out'], 0, 5),
                'check_in_time' => "{$d} {$p['in']}",
                'check_out_time' => "{$d} {$p['out']}",
                'is_late' => false, // Intentionally set false to prove read-only evaluators use timestamps & HrPolicy!
                'late_minutes' => 0,
                'total_hours' => 9.5,
            ]);
        }

        // Recorded absent on Nov 10
        Attendance::create([
            'employee_id' => $emp->id,
            'date' => '2026-11-10',
            'status' => 'absent',
        ]);

        // Expected totals across Nov 2026 (working days = 25; Fridays = 4; Holiday = 1; Leave = 1):
        // Attended = 5 (2 on-time + 3 late)
        // Leave = 1 (Nov 12)
        // Absent = 25 - 5 - 1 = 19 (1 recorded + 18 unrecorded past working days!)
        // Deduction = (19 absent + 1 leave) * 1000 + 1000 (3 lates = 1 day) = 21000
        // OT = 2 hrs * 100 = 200; Net = 30000 + 200 - 21000 = 9200

        // 1. Verify Ledger renders cleanly & does NOT mutate Nov 01 DB row
        $ledgerResp = $this->actingAs($user)->get(route('hr.attendance.ledger', [
            'employee_id' => $emp->id,
            'month' => '2026-11',
        ]));
        $ledgerResp->assertStatus(200);
        $ledgerResp->assertSee('Absent (Unmarked)');
        $ledgerResp->assertSee('Weekly Off');

        $nov1AfterLedger = Attendance::where('employee_id', $emp->id)->whereDate('date', '2026-11-01')->first();
        $this->assertSame('present', $nov1AfterLedger->status);
        $this->assertFalse((bool) $nov1AfterLedger->is_late);

        // 2. Verify Employee Monthly Detail API matches identically
        $detailResp = $this->actingAs($user)->getJson(route('hr.employees.monthly-detail', [
            'employee' => $emp->id,
            'month' => '2026-11',
        ]));
        $detailResp->assertStatus(200);
        $detailSummary = $detailResp->json('summary');
        $this->assertSame(25, $detailSummary['working_days']);
        $this->assertSame(2, $detailSummary['present']);
        $this->assertSame(3, $detailSummary['late']);
        $this->assertSame(19, $detailSummary['absent']);
        $this->assertSame(1, $detailSummary['absent_recorded']);
        $this->assertSame(18, $detailSummary['absent_unrecorded']);
        $this->assertSame(1, $detailSummary['leave']);
        $this->assertSame(1, $detailSummary['holiday']);
        $this->assertSame(4, $detailSummary['off_day']);

        // 3. Verify PayrollCalculationService matches Ledger & Monthly Detail
        $calcService = app(PayrollCalculationService::class);
        $payrollData = $calcService->calculateMonthlyPayroll($emp, '2026-11');

        $this->assertSame(25, $payrollData['attendance_breakdown']['total_working_days']);
        $this->assertSame(5, $payrollData['attendance_breakdown']['days_present']);
        $this->assertSame(19, $payrollData['attendance_breakdown']['days_absent']);
        $this->assertSame(1, $payrollData['attendance_breakdown']['days_leave']);
        $this->assertSame(3, $payrollData['attendance_breakdown']['late_check_ins']);
        // 19 absent * 1000 + 1000 (3 lates) = 20000; 1 leave (Nov 12) is Paid (no deduction)
        $this->assertEqualsWithDelta(20000.0, (float) $payrollData['attendance_deductions'], 0.01);
        $this->assertEqualsWithDelta(10200.0, (float) $payrollData['net_salary'], 0.01);

        // 4. Save Payroll & verify PayrollController details endpoint returns exact same reconciled metrics
        $payroll = Payroll::create(array_merge(
            ['employee_id' => $emp->id],
            Arr::except($payrollData, ['allowance_details', 'deduction_details', 'attendance_breakdown'])
        ));
        $calcService->savePayrollDetails(
            $payroll,
            $payrollData['allowance_details'] ?? [],
            $payrollData['deduction_details'] ?? []
        );

        $payrollDetailsResp = $this->actingAs($user)->getJson(route('hr.payroll.details', $payroll->id));
        $payrollDetailsResp->assertStatus(200);
        $attBreakdown = $payrollDetailsResp->json('attendance_breakdown');
        $this->assertSame(25, $attBreakdown['total_working_days']);
        $this->assertSame(5, $attBreakdown['days_present_total']);
        $this->assertSame(19, $attBreakdown['days_absent']);
        $this->assertSame(1, $attBreakdown['days_leave']);
        $this->assertSame(18, $attBreakdown['days_absent_unrecorded']);
        $this->assertSame(3, $attBreakdown['late_check_ins']);
        $this->assertEqualsWithDelta(2.0, (float) $attBreakdown['overtime_hours'], 0.01);
        $this->assertEqualsWithDelta(200.0, (float) $attBreakdown['overtime_earnings'], 0.01);
        $this->assertEqualsWithDelta(20000.0, (float) $attBreakdown['total_deduction'], 0.01);
        $this->assertNotContains('12/11/2026', array_column($attBreakdown['absent_records'], 'date'));
        $this->assertContains('12/11/2026', array_column($attBreakdown['leave_records'], 'date'));
        $this->assertSame(0, $attBreakdown['leave_records'][0]['deduction']);
    }

    public function test_daily_attendance_page_and_auto_generate_daily_payroll_on_manual_checkout(): void
    {
        $user = $this->createAuthorizedHrUser();
        $shift = $this->createShift('08:30:00', '18:00:00', 15, [5]);
        $emp = $this->createEmployee($shift, ['joining_date' => '2026-10-01']);

        $dailyStruct = SalaryStructure::create([
            'employee_id' => $emp->id,
            'name' => 'Daily Wage Structure',
            'salary_type' => 'salary',
            'base_salary' => 0,
            'use_daily_wages' => true,
            'daily_wages' => 1200,
            'allowances' => [],
            'deductions' => [],
        ]);
        EmployeeSalaryStructure::create([
            'employee_id' => $emp->id,
            'salary_structure_id' => $dailyStruct->id,
            'start_date' => '2026-10-01',
            'is_active' => true,
            'is_custom' => false,
        ]);

        $dateStr = '2026-11-14';

        // Daily Attendance GET renders cleanly on Holiday / Weekly Off without errors
        $indexResp = $this->actingAs($user)->get(route('hr.attendance.index', ['date' => '2026-11-06']));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('Weekly Off');

        // Saving manual In & Out triggers autoGenerateDailyPayroll with month=$dateStr (first save)
        $save1 = $this->actingAs($user)->postJson(route('hr.attendance.store'), [
            'date' => $dateStr,
            'attendance' => [
                $emp->id => [
                    'is_dirty' => '1',
                    'status' => 'present',
                    'clock_in' => '08:30',
                    'clock_out' => '18:00',
                ],
            ],
        ]);
        $save1->assertStatus(200);

        $payroll1 = Payroll::where('employee_id', $emp->id)
            ->where('payroll_type', 'daily')
            ->where('month', $dateStr)
            ->first();
        $this->assertNotNull($payroll1);

        // Editing the same day later must UPDATE the existing daily payroll (no duplicate row created)
        $save2 = $this->actingAs($user)->postJson(route('hr.attendance.store'), [
            'date' => $dateStr,
            'attendance' => [
                $emp->id => [
                    'is_dirty' => '1',
                    'status' => 'present',
                    'clock_in' => '08:30',
                    'clock_out' => '19:30',
                ],
            ],
        ]);
        $save2->assertStatus(200);

        $count = Payroll::where('employee_id', $emp->id)
            ->where('payroll_type', 'daily')
            ->where('month', $dateStr)
            ->count();
        $this->assertSame(1, $count);
    }

    public function test_full_test_user_lifecycle_with_live_policy_holiday_payroll_and_absent_deduction(): void
    {
        $admin = $this->createAuthorizedHrUser();
        $dept = Department::firstOrFail();
        $desig = Designation::firstOrFail();
        $liveShift = Shift::findOrFail(1); // Morning 08:30 - 18:30, weekly_off_days = [5] (Friday)
        $livePolicy = HrPolicy::getEffectivePolicyForEmployee(0);

        $this->assertNotNull($livePolicy, 'Live default HrPolicy should exist');
        $this->assertSame(20, (int) $livePolicy->late_grace_minutes);
        $this->assertSame('salary_divided_by_30', $livePolicy->absence_deduction_type);

        // 1. Create a real Test User + Employee via the HR Employee HTTP endpoint
        $uniqueEmail = 'testuser.' . uniqid() . '@sidaz.local';
        $empCreateResp = $this->actingAs($admin)->postJson(route('hr.employees.store'), [
            'first_name' => 'Audit',
            'last_name' => 'TestUser',
            'email' => $uniqueEmail,
            'assign_portal_access' => '1',
            'password' => 'Secret123!',
            'phone' => '03009998887',
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'shift_id' => $liveShift->id,
            'joining_date' => '2026-11-01',
            'custom_salary' => 30000,
            'device_user_id' => '9999',
            'status' => 'active',
        ]);
        $empCreateResp->assertStatus(200)->assertJson(['success' => 'Employee saved successfully']);

        $testEmp = Employee::where('email', $uniqueEmail)->firstOrFail();
        $this->assertNotNull($testEmp->user_id);
        $this->assertSame([5], $testEmp->getWeeklyOffDays());

        // 2. Create a Public Holiday via HR Holiday HTTP endpoint on Monday 2026-11-09
        Holiday::whereDate('date', '2026-11-09')->delete();
        $holResp = $this->actingAs($admin)->postJson(route('hr.holidays.store'), [
            'name' => 'Iqbal Day Audit Holiday',
            'date' => '2026-11-09',
            'type' => 'public',
            'description' => 'End-to-end holiday check',
        ]);
        $holResp->assertStatus(200);

        // Verify Daily Attendance recognizes Holiday cleanly (banner + 0 absent KPI) & mark-absent skips it
        $attHolidayResp = $this->actingAs($admin)->get(route('hr.attendance.index', ['date' => '2026-11-09']));
        $attHolidayResp->assertStatus(200);
        $attHolidayResp->assertSee('Iqbal Day Audit Holiday');
        $this->assertTrue((bool) $attHolidayResp->viewData('isHoliday'));
        $this->assertSame(0, $attHolidayResp->viewData('summary')['absent']);

        $this->actingAs($admin)->postJson(route('hr.attendance.mark-absent'), ['date' => '2026-11-09'])->assertStatus(200);
        $this->assertNull(Attendance::where('employee_id', $testEmp->id)->whereDate('date', '2026-11-09')->first());

        // Verify Daily Attendance & mark-absent skip Friday Weekly Off (2026-11-06)
        $attFridayResp = $this->actingAs($admin)->get(route('hr.attendance.index', ['date' => '2026-11-06']));
        $attFridayResp->assertStatus(200)->assertSee('Weekly Off');
        $this->actingAs($admin)->postJson(route('hr.attendance.mark-absent'), ['date' => '2026-11-06'])->assertStatus(200);
        $this->assertNull(Attendance::where('employee_id', $testEmp->id)->whereDate('date', '2026-11-06')->first());

        // 3. Submit & Approve 1 Leave day on Tuesday 2026-11-10 via Leave HTTP endpoints
        $this->actingAs($admin)->postJson(route('hr.leaves.store'), [
            'employee_id' => $testEmp->id,
            'leave_type' => 'Casual',
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-10',
            'reason' => 'Family work',
        ])->assertStatus(200);
        $leave = Leave::where('employee_id', $testEmp->id)->whereDate('start_date', '2026-11-10')->firstOrFail();
        $this->actingAs($admin)->patchJson(route('hr.leaves.update-status', $leave->id), ['status' => 'approved'])->assertStatus(200);

        // 4. Mark & Pull Attendance across Scenarios 1, 2A, 2B, 2C, 3 & Explicit Absent:
        $syncService = app(BiometricSyncService::class);

        // Nov 01 (Scenario 1): Device In 08:40:15 (within live 20m grace -> NOT late) + Device Out 19:30:20 (1 hr OT = Rs. 80)
        $syncService->processAttendanceLogs([
            ['id' => '9999', 'timestamp' => '2026-11-01 08:40:15', 'state' => 1, 'uid' => '1'],
            ['id' => '9999', 'timestamp' => '2026-11-01 19:30:20', 'state' => 1, 'uid' => '2'],
        ]);

        // Nov 02 (Scenario 2A): Manual Check-In 08:30 first -> Device Out Pull 18:35:45 later
        $this->actingAs($admin)->postJson(route('hr.attendance.store'), [
            'date' => '2026-11-02',
            'attendance' => [
                $testEmp->id => ['is_dirty' => '1', 'status' => 'present', 'clock_in' => '08:30', 'clock_out' => ''],
            ],
        ])->assertStatus(200);
        $syncService->processAttendanceLogs([
            ['id' => '9999', 'timestamp' => '2026-11-02 18:35:45', 'state' => 1, 'uid' => '3'],
        ]);

        // Nov 03 (Scenario 2B): Device Out Pull 18:32:10 first -> Manual Check-In 08:30 added afterwards
        $syncService->processAttendanceLogs([
            ['id' => '9999', 'timestamp' => '2026-11-03 18:32:10', 'state' => 1, 'uid' => '4'],
        ]);
        $this->actingAs($admin)->postJson(route('hr.attendance.store'), [
            'date' => '2026-11-03',
            'attendance' => [
                $testEmp->id => ['is_dirty' => '1', 'status' => 'present', 'clock_in' => '08:30', 'clock_out' => '18:32'],
            ],
        ])->assertStatus(200);

        // Nov 04 (Scenario 2C): Device Late Check-In 08:58:22 (> 20m grace = Late) + Manual Check-Out 18:30
        $syncService->processAttendanceLogs([
            ['id' => '9999', 'timestamp' => '2026-11-04 08:58:22', 'state' => 1, 'uid' => '5'],
        ]);
        $this->actingAs($admin)->postJson(route('hr.attendance.store'), [
            'date' => '2026-11-04',
            'attendance' => [
                $testEmp->id => ['is_dirty' => '1', 'status' => 'late', 'clock_in' => '08:58', 'clock_out' => '18:30'],
            ],
        ])->assertStatus(200);

        // Nov 05 (Scenario 3): Manual In 08:30 & Manual Out 18:30
        $this->actingAs($admin)->postJson(route('hr.attendance.store'), [
            'date' => '2026-11-05',
            'attendance' => [
                $testEmp->id => ['is_dirty' => '1', 'status' => 'present', 'clock_in' => '08:30', 'clock_out' => '18:30'],
            ],
        ])->assertStatus(200);

        // Nov 11: Explicitly marked Absent via Daily Attendance
        $this->actingAs($admin)->postJson(route('hr.attendance.store'), [
            'date' => '2026-11-11',
            'attendance' => [
                $testEmp->id => ['is_dirty' => '1', 'status' => 'absent', 'clock_in' => '', 'clock_out' => ''],
            ],
        ])->assertStatus(200);

        // Nov 12: Manually marked Leave via Daily Attendance (also Paid — no salary deduction)
        $this->actingAs($admin)->postJson(route('hr.attendance.store'), [
            'date' => '2026-11-12',
            'attendance' => [
                $testEmp->id => ['is_dirty' => '1', 'status' => 'leave', 'clock_in' => '', 'clock_out' => ''],
            ],
        ])->assertStatus(200);

        // Verify per-day attendance records saved cleanly
        $attNov02 = Attendance::where('employee_id', $testEmp->id)->whereDate('date', '2026-11-02')->firstOrFail();
        $this->assertSame('Manual (HR)', $attNov02->check_in_location);
        $this->assertSame('Biometric Device', $attNov02->check_out_location);

        $attNov03 = Attendance::where('employee_id', $testEmp->id)->whereDate('date', '2026-11-03')->firstOrFail();
        $this->assertSame('Manual (HR)', $attNov03->check_in_location);
        $this->assertSame('Biometric Device', $attNov03->check_out_location);
        $this->assertStringContainsString('18:32:10', $attNov03->check_out_time);
        $this->assertNull($attNov03->notes);

        $attNov04 = Attendance::where('employee_id', $testEmp->id)->whereDate('date', '2026-11-04')->firstOrFail();
        $this->assertSame('late', $attNov04->status);
        $this->assertTrue((bool) $attNov04->is_late);
        $this->assertSame('Biometric Device', $attNov04->check_in_location);
        $this->assertSame('Manual (HR)', $attNov04->check_out_location);

        // 5. Verify Ledger & Monthly Detail reflect Holiday + Leave + Absent accurately
        $ledgerResp = $this->actingAs($admin)->get(route('hr.attendance.ledger', [
            'employee_id' => $testEmp->id,
            'month' => '2026-11',
        ]));
        $ledgerResp->assertStatus(200);
        $ledgerResp->assertSee('Audit TestUser');
        $ledgerResp->assertSee('Iqbal Day Audit Holiday');
        $ledgerResp->assertSee('Weekly Off');
        $ledgerResp->assertSee('Absent (Unmarked)');

        $monthlyDetailResp = $this->actingAs($admin)->getJson(route('hr.employees.monthly-detail', [
            'employee' => $testEmp->id,
            'month' => '2026-11',
        ]));
        $monthlyDetailResp->assertStatus(200);
        $md = $monthlyDetailResp->json('summary');
        $this->assertSame(25, $md['working_days']);
        $this->assertSame(4, $md['present']);
        $this->assertSame(1, $md['late']);
        $this->assertSame(18, $md['absent']); // 1 recorded (Nov 11) + 17 unmarked working days
        $this->assertSame(1, $md['absent_recorded']);
        $this->assertSame(17, $md['absent_unrecorded']);
        $this->assertSame(2, $md['leave']); // Nov 10 (approved request) + Nov 12 (manual Leave status)
        $this->assertSame(1, $md['holiday']);
        $this->assertSame(4, $md['off_day']);

        // 6. Generate Monthly Payroll via real POST /hr/payroll/generate endpoint (using custom_salary=30000 & live policy)
        $genResp = $this->actingAs($admin)->postJson(route('hr.payroll.generate'), [
            'employee_id' => $testEmp->id,
            'payroll_type' => 'monthly',
            'month' => '2026-11',
        ]);
        $genResp->assertStatus(200)->assertJson(['success' => 'Payroll generated successfully.']);

        $payroll = Payroll::where('employee_id', $testEmp->id)
            ->where('payroll_type', 'monthly')
            ->where('month', '2026-11')
            ->firstOrFail();

        // Live policy: salary/30 = 1000/day; ONLY 18 absent days deducted (2 leaves are Paid = Rs. 0 cut); 1 hr OT * 80 = +80; Net = 12080
        $this->assertEqualsWithDelta(30000.0, (float) $payroll->basic_salary, 0.01);
        $this->assertEqualsWithDelta(18000.0, (float) $payroll->attendance_deductions, 0.01);
        $this->assertEqualsWithDelta(30080.0, (float) $payroll->gross_salary, 0.01);
        $this->assertEqualsWithDelta(12080.0, (float) $payroll->net_salary, 0.01);

        // Verify Payroll Monthly List, Payroll Sheet, and Details JSON all match identically
        $this->actingAs($admin)->get(route('hr.payroll.monthly', ['month' => '2026-11']))->assertStatus(200)->assertSee('Audit TestUser');
        $this->actingAs($admin)->get(route('hr.payroll.sheet', ['month' => '2026-11']))->assertStatus(200)->assertSee('Audit TestUser');

        $detailsResp = $this->actingAs($admin)->getJson(route('hr.payroll.details', $payroll->id));
        $detailsResp->assertStatus(200);
        $ab = $detailsResp->json('attendance_breakdown');
        $this->assertSame(25, $ab['total_working_days']);
        $this->assertSame(18, $ab['days_absent']);
        $this->assertSame(2, $ab['days_leave']);
        $this->assertEqualsWithDelta(1.0, (float) $ab['overtime_hours'], 0.01);
        $this->assertEqualsWithDelta(80.0, (float) $ab['overtime_earnings'], 0.01);
        $this->assertEqualsWithDelta(18000.0, (float) $ab['total_deduction'], 0.01);
        $this->assertEqualsWithDelta(12080.0, (float) $detailsResp->json('breakdown.net_payable'), 0.01);

        // Absent records must NOT include Nov 06/13/20/27 (Fridays), Nov 09 (Iqbal Day Holiday), or Leave days (Nov 10 & Nov 12)
        $absentDateStrings = array_column($ab['absent_records'], 'date');
        $leaveDateStrings = array_column($ab['leave_records'], 'date');
        $this->assertNotContains('06/11/2026', $absentDateStrings);
        $this->assertNotContains('09/11/2026', $absentDateStrings);
        $this->assertNotContains('10/11/2026', $absentDateStrings);
        $this->assertNotContains('12/11/2026', $absentDateStrings);
        $this->assertContains('11/11/2026', $absentDateStrings);
        $this->assertContains('10/11/2026', $leaveDateStrings);
        $this->assertContains('12/11/2026', $leaveDateStrings);

        // 7. Mark Paid via real PATCH /hr/payroll/{id}/mark-paid & verify final persisted deduction and net salary
        $account = Account::whereNotIn('account_code', ['AR', 'AP', 'SALES', 'PURCHASE'])->firstOrFail();
        $payResp = $this->actingAs($admin)->patchJson(route('hr.payroll.mark-paid', $payroll->id), [
            'payment_date' => '2026-12-01',
            'account_id' => $account->id,
            'payment_method' => 'cash',
        ]);
        $payResp->assertStatus(200);

        $payroll->refresh();
        $this->assertSame('paid', $payroll->status);
        $this->assertEqualsWithDelta(18000.0, (float) $payroll->attendance_deductions, 0.01);
        $this->assertEqualsWithDelta(12080.0, (float) $payroll->net_salary, 0.01);
    }

    public function test_default_weekly_off_is_friday_and_sunday_is_working_day(): void
    {
        $admin = $this->createAuthorizedHrUser();
        $dept = Department::firstOrFail();
        $desig = Designation::firstOrFail();

        // Shift with NULL weekly_off_days must default to Friday [5]
        $blankShift = Shift::create([
            'name' => 'Blank Off Shift ' . uniqid(),
            'start_time' => '08:30:00',
            'end_time' => '18:00:00',
            'grace_minutes' => 15,
            'weekly_off_days' => null,
            'is_default' => false,
        ]);
        $this->assertSame([5], $blankShift->getWeeklyOffDaysArray());

        // Employee with NO shift_id and NO custom weekly_off_days must default to Friday [5]
        $empNoShift = Employee::create([
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'shift_id' => null,
            'weekly_off_days' => null,
            'first_name' => 'DefaultOff',
            'last_name' => 'Tester',
            'email' => 'defaultoff.' . uniqid() . '@example.test',
            'joining_date' => '2026-11-01',
            'custom_salary' => 30000,
            'status' => 'active',
        ]);
        $this->assertSame([5], $empNoShift->getWeeklyOffDays());

        // Employee linked to a shift whose weekly_off_days is NULL also falls back to Friday [5]
        $empBlankShift = $this->createEmployee($blankShift, [
            'weekly_off_days' => null,
            'joining_date' => '2026-11-01',
        ]);
        $this->assertSame([5], $empBlankShift->getWeeklyOffDays());

        // Check every live active employee now defaults to Friday [5] (not Sunday [0])
        foreach (Employee::with('shift')->where('status', 'active')->get() as $liveEmp) {
            $offDays = $liveEmp->getWeeklyOffDays();
            $this->assertContains(5, $offDays, "Employee #{$liveEmp->id} should have Friday (5) as off day");
            $this->assertNotContains(0, $offDays, "Employee #{$liveEmp->id} should have Sunday (0) as working day");
        }

        // Friday 2026-11-06 is Weekly Off -> skipped by mark-absent & marked off-day in Daily Attendance
        $this->actingAs($admin)->get(route('hr.attendance.index', ['date' => '2026-11-06']))
            ->assertStatus(200)
            ->assertSee('Weekly Off');
        $this->actingAs($admin)->postJson(route('hr.attendance.mark-absent'), ['date' => '2026-11-06'])
            ->assertStatus(200);
        $this->assertNull(Attendance::where('employee_id', $empNoShift->id)->whereDate('date', '2026-11-06')->first());

        // Sunday 2026-11-08 is a Working Day -> mark-absent creates Absent record if unmarked
        $this->actingAs($admin)->postJson(route('hr.attendance.mark-absent'), ['date' => '2026-11-08'])
            ->assertStatus(200);
        $sunAtt = Attendance::where('employee_id', $empNoShift->id)->whereDate('date', '2026-11-08')->first();
        $this->assertNotNull($sunAtt);
        $this->assertSame('absent', $sunAtt->status);

        // Nov 2026 has 30 days and 4 Fridays (06, 13, 20, 27) => 26 working days (Sundays included as working)
        $calcService = app(PayrollCalculationService::class);
        $payrollData = $calcService->calculateMonthlyPayroll($empNoShift, '2026-11');
        $this->assertSame(26, $payrollData['attendance_breakdown']['total_working_days']);
        $this->assertSame(26, $payrollData['attendance_breakdown']['days_absent']);
    }
}

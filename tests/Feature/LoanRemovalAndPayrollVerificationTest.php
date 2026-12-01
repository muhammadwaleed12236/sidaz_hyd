<?php

namespace Tests\Feature;

use App\Http\Controllers\Hr\PayrollController;
use App\Models\Account;
use App\Models\AccountHistory;
use App\Models\Hr\Attendance;
use App\Models\Hr\Department;
use App\Models\Hr\Designation;
use App\Models\Hr\Employee;
use App\Models\Hr\EmployeeSalaryStructure;
use App\Models\Hr\HrPolicy;
use App\Models\Hr\Loan;
use App\Models\Hr\LoanPayment;
use App\Models\Hr\LoanScheduledDeduction;
use App\Models\Hr\Payroll;
use App\Models\Hr\PayrollDetail;
use App\Models\Hr\SalaryStructure;
use App\Models\Hr\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class LoanRemovalAndPayrollVerificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createPayrollAdmin(): User
    {
        $perms = [
            'hr.payroll.view',
            'hr.payroll.create',
            'hr.payroll.edit',
            'hr.payroll.delete',
            'hr.loans.view',
            'hr.loans.create',
            'hr.loans.edit',
        ];

        foreach ($perms as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create();
        $user->givePermissionTo($perms);

        return $user;
    }

    public function test_all_test_loans_are_removed_and_live_payrolls_have_zero_loan_deduction(): void
    {
        $this->assertSame(0, Loan::count(), 'hr_loans should be empty');
        $this->assertSame(0, LoanPayment::count(), 'hr_loan_payments should be empty');
        $this->assertSame(0, LoanScheduledDeduction::count(), 'hr_loan_scheduled_deductions should be empty');
        $this->assertSame(0, Payroll::where('loan_deduction', '>', 0)->count(), 'No payroll should retain loan_deduction > 0');
        $this->assertSame(0, PayrollDetail::where('name', 'like', '%Loan%')->count(), 'No loan payroll details should exist');
    }

    public function test_live_payroll_pages_and_all_november_and_october_details_calculate_cleanly(): void
    {
        $admin = $this->createPayrollAdmin();

        $this->actingAs($admin)->get(route('hr.payroll.index', ['month' => '2026-11']))->assertStatus(200);
        $this->actingAs($admin)->get(route('hr.payroll.monthly', ['month' => '2026-11']))->assertStatus(200);
        $this->actingAs($admin)->get(route('hr.payroll.sheet', ['month' => '2026-11']))->assertStatus(200);
        $this->actingAs($admin)->get(route('hr.payroll.sheet', ['month' => '2026-10']))->assertStatus(200);

        $payrolls = Payroll::whereIn('month', ['2026-10', '2026-11'])->get();
        $this->assertGreaterThan(0, $payrolls->count());

        foreach ($payrolls as $payroll) {
            $resp = $this->actingAs($admin)->getJson(route('hr.payroll.details', $payroll->id));
            $resp->assertStatus(200);

            $data = $resp->json();
            $this->assertFalse($data['loan_summary']['has_active_loan'], "Payroll #{$payroll->id} should have no active loan");
            $this->assertSame(0.0, (float) $data['loan_summary']['suggested_installment']);
            $this->assertSame(0.0, (float) $data['breakdown']['deductions']['loan_deduction']);

            $earningsTotal = (float) $data['breakdown']['earnings']['total'];
            $deductionsTotal = (float) $data['breakdown']['deductions']['total'];
            $netPayable = (float) $data['breakdown']['net_payable'];

            if ($payroll->status === 'paid') {
                $this->assertEqualsWithDelta(
                    (float) $payroll->net_salary,
                    $netPayable,
                    0.05,
                    "Paid Payroll #{$payroll->id} ({$payroll->month}) net_payable should match persisted net_salary"
                );
            } else {
                $this->assertEqualsWithDelta(
                    max(0, $earningsTotal - $deductionsTotal),
                    $netPayable,
                    0.05,
                    "Unpaid Payroll #{$payroll->id} ({$payroll->month}) net_payable mismatch"
                );
            }
        }
    }

    public function test_payroll_update_preserves_overtime_and_clamps_net_and_pay_unpay_restores_account(): void
    {
        $admin = $this->createPayrollAdmin();
        $dept = Department::firstOrCreate(['name' => 'Verify Dept']);
        $desig = Designation::firstOrCreate(['name' => 'Verify Role']);
        $shift = Shift::create([
            'name' => 'Verify Shift ' . uniqid(),
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'grace_minutes' => 15,
            'weekly_off_days' => [5],
            'is_default' => false,
        ]);

        $employee = Employee::create([
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'shift_id' => $shift->id,
            'first_name' => 'Verify',
            'last_name' => 'PayrollEmp',
            'email' => 'verify_payroll_' . uniqid() . '@example.test',
            'joining_date' => '2026-11-01',
            'custom_salary' => 30000,
            'status' => 'active',
            'weekly_off_days' => [5],
        ]);

        HrPolicy::create([
            'name' => 'Verify Policy ' . uniqid(),
            'applies_to' => 'specific',
            'employee_ids' => [$employee->id],
            'is_default' => false,
            'is_active' => true,
            'overtime_enabled' => true,
            'overtime_min_minutes' => 60,
            'overtime_rate_type' => 'fixed',
            'overtime_fixed_rate' => 200,
            'overtime_multiplier' => 1.5,
            'late_grace_minutes' => 15,
            'late_penalty_type' => '3_lates_1_day',
            'absence_deduction_type' => 'salary_divided_by_30',
            'early_checkout_penalty_type' => '3_earlies_1_day',
        ]);

        // Create attendance for every working day in 2026-11 + 2 hours OT on Nov 01
        $cursor = \Carbon\Carbon::parse('2026-11-01');
        $end = \Carbon\Carbon::parse('2026-11-30');
        while ($cursor->lte($end)) {
            if ($cursor->dayOfWeek !== 5) {
                $isOtDay = $cursor->format('Y-m-d') === '2026-11-01';
                Attendance::create([
                    'employee_id' => $employee->id,
                    'date' => $cursor->format('Y-m-d'),
                    'status' => 'present',
                    'clock_in' => '09:00:00',
                    'clock_out' => $isOtDay ? '20:00:00' : '18:00:00',
                    'check_in_time' => '09:00:00',
                    'check_out_time' => $isOtDay ? '20:00:00' : '18:00:00',
                    'total_hours' => $isOtDay ? 11.0 : 9.0,
                    'is_late' => false,
                    'late_minutes' => 0,
                    'is_early_leave' => false,
                    'early_leave_minutes' => 0,
                ]);
            }
            $cursor->addDay();
        }

        // 1. Generate payroll
        $this->actingAs($admin)->postJson(route('hr.payroll.generate'), [
            'employee_id' => $employee->id,
            'payroll_type' => 'monthly',
            'month' => '2026-11',
        ])->assertStatus(200);

        $payroll = Payroll::where('employee_id', $employee->id)->where('month', '2026-11')->firstOrFail();
        $this->assertEqualsWithDelta(30400.0, (float) $payroll->gross_salary, 0.01); // 30000 + 2*200 OT
        $this->assertEqualsWithDelta(30400.0, (float) $payroll->net_salary, 0.01);

        // 2. Update manual adjustments: OT (400) MUST still be included in gross_salary
        $this->actingAs($admin)->putJson(route('hr.payroll.update', $payroll->id), [
            'manual_allowances' => 1000,
            'manual_deductions' => 500,
            'notes' => 'Bonus & Advance adjustment',
        ])->assertStatus(200);

        $payroll->refresh();
        $this->assertEqualsWithDelta(31400.0, (float) $payroll->gross_salary, 0.01); // 30000 + 1000 + 400 OT
        $this->assertEqualsWithDelta(30900.0, (float) $payroll->net_salary, 0.01);

        // Excessive deduction must clamp net_salary to 0, never negative
        $this->actingAs($admin)->putJson(route('hr.payroll.update', $payroll->id), [
            'manual_allowances' => 0,
            'manual_deductions' => 999999,
        ])->assertStatus(200);
        $this->assertSame(0.0, (float) $payroll->fresh()->net_salary);

        // Restore valid adjustments
        $this->actingAs($admin)->putJson(route('hr.payroll.update', $payroll->id), [
            'manual_allowances' => 1000,
            'manual_deductions' => 500,
        ])->assertStatus(200);

        // 3. Review -> Pay -> Unpay lifecycle & Account Balance verification
        $this->actingAs($admin)->patchJson(route('hr.payroll.mark-reviewed', $payroll->id))->assertStatus(200);
        $this->assertSame('reviewed', $payroll->fresh()->status);

        $account = Account::whereNotIn('account_code', ['AR', 'AP', 'SALES', 'PURCHASE'])->firstOrFail();
        $initialBalance = (float) $account->current_balance;

        $this->actingAs($admin)->patchJson(route('hr.payroll.mark-paid', $payroll->id), [
            'payment_date' => '2026-12-01',
            'account_id' => $account->id,
            'payment_method' => 'cash',
            'overtime' => 400,
            'attendance_deductions' => 0,
            'manual_deductions' => 500,
            'loan_deduction' => 0,
            'manual_allowances' => 1000,
            'net_salary' => 30900,
        ])->assertStatus(200);

        $payroll->refresh();
        $this->assertSame('paid', $payroll->status);
        $this->assertEqualsWithDelta(0.0, (float) $payroll->loan_deduction, 0.01);
        $this->assertEqualsWithDelta($initialBalance - 30900.0, (float) $account->fresh()->current_balance, 0.01);

        // Unpay must restore account balance and remove AccountHistory
        $this->actingAs($admin)->patchJson(route('hr.payroll.unpay', $payroll->id))->assertStatus(200);
        $this->assertSame('generated', $payroll->fresh()->status);
        $this->assertEqualsWithDelta($initialBalance, (float) $account->fresh()->current_balance, 0.01);
        $this->assertSame(
            0,
            AccountHistory::where('account_id', $account->id)
                ->where('note', 'like', "%(Payroll #{$payroll->id})%")
                ->count()
        );
    }

    public function test_auto_generate_daily_uses_assigned_structure_and_avoids_duplicates(): void
    {
        $dept = Department::firstOrCreate(['name' => 'Daily Dept']);
        $desig = Designation::firstOrCreate(['name' => 'Daily Role']);

        $employee = Employee::create([
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'first_name' => 'Daily',
            'last_name' => 'Worker',
            'email' => 'daily_worker_' . uniqid() . '@example.test',
            'joining_date' => '2026-11-01',
            'status' => 'active',
        ]);

        $structure = SalaryStructure::create([
            'name' => 'Daily Assigned ' . uniqid(),
            'salary_type' => 'both',
            'base_salary' => 0,
            'use_daily_wages' => true,
            'daily_wages' => 1200,
            'allowances' => [],
            'deductions' => [],
            'attendance_deduction_policy' => [],
        ]);

        EmployeeSalaryStructure::create([
            'employee_id' => $employee->id,
            'salary_structure_id' => $structure->id,
            'start_date' => '2026-11-01',
            'is_active' => true,
            'is_custom' => false,
        ]);

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'date' => '2026-11-15',
            'status' => 'present',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'check_in_time' => '09:00:00',
            'check_out_time' => '18:00:00',
            'total_hours' => 9.0,
        ]);

        $controller = app(PayrollController::class);
        $controller->autoGenerateDaily($employee, $attendance);
        $controller->autoGenerateDaily($employee, $attendance); // Second call must not duplicate

        $dailyPayrolls = Payroll::where('employee_id', $employee->id)
            ->where('payroll_type', 'daily')
            ->where('month', '2026-11-15')
            ->get();

        $this->assertCount(1, $dailyPayrolls);
        $this->assertEqualsWithDelta(1200.0, (float) $dailyPayrolls->first()->net_salary, 0.01);
    }

    public function test_loan_cleanup_migration_removes_loans_and_resets_unpaid_and_paid_payrolls(): void
    {
        $emp = Employee::where('status', 'active')->firstOrFail();

        $loan = Loan::create([
            'employee_id' => $emp->id,
            'amount' => 5000,
            'installment_amount' => 1000,
            'paid_amount' => 1000,
            'status' => 'approved',
            'reason' => 'Test Live Cleanup',
        ]);

        LoanPayment::create([
            'loan_id' => $loan->id,
            'amount' => 1000,
            'payment_date' => '2026-11-11',
            'type' => 'salary_deduction',
            'notes' => 'Test payment',
        ]);

        LoanScheduledDeduction::create([
            'loan_id' => $loan->id,
            'amount' => 1000,
            'deduction_month' => '2026-12',
            'status' => 'pending',
        ]);

        $unpaidPayroll = Payroll::create([
            'employee_id' => $emp->id,
            'payroll_type' => 'monthly',
            'month' => '2099-01',
            'basic_salary' => 30000,
            'gross_salary' => 30000,
            'allowances' => 0,
            'deductions' => 0,
            'attendance_deductions' => 1000,
            'manual_deductions' => 0,
            'loan_deduction' => 2000,
            'manual_allowances' => 0,
            'carried_forward_deduction' => 0,
            'carried_forward_to_next' => 0,
            'bonuses' => 0,
            'net_salary' => 27000,
            'status' => 'generated',
        ]);

        $paidPayroll = Payroll::create([
            'employee_id' => $emp->id,
            'payroll_type' => 'monthly',
            'month' => '2099-02',
            'basic_salary' => 30000,
            'gross_salary' => 30000,
            'allowances' => 0,
            'deductions' => 0,
            'attendance_deductions' => 0,
            'manual_deductions' => 0,
            'loan_deduction' => 1500,
            'manual_allowances' => 0,
            'carried_forward_deduction' => 0,
            'carried_forward_to_next' => 0,
            'bonuses' => 0,
            'net_salary' => 30000,
            'status' => 'paid',
        ]);

        PayrollDetail::create([
            'payroll_id' => $unpaidPayroll->id,
            'type' => 'deduction',
            'name' => 'Loan Installment',
            'amount' => 2000,
        ]);

        $migration = require database_path('migrations/2026_12_01_190000_remove_test_hr_loans_and_reset_loan_deductions.php');
        $migration->up();

        $this->assertSame(0, Loan::count());
        $this->assertSame(0, LoanPayment::count());
        $this->assertSame(0, LoanScheduledDeduction::count());
        $this->assertSame(0, PayrollDetail::where('payroll_id', $unpaidPayroll->id)->where('name', 'like', '%Loan%')->count());

        $unpaidPayroll->refresh();
        $this->assertEqualsWithDelta(0.0, (float) $unpaidPayroll->loan_deduction, 0.01);
        $this->assertEqualsWithDelta(29000.0, (float) $unpaidPayroll->net_salary, 0.01);

        $paidPayroll->refresh();
        $this->assertEqualsWithDelta(0.0, (float) $paidPayroll->loan_deduction, 0.01);
        $this->assertEqualsWithDelta(30000.0, (float) $paidPayroll->net_salary, 0.01);
    }

    public function test_generate_monthly_artisan_command_supports_custom_salary_employees(): void
    {
        $dept = Department::firstOrCreate(['name' => 'Cmd Dept']);
        $desig = Designation::firstOrCreate(['name' => 'Cmd Role']);

        $employee = Employee::create([
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'first_name' => 'CmdCustom',
            'last_name' => 'Salary',
            'email' => 'cmd_custom_' . uniqid() . '@example.test',
            'joining_date' => '2098-03-01',
            'custom_salary' => 42000,
            'status' => 'active',
        ]);

        $this->artisan('payroll:generate-monthly', ['month' => '2098-03'])
            ->assertExitCode(0);

        $payroll = Payroll::where('employee_id', $employee->id)
            ->where('payroll_type', 'monthly')
            ->where('month', '2098-03')
            ->first();

        $this->assertNotNull($payroll);
        $this->assertEqualsWithDelta(42000.0, (float) $payroll->basic_salary, 0.01);
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::transaction(function () {
            if (Schema::hasTable('hr_loan_scheduled_deductions')) {
                DB::table('hr_loan_scheduled_deductions')->delete();
            }

            if (Schema::hasTable('hr_loan_payments')) {
                DB::table('hr_loan_payments')->delete();
            }

            if (Schema::hasTable('hr_loans')) {
                DB::table('hr_loans')->delete();
            }

            if (Schema::hasTable('hr_payroll_details')) {
                DB::table('hr_payroll_details')
                    ->where('name', 'like', '%Loan%')
                    ->delete();
            }

            if (Schema::hasTable('hr_payrolls') && Schema::hasColumn('hr_payrolls', 'loan_deduction')) {
                $affectedPayrolls = DB::table('hr_payrolls')
                    ->where('loan_deduction', '>', 0)
                    ->get();

                foreach ($affectedPayrolls as $payroll) {
                    $updateData = [
                        'loan_deduction' => 0,
                        'updated_at' => now(),
                    ];

                    // Only adjust net_salary on unpaid payrolls so paid account history stays intact
                    if ($payroll->status !== 'paid') {
                        $nonLoanDeductions = (float) $payroll->deductions
                            + (float) $payroll->attendance_deductions
                            + (float) $payroll->manual_deductions
                            + (float) $payroll->carried_forward_deduction;

                        $updateData['net_salary'] = max(0, round((float) $payroll->gross_salary - $nonLoanDeductions, 2));
                    }

                    DB::table('hr_payrolls')
                        ->where('id', $payroll->id)
                        ->update($updateData);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data cleanup migration; removed test loan records cannot be restored automatically.
    }
};

<?php

use App\Models\Customer;
use App\Services\BalanceService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Safely sync missing/out-of-sync Opening Balance journal entries
     * from customers.opening_balance without touching any sales,
     * payments, or other ledger transactions.
     */
    public function up(): void
    {
        if (! Schema::hasTable('customers') || ! Schema::hasTable('journal_entries')) {
            return;
        }

        $balanceService = app(BalanceService::class);

        Customer::query()->chunkById(100, function ($customers) use ($balanceService) {
            foreach ($customers as $customer) {
                $balanceService->syncCustomerOpeningBalance($customer);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-destructive sync; no rollback needed.
    }
};

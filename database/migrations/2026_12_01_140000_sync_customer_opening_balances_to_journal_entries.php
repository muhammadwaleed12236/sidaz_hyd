<?php

use App\Services\BalanceService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (
            ! Schema::hasTable('customers')
            || ! Schema::hasTable('journal_entries')
            || ! Schema::hasTable('accounts')
        ) {
            return;
        }

        app(BalanceService::class)->syncAllCustomerOpeningBalances();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data synchronization migration; no destructive rollback.
    }
};

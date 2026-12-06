<?php

use App\Models\Vendor;
use App\Services\BalanceService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Safely sync missing/out-of-sync Opening Balance journal entries
     * from vendors.opening_balance without touching any purchases,
     * payments, or other ledger transactions.
     */
    public function up(): void
    {
        if (! Schema::hasTable('vendors') || ! Schema::hasTable('journal_entries')) {
            return;
        }

        $balanceService = app(BalanceService::class);

        Vendor::query()->chunkById(100, function ($vendors) use ($balanceService) {
            foreach ($vendors as $vendor) {
                $balanceService->syncVendorOpeningBalance($vendor);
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

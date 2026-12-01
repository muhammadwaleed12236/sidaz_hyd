<?php

namespace App\Console\Commands;

use App\Services\BalanceService;
use Illuminate\Console\Command;

class SyncCustomerOpeningBalances extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'customers:sync-opening-balances {--dry-run : Preview out-of-sync customers without modifying journal entries}';

    /**
     * The console command description.
     */
    protected $description = 'Synchronize every customer opening_balance into journal_entries without affecting transaction history';

    /**
     * Execute the console command.
     */
    public function handle(BalanceService $balanceService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $result = $balanceService->syncAllCustomerOpeningBalances($dryRun);

        $actionLabel = $dryRun ? 'Would sync' : 'Synced';
        foreach ($result['synced_customers'] as $customer) {
            $this->line(sprintf(
                '%s [%s] %s (Opening Balance: %.2f)',
                $actionLabel,
                $customer['customer_id'] ?? ('ID#'.$customer['id']),
                $customer['customer_name'] ?? 'Unknown',
                $customer['opening_balance']
            ));
        }

        $this->info(sprintf(
            '%s complete. Checked: %d, %s: %d, Already in sync: %d.',
            $dryRun ? 'Dry-run' : 'Sync',
            $result['checked'],
            $dryRun ? 'Needs sync' : 'Synced',
            $result['synced'],
            $result['already_synced']
        ));

        return self::SUCCESS;
    }
}

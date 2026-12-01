<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\JournalEntry;
use App\Services\BalanceService;
use App\Services\JournalEntryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerOpeningBalanceSyncTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sync_creates_missing_opening_balance_entries_for_debit_and_credit_customers(): void
    {
        $drCustomer = Customer::create([
            'customer_id' => 'CUST-TEST-DR',
            'customer_name' => 'Test Dr Pharma',
            'opening_balance' => 842816.00,
            'status' => 'active',
        ]);

        $crCustomer = Customer::create([
            'customer_id' => 'CUST-TEST-CR',
            'customer_name' => 'Test Cr Pharma',
            'opening_balance' => -15000.00,
            'status' => 'active',
        ]);

        $balanceService = app(BalanceService::class);
        $this->assertSame(0.0, $balanceService->getCustomerBalance($drCustomer->id));
        $this->assertSame(0.0, $balanceService->getCustomerBalance($crCustomer->id));

        $result = $balanceService->syncAllCustomerOpeningBalances();

        $this->assertGreaterThanOrEqual(2, $result['synced']);
        $this->assertSame(842816.0, $balanceService->getCustomerBalance($drCustomer->id));
        $this->assertSame(-15000.0, $balanceService->getCustomerBalance($crCustomer->id));

        // Re-running is idempotent and performs zero extra syncs
        $secondRun = $balanceService->syncAllCustomerOpeningBalances();
        $this->assertSame(0, $secondRun['synced']);
    }

    public function test_sync_preserves_other_transactions_and_replaces_stale_opening_balance_entry(): void
    {
        $customer = Customer::create([
            'customer_id' => 'CUST-TEST-TX',
            'customer_name' => 'Test Ledger Pharma',
            'opening_balance' => 50000.00,
            'status' => 'active',
        ]);

        $balanceService = app(BalanceService::class);
        $journalService = app(JournalEntryService::class);
        $arId = $balanceService->getAccountsReceivableId();

        // Stale Opening Balance entry with wrong amount & date
        $journalService->recordEntry(
            $customer,
            $arId,
            10000.00,
            0.0,
            'Opening Balance',
            '2026-10-20',
            $customer
        );

        // Regular sale transaction entry that must NOT be touched
        $journalService->recordEntry(
            $customer,
            $arId,
            25000.00,
            0.0,
            'Sale Invoice #INV-TEST-1',
            '2026-11-01',
            $customer
        );

        $balanceService->syncAllCustomerOpeningBalances();

        $entries = JournalEntry::where('party_type', Customer::class)
            ->where('party_id', $customer->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $entries);
        $this->assertSame(75000.0, $balanceService->getCustomerBalance($customer->id));
        $this->assertTrue($entries->contains('description', 'Sale Invoice #INV-TEST-1'));
    }

    public function test_artisan_command_dry_run_does_not_write_and_apply_syncs_missing_entry(): void
    {
        $customer = Customer::create([
            'customer_id' => 'CUST-TEST-CMD',
            'customer_name' => 'Test Cmd Pharma',
            'opening_balance' => 12345.67,
            'status' => 'active',
        ]);

        $this->artisan('customers:sync-opening-balances', ['--dry-run' => true])
            ->assertExitCode(0);

        $this->assertSame(0.0, app(BalanceService::class)->getCustomerBalance($customer->id));

        $this->artisan('customers:sync-opening-balances')
            ->assertExitCode(0);

        $this->assertSame(12345.67, app(BalanceService::class)->getCustomerBalance($customer->id));
    }

    public function test_migration_runs_cleanly_and_syncs_customer_opening_balances(): void
    {
        $customer = Customer::create([
            'customer_id' => 'CUST-TEST-MIG',
            'customer_name' => 'Test Mig Pharma',
            'opening_balance' => 99999.00,
            'status' => 'active',
        ]);

        $migration = require database_path('migrations/2026_12_01_140000_sync_customer_opening_balances_to_journal_entries.php');
        $migration->up();

        $this->assertSame(99999.0, app(BalanceService::class)->getCustomerBalance($customer->id));
    }
}

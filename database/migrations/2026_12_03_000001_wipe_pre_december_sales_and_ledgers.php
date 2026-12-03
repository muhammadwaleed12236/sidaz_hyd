<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Wipe all sales, DCs, sale returns, ledgers, and related records before 2026-12-01.
     */
    public function up(): void
    {
        $cutoffDateTime = '2026-12-01 00:00:00';
        $cutoffDate = '2026-12-01';

        DB::transaction(function () use ($cutoffDateTime, $cutoffDate) {
            $saleIds = [];
            $invoiceNos = [];

            // 1. Sales & Sale Items (also covers Delivery Challans since DCs are generated from sales)
            if (Schema::hasTable('sales')) {
                $oldSales = DB::table('sales')
                    ->where('created_at', '<', $cutoffDateTime)
                    ->get(['id', 'invoice_no']);

                $saleIds = $oldSales->pluck('id')->all();
                $invoiceNos = $oldSales->pluck('invoice_no')->filter()->all();
            }

            // 2. Production Batches linked to old sales
            if (Schema::hasTable('production_batches') && !empty($saleIds)) {
                $batchIds = DB::table('production_batches')
                    ->whereIn('sale_id', $saleIds)
                    ->pluck('id')
                    ->all();

                if (!empty($batchIds) && Schema::hasTable('production_batch_items')) {
                    DB::table('production_batch_items')->whereIn('production_batch_id', $batchIds)->delete();
                }

                if (!empty($batchIds)) {
                    DB::table('production_batches')->whereIn('id', $batchIds)->delete();
                }
            }

            // 3. Sale Returns & Sale Return Items
            $returnIds = [];
            if (Schema::hasTable('sale_returns')) {
                $returnQuery = DB::table('sale_returns')->where('created_at', '<', $cutoffDateTime);
                if (!empty($saleIds)) {
                    $returnQuery->orWhereIn('sale_id', $saleIds);
                }
                $returnIds = $returnQuery->pluck('id')->all();

                if (!empty($returnIds) && Schema::hasTable('sale_return_items')) {
                    DB::table('sale_return_items')->whereIn('sale_return_id', $returnIds)->delete();
                }
                if (!empty($returnIds)) {
                    DB::table('sale_returns')->whereIn('id', $returnIds)->delete();
                }
            }

            // 4. Stock Movements for old sales / returns
            if (Schema::hasTable('stock_movements')) {
                if (!empty($saleIds)) {
                    DB::table('stock_movements')
                        ->where('ref_type', 'sale')
                        ->whereIn('ref_id', $saleIds)
                        ->delete();
                }
                if (!empty($returnIds)) {
                    DB::table('stock_movements')
                        ->whereIn('ref_type', ['sale_return', 'return'])
                        ->whereIn('ref_id', $returnIds)
                        ->delete();
                }
                DB::table('stock_movements')
                    ->whereIn('ref_type', ['sale', 'sale_return', 'return'])
                    ->where('created_at', '<', $cutoffDateTime)
                    ->delete();
            }

            // 5. Delete Sale Items & Sales
            if (Schema::hasTable('sale_items')) {
                if (!empty($saleIds)) {
                    DB::table('sale_items')->whereIn('sale_id', $saleIds)->delete();
                }
                DB::table('sale_items')->where('created_at', '<', $cutoffDateTime)->delete();
            }
            if (!empty($saleIds)) {
                DB::table('sales')->whereIn('id', $saleIds)->delete();
            }

            // 6. Reverse & Delete VoucherMasters + JournalEntries (keeps Account::current_balance accurate)
            $journalService = app(\App\Services\JournalEntryService::class);

            if (Schema::hasTable('voucher_masters')) {
                $voucherQuery = \App\Models\VoucherMaster::where('created_at', '<', $cutoffDateTime);
                if (Schema::hasColumn('voucher_masters', 'date')) {
                    $voucherQuery->orWhere('date', '<', $cutoffDate);
                }
                foreach ($invoiceNos as $inv) {
                    $voucherQuery->orWhere('remarks', 'like', "%#{$inv}%");
                }
                $vouchers = $voucherQuery->get();

                foreach ($vouchers as $voucher) {
                    $journalService->reverseEntriesForSource($voucher);
                    if (Schema::hasTable('voucher_details')) {
                        DB::table('voucher_details')->where('voucher_master_id', $voucher->id)->delete();
                    }
                    $voucher->delete();
                }
            }

            if (Schema::hasTable('journal_entries')) {
                $jeQuery = \App\Models\JournalEntry::where('entry_date', '<', $cutoffDate)
                    ->orWhere('created_at', '<', $cutoffDateTime);

                if (!empty($saleIds)) {
                    $jeQuery->orWhere(function ($q) use ($saleIds) {
                        $q->where('source_type', \App\Models\Sale::class)
                          ->whereIn('source_id', $saleIds);
                    });
                }
                if (!empty($returnIds)) {
                    $jeQuery->orWhere(function ($q) use ($returnIds) {
                        $q->where('source_type', \App\Models\SaleReturn::class)
                          ->whereIn('source_id', $returnIds);
                    });
                }

                $entries = $jeQuery->get();
                foreach ($entries as $entry) {
                    $journalService->reverseEntry($entry);
                }
            }

            // 7. Legacy Customer Ledgers & adjust Customer::previous_balance
            if (Schema::hasTable('customer_ledgers')) {
                $ledgerQuery = DB::table('customer_ledgers')->where('created_at', '<', $cutoffDateTime);
                foreach ($invoiceNos as $inv) {
                    $ledgerQuery->orWhere('description', 'like', "%#{$inv}%");
                }
                $oldLedgers = $ledgerQuery->get();

                $impactByCustomer = [];
                $ledgerIds = [];
                foreach ($oldLedgers as $entry) {
                    $ledgerIds[] = $entry->id;
                    if (!empty($entry->customer_id)) {
                        $delta = (float) ($entry->closing_balance ?? 0) - (float) ($entry->previous_balance ?? 0);
                        $impactByCustomer[$entry->customer_id] = ($impactByCustomer[$entry->customer_id] ?? 0) + $delta;
                    }
                }

                if (!empty($ledgerIds)) {
                    DB::table('customer_ledgers')->whereIn('id', $ledgerIds)->delete();
                }

                if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'previous_balance')) {
                    foreach ($impactByCustomer as $customerId => $impact) {
                        if (abs($impact) > 0.0001) {
                            DB::table('customers')
                                ->where('id', $customerId)
                                ->decrement('previous_balance', $impact);
                        }
                    }
                }
            }

            // 8. Related payments, receipts, bookings, day closings, drawer transactions, dummy invoices
            if (Schema::hasTable('customer_payments')) {
                DB::table('customer_payments')->where('created_at', '<', $cutoffDateTime)->delete();
            }
            if (Schema::hasTable('receipts_vouchers')) {
                DB::table('receipts_vouchers')->where('created_at', '<', $cutoffDateTime)->delete();
            }
            if (Schema::hasTable('day_closings')) {
                DB::table('day_closings')->where('created_at', '<', $cutoffDateTime)->delete();
            }
            if (Schema::hasTable('drawer_transactions')) {
                DB::table('drawer_transactions')->where('created_at', '<', $cutoffDateTime)->delete();
            }
            if (Schema::hasTable('product_bookings')) {
                DB::table('product_bookings')->where('created_at', '<', $cutoffDateTime)->delete();
            }
            if (Schema::hasTable('dummy_invoices')) {
                $dummyIds = DB::table('dummy_invoices')->where('created_at', '<', $cutoffDateTime)->pluck('id')->all();
                if (!empty($dummyIds) && Schema::hasTable('dummy_invoice_items')) {
                    DB::table('dummy_invoice_items')->whereIn('dummy_invoice_id', $dummyIds)->delete();
                }
                if (!empty($dummyIds)) {
                    DB::table('dummy_invoices')->whereIn('id', $dummyIds)->delete();
                }
            }
        });
    }

    /**
     * Reverse the migrations (cannot restore wiped historical rows).
     */
    public function down(): void
    {
        // Intentionally left empty: destructive data cleanup cannot be automatically reversed.
    }
};

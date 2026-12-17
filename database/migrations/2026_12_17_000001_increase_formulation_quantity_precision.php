<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Increase quantity decimal precision from 4 to 12 places so micro-quantities
     * (e.g. 0.00042, 0.0000005) are stored without rounding.
     */
    public function up(): void
    {
        if (Schema::hasTable('formulation_raw_materials') && Schema::hasColumn('formulation_raw_materials', 'quantity')) {
            DB::statement('ALTER TABLE `formulation_raw_materials` MODIFY `quantity` DECIMAL(24, 12) NOT NULL');
        }

        if (Schema::hasTable('formulation_packaging_materials') && Schema::hasColumn('formulation_packaging_materials', 'quantity')) {
            DB::statement('ALTER TABLE `formulation_packaging_materials` MODIFY `quantity` DECIMAL(24, 12) NOT NULL');
        }

        if (Schema::hasTable('production_batch_items') && Schema::hasColumn('production_batch_items', 'consumed_qty')) {
            DB::statement('ALTER TABLE `production_batch_items` MODIFY `consumed_qty` DECIMAL(24, 12) NOT NULL DEFAULT 0');
        }

        if (Schema::hasTable('material_stock_movements') && Schema::hasColumn('material_stock_movements', 'qty')) {
            DB::statement('ALTER TABLE `material_stock_movements` MODIFY `qty` DECIMAL(24, 12) NOT NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('formulation_raw_materials') && Schema::hasColumn('formulation_raw_materials', 'quantity')) {
            DB::statement('ALTER TABLE `formulation_raw_materials` MODIFY `quantity` DECIMAL(12, 4) NOT NULL');
        }

        if (Schema::hasTable('formulation_packaging_materials') && Schema::hasColumn('formulation_packaging_materials', 'quantity')) {
            DB::statement('ALTER TABLE `formulation_packaging_materials` MODIFY `quantity` DECIMAL(12, 4) NOT NULL');
        }

        if (Schema::hasTable('production_batch_items') && Schema::hasColumn('production_batch_items', 'consumed_qty')) {
            DB::statement('ALTER TABLE `production_batch_items` MODIFY `consumed_qty` DECIMAL(12, 4) NOT NULL DEFAULT 0');
        }

        if (Schema::hasTable('material_stock_movements') && Schema::hasColumn('material_stock_movements', 'qty')) {
            DB::statement('ALTER TABLE `material_stock_movements` MODIFY `qty` DECIMAL(15, 4) NOT NULL');
        }
    }
};

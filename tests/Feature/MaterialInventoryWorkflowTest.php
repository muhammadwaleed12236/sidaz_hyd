<?php

namespace Tests\Feature;

use App\Models\Formulation;
use App\Models\FormulationPackagingMaterial;
use App\Models\FormulationRawMaterial;
use App\Models\MaterialStockMovement;
use App\Models\PackagingMaterial;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\ProductionBatchItem;
use App\Models\RawMaterial;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MaterialInventoryWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected Unit $kgUnit;
    protected Unit $pcsUnit;
    protected Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::first() ?? User::factory()->create([
            'email' => 'admin@admin.com',
            'name' => 'Test Admin',
        ]);

        $this->kgUnit = Unit::firstOrCreate(
            ['short_code' => 'KG'],
            ['name' => 'Kilogram', 'status' => 1]
        );
        $this->pcsUnit = Unit::firstOrCreate(
            ['short_code' => 'PCS'],
            ['name' => 'Pieces', 'status' => 1]
        );

        $this->warehouse = Warehouse::first() ?? Warehouse::create([
            'warehouse_name' => 'Main Warehouse',
        ]);
    }

    public function test_views_and_report_pages_render_without_errors(): void
    {
        $this->actingAs($this->admin)->get(route('raw_materials.index'))
            ->assertStatus(200)
            ->assertSee('Current Stock')
            ->assertSee('materialStockAdjustModal');

        $this->actingAs($this->admin)->get(route('packaging_materials.index'))
            ->assertStatus(200)
            ->assertSee('Current Stock')
            ->assertSee('materialStockAdjustModal');

        $this->actingAs($this->admin)->get(route('production.create'))
            ->assertStatus(200)
            ->assertSee('Issued / Pulled')
            ->assertSee('Extra Rejection')
            ->assertSee('Return to Store');

        $this->actingAs($this->admin)->get(route('production.index'))
            ->assertStatus(200)
            ->assertSee('Production Batches');

        $this->actingAs($this->admin)->get(route('report.raw_material_detail'))
            ->assertStatus(200)
            ->assertSee('Raw Material Detail');
    }

    public function test_complete_raw_and_packaging_material_lifecycle_all_scenarios(): void
    {
        $unique = uniqid('TST');

        $rm = RawMaterial::create([
            'name' => "Test API Powder {$unique}",
            'code' => "RM-{$unique}",
            'unit_id' => $this->kgUnit->id,
            'type' => 'Powder',
            'current_stock' => 0,
            'price' => 100,
            'min_stock' => 5,
            'reorder_level' => 10,
            'status' => 1,
        ]);

        $pm = PackagingMaterial::create([
            'name' => "Test 100ml Bottle {$unique}",
            'code' => "PM-{$unique}",
            'packaging_type' => 'Bottle',
            'unit_id' => $this->pcsUnit->id,
            'current_stock' => 0,
            'min_stock' => 100,
            'status' => 1,
        ]);

        // 1. Manual IN (Opening Stock)
        $this->actingAs($this->admin)
            ->postJson(route('raw_materials.adjust_stock'), [
                'material_id' => $rm->id,
                'action' => 'in',
                'qty' => 10,
                'reason' => 'Opening Stock / Initial Balance',
                'note' => 'Initial opening balance',
            ])
            ->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.new_stock', 10);

        $this->assertEquals(10.0, (float) $rm->fresh()->current_stock);

        // 2. Manual OUT guard (cannot deduct more than available)
        $this->actingAs($this->admin)
            ->postJson(route('raw_materials.adjust_stock'), [
                'material_id' => $rm->id,
                'action' => 'out',
                'qty' => 15,
                'reason' => 'Damaged / Broken / Spoiled',
            ])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        $this->assertEquals(10.0, (float) $rm->fresh()->current_stock);

        // 3. Valid Manual OUT (Rejection / Damage)
        $this->actingAs($this->admin)
            ->postJson(route('raw_materials.adjust_stock'), [
                'material_id' => $rm->id,
                'action' => 'out',
                'qty' => 2.5,
                'reason' => 'Damaged / Broken / Spoiled',
                'note' => 'Spilled drum',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.new_stock', 7.5);

        $this->assertDatabaseHas('material_stock_movements', [
            'item_type' => RawMaterial::class,
            'item_id' => $rm->id,
            'type' => 'out',
            'qty' => '2.5000',
            'ref_type' => 'PRODUCTION_REJECTION',
            'ref_id' => 0,
        ]);

        // 4. Manual Return to Store
        $this->actingAs($this->admin)
            ->postJson(route('raw_materials.adjust_stock'), [
                'material_id' => $rm->id,
                'action' => 'in',
                'qty' => 2.5,
                'reason' => 'Returned Unused from Production',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.new_stock', 10);

        // 5. Physical Count SET & No-op SET
        $this->actingAs($this->admin)
            ->postJson(route('raw_materials.adjust_stock'), [
                'material_id' => $rm->id,
                'action' => 'set',
                'qty' => 500,
                'reason' => 'Physical Stock Audit Count',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.new_stock', 500);

        $movCountBeforeNoop = MaterialStockMovement::where('item_type', RawMaterial::class)->where('item_id', $rm->id)->count();
        $this->actingAs($this->admin)
            ->postJson(route('raw_materials.adjust_stock'), [
                'material_id' => $rm->id,
                'action' => 'set',
                'qty' => 500,
                'reason' => 'Physical Stock Audit Count',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.delta', 0);

        $this->assertEquals(
            $movCountBeforeNoop,
            MaterialStockMovement::where('item_type', RawMaterial::class)->where('item_id', $rm->id)->count()
        );

        // Stock History endpoint
        $this->actingAs($this->admin)
            ->getJson(route('raw_materials.stock_history', $rm->id))
            ->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('material.current_stock', 500);

        // Stock up Packaging Material to 10,000 Pcs
        $this->actingAs($this->admin)
            ->postJson(route('packaging_materials.adjust_stock'), [
                'material_id' => $pm->id,
                'action' => 'in',
                'qty' => 10000,
                'reason' => 'Opening Stock / Initial Balance',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.new_stock', 10000);

        // 6. Setup Product + Formulation for Audio Scenario (5000 issued, 4000 produced, 30 rejected, 970 unused)
        $baseProduct = Product::first();
        $product = $baseProduct ? $baseProduct->replicate() : new Product();
        $product->item_name = "Test Cough Syrup {$unique}";
        $product->item_code = "SYP-{$unique}";
        $product->unit_id = $this->pcsUnit->id;
        $product->pieces_per_box = 1;
        $product->sale_price_per_piece = 150;
        $product->total_m2 = $product->total_m2 ?? 0;
        $product->is_active = 1;
        $product->save();

        $formulation = Formulation::create([
            'formulation_code' => "FRM-{$unique}",
            'product_id' => $product->id,
            'batch_size' => 1,
            'batch_unit_id' => $this->pcsUnit->id,
            'status' => 'active',
        ]);

        FormulationRawMaterial::create([
            'formulation_id' => $formulation->id,
            'raw_material_id' => $rm->id,
            'quantity' => 0.1,
            'unit_id' => $this->kgUnit->id,
            'waste_percent' => 0,
        ]);

        FormulationPackagingMaterial::create([
            'formulation_id' => $formulation->id,
            'packaging_material_id' => $pm->id,
            'quantity' => 1,
        ]);

        $batchNo = "BATCH-TEST-{$unique}";
        $prodResponse = $this->actingAs($this->admin)->post(route('production.store'), [
            'product_id' => $product->id,
            'quantity' => 4000,
            'batch_no' => $batchNo,
            'mfg_date' => '2026-12-01',
            'exp_date' => '2028-12-01',
            'warehouse_id' => $this->warehouse->id,
            'customer_mode' => 'none',
            'rm_adjustments' => [
                $rm->id => ['issued_qty' => 500, 'rejection_qty' => 5],
            ],
            'pm_adjustments' => [
                $pm->id => ['issued_qty' => 5000, 'rejection_qty' => 30],
            ],
        ]);
        $prodResponse->assertRedirect(route('production.index'));
        $prodResponse->assertSessionHas('success');

        $batch = ProductionBatch::where('batch_no', $batchNo)->firstOrFail();

        // Check Finished Product WarehouseStock (+4000)
        $whStock = WarehouseStock::where('warehouse_id', $this->warehouse->id)
            ->where('product_id', $product->id)
            ->firstOrFail();
        $this->assertEquals(4000.0, (float) $whStock->total_pieces);

        // Check RM & PM current_stock: RM 500 - (400 + 5) = 95; PM 10000 - (4000 + 30) = 5970
        $this->assertEquals(95.0, (float) $rm->fresh()->current_stock);
        $this->assertEquals(5970.0, (float) $pm->fresh()->current_stock);

        // Check ProductionBatchItem
        $batchItem = ProductionBatchItem::where('production_batch_id', $batch->id)
            ->where('raw_material_id', $rm->id)
            ->firstOrFail();
        $this->assertEquals(405.0, (float) $batchItem->consumed_qty);

        // Check separate PRODUCTION and PRODUCTION_REJECTION movement rows
        $this->assertDatabaseHas('material_stock_movements', [
            'item_type' => PackagingMaterial::class,
            'item_id' => $pm->id,
            'type' => 'out',
            'qty' => '4000.0000',
            'ref_type' => 'PRODUCTION',
            'ref_id' => $batch->id,
        ]);
        $this->assertDatabaseHas('material_stock_movements', [
            'item_type' => PackagingMaterial::class,
            'item_id' => $pm->id,
            'type' => 'out',
            'qty' => '30.0000',
            'ref_type' => 'PRODUCTION_REJECTION',
            'ref_id' => $batch->id,
        ]);

        // Verify Costing includes rejection
        $costing = $batch->calculateCosting();
        $this->assertEquals(405.0, $costing['raw_materials'][0]['consumed_qty']);
        $this->assertEquals(4030.0, $costing['packaging_materials'][0]['consumed_qty']);
        $this->assertEquals(40500.0, $costing['total_raw_cost']);

        // 7. Shortage check when Formula (90) fits in 95 Kg, but Formula (90) + Rejection (10) = 100 > 95 Kg
        $shortageResp = $this->actingAs($this->admin)->post(route('production.store'), [
            'product_id' => $product->id,
            'quantity' => 900,
            'batch_no' => "BATCH-SHORT-{$unique}",
            'mfg_date' => '2026-12-01',
            'exp_date' => '2028-12-01',
            'warehouse_id' => $this->warehouse->id,
            'customer_mode' => 'none',
            'rm_adjustments' => [
                $rm->id => ['issued_qty' => 100, 'rejection_qty' => 10],
            ],
        ]);
        $shortageResp->assertSessionHas('error');
        $this->assertNull(ProductionBatch::where('batch_no', "BATCH-SHORT-{$unique}")->first());
        $this->assertEquals(95.0, (float) $rm->fresh()->current_stock);

        // 8. Post-Production Batch Adjustment: +20 PM rejection, +10 RM return to store
        $this->actingAs($this->admin)
            ->postJson(route('production.adjust-materials', $batch->id), [
                'adjustments' => [
                    ['item_type' => 'raw', 'item_id' => $rm->id, 'extra_rejection' => 0, 'return_qty' => 10],
                    ['item_type' => 'packaging', 'item_id' => $pm->id, 'extra_rejection' => 20, 'return_qty' => 0],
                ],
                'reason' => 'QC post-batch check',
            ])
            ->assertStatus(200)
            ->assertJsonPath('ok', true);

        $this->assertEquals(105.0, (float) $rm->fresh()->current_stock);
        $this->assertEquals(5950.0, (float) $pm->fresh()->current_stock);
        $this->assertEquals(395.0, (float) $batchItem->fresh()->consumed_qty);

        // Re-check Costing after post-batch adjustment
        $updatedCosting = $batch->fresh()->calculateCosting();
        $this->assertEquals(395.0, $updatedCosting['raw_materials'][0]['consumed_qty']);
        $this->assertEquals(4050.0, $updatedCosting['packaging_materials'][0]['consumed_qty']);

        // Guard: cannot return more than batch consumed
        $this->actingAs($this->admin)
            ->postJson(route('production.adjust-materials', $batch->id), [
                'adjustments' => [
                    ['item_type' => 'raw', 'item_id' => $rm->id, 'extra_rejection' => 0, 'return_qty' => 9999],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        // 9. Reporting Controller check (Summary & Ledger modes)
        $summaryResp = $this->actingAs($this->admin)->postJson(route('report.raw_material_detail.fetch'), [
            'raw_material_id' => 'rm_' . $rm->id,
            'report_mode' => 'summary',
        ])->assertStatus(200)->assertJsonPath('ok', true);

        $this->assertEquals(105.0, (float) $summaryResp->json('data.0.current_stock'));

        $ledgerResp = $this->actingAs($this->admin)->postJson(route('report.raw_material_detail.fetch'), [
            'raw_material_id' => 'rm_' . $rm->id,
            'report_mode' => 'ledger',
        ])->assertStatus(200)->assertJsonPath('ok', true);

        $refTypes = collect($ledgerResp->json('data'))->pluck('ref_type')->unique()->values()->all();
        $this->assertContains('MANUAL_IN', $refTypes);
        $this->assertContains('PRODUCTION_REJECTION', $refTypes);
        $this->assertContains('RETURN_TO_STORE', $refTypes);
        $this->assertContains('MANUAL_ADJUSTMENT', $refTypes);
        $this->assertContains('PRODUCTION', $refTypes);

        // 10. Edge cases: invalid inputs & set-to-zero
        $this->actingAs($this->admin)->postJson(route('raw_materials.adjust_stock'), [
            'material_id' => $rm->id,
            'action' => 'in',
            'qty' => 0,
            'reason' => 'Opening Stock',
        ])->assertStatus(422);

        $this->actingAs($this->admin)->postJson(route('raw_materials.adjust_stock'), [
            'material_id' => $rm->id,
            'action' => 'out',
            'qty' => -5,
            'reason' => 'Damaged',
        ])->assertStatus(422);

        $this->actingAs($this->admin)->postJson(route('raw_materials.adjust_stock'), [
            'material_id' => $rm->id,
            'action' => 'invalid_action',
            'qty' => 5,
            'reason' => 'Test',
        ])->assertStatus(422);

        // Empty post-batch adjustment (all zeros)
        $this->actingAs($this->admin)->postJson(route('production.adjust-materials', $batch->id), [
            'adjustments' => [
                ['item_type' => 'raw', 'item_id' => $rm->id, 'extra_rejection' => 0, 'return_qty' => 0],
            ],
        ])->assertStatus(422);

        // Set exact stock to 0 works cleanly
        $this->actingAs($this->admin)->postJson(route('raw_materials.adjust_stock'), [
            'material_id' => $rm->id,
            'action' => 'set',
            'qty' => 0,
            'reason' => 'Physical Stock Audit Count',
        ])->assertStatus(200)->assertJsonPath('data.new_stock', 0);

        $this->assertEquals(0.0, (float) $rm->fresh()->current_stock);
    }

    public function test_unit_conversion_from_grams_to_kilograms_with_rejection_in_production(): void
    {
        $unique = uniqid('UNIT');
        $gmUnit = Unit::firstOrCreate(
            ['short_code' => 'G'],
            ['name' => 'Gram', 'status' => 1]
        );

        $rm = RawMaterial::create([
            'name' => "Test Powder {$unique}",
            'code' => "RMU-{$unique}",
            'unit_id' => $this->kgUnit->id,
            'type' => 'Powder',
            'current_stock' => 20, // 20 KG
            'price' => 500,
            'status' => 1,
        ]);

        $baseProduct = Product::first();
        $product = $baseProduct ? $baseProduct->replicate() : new Product();
        $product->item_name = "Unit Syrup {$unique}";
        $product->item_code = "USYP-{$unique}";
        $product->unit_id = $this->pcsUnit->id;
        $product->pieces_per_box = 1;
        $product->total_m2 = $product->total_m2 ?? 0;
        $product->is_active = 1;
        $product->save();

        $formulation = Formulation::create([
            'formulation_code' => "UFRM-{$unique}",
            'product_id' => $product->id,
            'batch_size' => 1,
            'batch_unit_id' => $this->pcsUnit->id,
            'status' => 'active',
        ]);

        // 50 Grams per piece => 100 pieces = 5,000 Grams = 5 KG
        FormulationRawMaterial::create([
            'formulation_id' => $formulation->id,
            'raw_material_id' => $rm->id,
            'quantity' => 50,
            'unit_id' => $gmUnit->id,
            'waste_percent' => 0,
        ]);

        $batchNo = "BATCH-UNIT-{$unique}";
        $this->actingAs($this->admin)->post(route('production.store'), [
            'product_id' => $product->id,
            'quantity' => 100,
            'batch_no' => $batchNo,
            'mfg_date' => '2026-12-01',
            'exp_date' => '2028-12-01',
            'warehouse_id' => $this->warehouse->id,
            'customer_mode' => 'none',
            'rm_adjustments' => [
                $rm->id => ['issued_qty' => 7, 'rejection_qty' => 0.5], // 5 KG formula + 0.5 KG reject = 5.5 KG
            ],
        ])->assertRedirect(route('production.index'))->assertSessionHas('success');

        $this->assertEquals(14.5, (float) $rm->fresh()->current_stock);
    }
}

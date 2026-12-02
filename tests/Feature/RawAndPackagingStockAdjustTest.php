<?php

namespace Tests\Feature;

use App\Models\Hr\Department;
use App\Models\PackagingMaterial;
use App\Models\RawMaterial;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RawAndPackagingStockAdjustTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createAuthorizedMaterialUser(): User
    {
        $perms = [
            'raw_materials.view',
            'raw_materials.create',
            'raw_materials.edit',
            'packaging_materials.view',
            'packaging_materials.create',
            'packaging_materials.edit',
        ];

        foreach ($perms as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create();
        $user->givePermissionTo($perms);

        return $user;
    }

    public function test_raw_material_page_loads_stock_adjust_scripts_after_jquery_and_adjusts_stock(): void
    {
        $user = $this->createAuthorizedMaterialUser();
        $unit = Unit::where('status', 1)->firstOrFail();
        $dept = Department::first();

        $raw = RawMaterial::create([
            'name' => 'Audit Sugar Test',
            'code' => 'RM-TST-' . uniqid(),
            'department_id' => $dept?->id,
            'unit_id' => $unit->id,
            'type' => 'Ingredient',
            'current_stock' => 25,
            'price' => 150,
            'min_stock' => 5,
            'reorder_level' => 10,
            'status' => 1,
        ]);

        // Even with session('success') flashed, page must not emit $ before jQuery loads
        $pageResp = $this->actingAs($user)
            ->withSession(['success' => 'Test flash'])
            ->get(route('raw_materials.index'));
        $pageResp->assertStatus(200);

        $html = $pageResp->getContent();
        $jqueryPos = strpos($html, 'assets/js/jquery.min.js');
        $bootstrapPos = strpos($html, 'assets/js/bootstrap.min.js');
        $hideModalHandlerPos = strpos($html, "on('hide.bs.modal'");
        $modalScriptPos = strpos($html, 'function setActionType(');

        $this->assertNotFalse($jqueryPos);
        $this->assertNotFalse($bootstrapPos);
        $this->assertNotFalse($hideModalHandlerPos);
        $this->assertNotFalse($modalScriptPos);
        $this->assertGreaterThan($jqueryPos, $hideModalHandlerPos, '.modal handler must render AFTER jquery.min.js');
        $this->assertGreaterThan($jqueryPos, $modalScriptPos, 'Stock adjust JS must render AFTER jquery.min.js');
        $this->assertGreaterThan($bootstrapPos, $modalScriptPos, 'Stock adjust JS must render AFTER bootstrap.min.js');

        // Stock IN (+10 => 35)
        $inResp = $this->actingAs($user)->postJson(route('raw_materials.adjust_stock'), [
            'material_id' => $raw->id,
            'action' => 'in',
            'qty' => 10,
            'reason' => 'Opening Stock / Initial Balance',
            'note' => 'Batch #101',
        ]);
        $inResp->assertStatus(200)->assertJson(['ok' => true]);
        $raw->refresh();
        $this->assertEqualsWithDelta(35.0, (float) $raw->current_stock, 0.0001);

        // Stock OUT (-12 => 23)
        $outResp = $this->actingAs($user)->postJson(route('raw_materials.adjust_stock'), [
            'material_id' => $raw->id,
            'action' => 'out',
            'qty' => 12,
            'reason' => 'Production Rejection / Wastage',
            'note' => 'Wasted 12',
        ]);
        $outResp->assertStatus(200)->assertJson(['ok' => true]);
        $raw->refresh();
        $this->assertEqualsWithDelta(23.0, (float) $raw->current_stock, 0.0001);

        // Insufficient stock OUT must fail with 422 and keep 23 unchanged
        $badOutResp = $this->actingAs($user)->postJson(route('raw_materials.adjust_stock'), [
            'material_id' => $raw->id,
            'action' => 'out',
            'qty' => 100,
            'reason' => 'Damaged / Broken / Spoiled',
        ]);
        $badOutResp->assertStatus(422)->assertJson(['ok' => false]);
        $raw->refresh();
        $this->assertEqualsWithDelta(23.0, (float) $raw->current_stock, 0.0001);

        // Set exact count (= 40)
        $setResp = $this->actingAs($user)->postJson(route('raw_materials.adjust_stock'), [
            'material_id' => $raw->id,
            'action' => 'set',
            'qty' => 40,
            'reason' => 'Physical Stock Audit Count',
        ]);
        $setResp->assertStatus(200)->assertJson(['ok' => true]);
        $raw->refresh();
        $this->assertEqualsWithDelta(40.0, (float) $raw->current_stock, 0.0001);

        // History endpoint returns movements
        $histResp = $this->actingAs($user)->getJson(route('raw_materials.stock_history', ['id' => $raw->id]));
        $histResp->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertCount(3, $histResp->json('movements'));
    }

    public function test_packaging_material_page_loads_stock_adjust_scripts_after_jquery_and_adjusts_stock(): void
    {
        $user = $this->createAuthorizedMaterialUser();
        $unit = Unit::where('status', 1)->firstOrFail();

        $pkg = PackagingMaterial::create([
            'name' => 'Audit Bottle Test',
            'code' => 'PM-TST-' . uniqid(),
            'packaging_type' => 'Bottle',
            'variant' => '120ml',
            'current_stock' => 50,
            'unit_id' => $unit->id,
            'min_stock' => 10,
            'status' => 1,
        ]);

        $pageResp = $this->actingAs($user)->get(route('packaging_materials.index'));
        $pageResp->assertStatus(200);

        $html = $pageResp->getContent();
        $jqueryPos = strpos($html, 'assets/js/jquery.min.js');
        $modalScriptPos = strpos($html, 'function setActionType(');
        $this->assertNotFalse($jqueryPos);
        $this->assertNotFalse($modalScriptPos);
        $this->assertGreaterThan($jqueryPos, $modalScriptPos);

        $inResp = $this->actingAs($user)->postJson(route('packaging_materials.adjust_stock'), [
            'material_id' => $pkg->id,
            'action' => 'in',
            'qty' => 25,
            'reason' => 'Returned Unused from Production',
        ]);
        $inResp->assertStatus(200)->assertJson(['ok' => true]);
        $pkg->refresh();
        $this->assertEqualsWithDelta(75.0, (float) $pkg->current_stock, 0.0001);

        $histResp = $this->actingAs($user)->getJson(route('packaging_materials.stock_history', ['id' => $pkg->id]));
        $histResp->assertStatus(200)->assertJson(['ok' => true]);
        $this->assertCount(1, $histResp->json('movements'));
    }
}

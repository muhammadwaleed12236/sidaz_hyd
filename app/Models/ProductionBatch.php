<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductionBatch extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $calculatedCosting = null;

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(ProductionBatchItem::class);
    }

    /**
     * Get computed costing details for this production batch
     */
    public function getCostingAttribute()
    {
        if ($this->calculatedCosting !== null) {
            return $this->calculatedCosting;
        }

        return $this->calculatedCosting = $this->calculateCosting();
    }

    /**
     * Calculate item-by-item raw material & packaging material costing
     */
    public function calculateCosting()
    {
        $qty = (float) $this->quantity;
        if ($qty <= 0) $qty = 1;

        $movements = MaterialStockMovement::where('ref_id', $this->id)
            ->whereIn('ref_type', ['PRODUCTION', 'PRODUCTION_REJECTION', 'RETURN_TO_STORE'])
            ->get();

        $rawMaterials = [];
        $packagingMaterials = [];
        $totalRawCost = 0;
        $totalPackagingCost = 0;

        if ($movements->isNotEmpty()) {
            $grouped = [];
            foreach ($movements as $m) {
                $key = $m->item_type . ':' . $m->item_id;
                if (!isset($grouped[$key])) {
                    $grouped[$key] = [
                        'item_type' => $m->item_type,
                        'item_id' => $m->item_id,
                        'formula_qty' => 0.0,
                        'rejection_qty' => 0.0,
                        'returned_qty' => 0.0,
                    ];
                }
                $mQty = (float) $m->qty;
                if ($m->ref_type === 'PRODUCTION' && $m->type === 'out') {
                    $grouped[$key]['formula_qty'] += $mQty;
                } elseif ($m->ref_type === 'PRODUCTION_REJECTION' && $m->type === 'out') {
                    $grouped[$key]['rejection_qty'] += $mQty;
                } elseif ($m->ref_type === 'RETURN_TO_STORE' && $m->type === 'in') {
                    $grouped[$key]['returned_qty'] += $mQty;
                } elseif ($m->type === 'out') {
                    $grouped[$key]['formula_qty'] += $mQty;
                } elseif ($m->type === 'in') {
                    $grouped[$key]['returned_qty'] += $mQty;
                }
            }

            foreach ($grouped as $g) {
                $itemClass = $g['item_type'];
                $item = class_exists($itemClass) ? $itemClass::with('unit')->find($g['item_id']) : null;
                $itemName = $item ? $item->name : 'Item #' . $g['item_id'];
                $unitName = ($item && $item->unit) ? ($item->unit->name ?? $item->unit) : '-';

                $latestPurchasePrice = MaterialPurchaseItem::where(function($q) use ($itemClass) {
                    $q->where('item_type', $itemClass)
                      ->orWhere('item_type', '\\' . ltrim($itemClass, '\\'))
                      ->orWhere('item_type', class_basename($itemClass));
                })
                ->where('item_id', $g['item_id'])
                ->latest('id')
                ->value('unit_price');

                $rate = $latestPurchasePrice !== null ? (float)$latestPurchasePrice : (float)($item->price ?? 0);
                $consumedQty = max(0.0, round($g['formula_qty'] + $g['rejection_qty'] - $g['returned_qty'], 4));
                $itemTotalCost = round($consumedQty * $rate, 2);
                $qtyPerPiece = $qty > 0 ? ($consumedQty / $qty) : 0;
                $costPerPiece = $qty > 0 ? round($itemTotalCost / $qty, 4) : 0;

                $record = [
                    'id' => $g['item_id'],
                    'name' => $itemName,
                    'unit' => $unitName,
                    'current_stock' => $item ? (float) ($item->current_stock ?? 0) : 0.0,
                    'formula_qty' => round($g['formula_qty'], 4),
                    'rejection_qty' => round($g['rejection_qty'], 4),
                    'returned_qty' => round($g['returned_qty'], 4),
                    'consumed_qty' => $consumedQty,
                    'qty_per_piece' => $qtyPerPiece,
                    'rate' => $rate,
                    'total_cost' => $itemTotalCost,
                    'cost_per_piece' => $costPerPiece,
                ];

                if ($itemClass === RawMaterial::class || str_contains($itemClass, 'RawMaterial')) {
                    $rawMaterials[] = $record;
                    $totalRawCost += $itemTotalCost;
                } else {
                    $packagingMaterials[] = $record;
                    $totalPackagingCost += $itemTotalCost;
                }
            }
        } else {
            // Fallback to formulation if movement records were not generated
            $product = $this->product;
            if ($product) {
                $formulation = Formulation::where('product_id', $product->id)
                    ->where('status', 'active')
                    ->with(['batchUnit', 'rawMaterials.unit', 'rawMaterials.rawMaterial.unit', 'packagingMaterials.packagingMaterial.unit'])
                    ->first();

                if (!$formulation) {
                    $formulation = Formulation::where('product_id', $product->id)
                        ->with(['batchUnit', 'rawMaterials.unit', 'rawMaterials.rawMaterial.unit', 'packagingMaterials.packagingMaterial.unit'])
                        ->latest()
                        ->first();
                }

                if ($formulation) {
                    $batchSize = (float)($formulation->batch_size > 0 ? $formulation->batch_size : 1);
                    if ($formulation->batch_unit_id && is_numeric($product->unit_id)) {
                        $convertedBatchSize = Unit::convertQuantity($batchSize, (int) $formulation->batch_unit_id, (int) $product->unit_id);
                        if ($convertedBatchSize > 0) {
                            $batchSize = $convertedBatchSize;
                        }
                    }

                    foreach ($formulation->rawMaterials as $frm) {
                        $rm = $frm->rawMaterial;
                        if (!$rm) continue;
                        $recipeQtyInStockUnit = Unit::convertQuantity(
                            (float) $frm->quantity,
                            $frm->unit_id ? (int) $frm->unit_id : null,
                            $rm->unit_id ? (int) $rm->unit_id : null
                        );
                        $qtyPerPiece = ($recipeQtyInStockUnit / $batchSize) * (1 + (($frm->waste_percent ?? 0) / 100));
                        $requiredQty = round($qtyPerPiece * $qty, 4);

                        $latestPrice = MaterialPurchaseItem::where(function($q) {
                            $q->where('item_type', RawMaterial::class)
                              ->orWhere('item_type', '\\' . ltrim(RawMaterial::class, '\\'))
                              ->orWhere('item_type', 'RawMaterial');
                        })
                        ->where('item_id', $rm->id)
                        ->latest('id')
                        ->value('unit_price');

                        $rate = $latestPrice !== null ? (float)$latestPrice : (float)($rm->price ?? 0);
                        $total = round($requiredQty * $rate, 2);

                        $rawMaterials[] = [
                            'id' => $rm->id,
                            'name' => $rm->name,
                            'unit' => ($rm->unit && isset($rm->unit->name)) ? $rm->unit->name : 'Unit',
                            'consumed_qty' => $requiredQty,
                            'qty_per_piece' => $qtyPerPiece,
                            'rate' => $rate,
                            'total_cost' => $total,
                            'cost_per_piece' => $qty > 0 ? round($total / $qty, 4) : 0,
                        ];
                        $totalRawCost += $total;
                    }

                    foreach ($formulation->packagingMaterials as $fpm) {
                        $pm = $fpm->packagingMaterial;
                        if (!$pm) continue;
                        $qtyPerPiece = ($fpm->quantity / $batchSize) * (1 + (($fpm->waste_percent ?? 0) / 100));
                        $requiredQty = round($qtyPerPiece * $qty, 4);

                        $latestPrice = MaterialPurchaseItem::where(function($q) {
                            $q->where('item_type', PackagingMaterial::class)
                              ->orWhere('item_type', '\\' . ltrim(PackagingMaterial::class, '\\'))
                              ->orWhere('item_type', 'PackagingMaterial');
                        })
                        ->where('item_id', $pm->id)
                        ->latest('id')
                        ->value('unit_price');

                        $rate = $latestPrice !== null ? (float)$latestPrice : (float)($pm->price ?? 0);
                        $total = round($requiredQty * $rate, 2);

                        $packagingMaterials[] = [
                            'id' => $pm->id,
                            'name' => $pm->name,
                            'unit' => ($pm->unit && isset($pm->unit->name)) ? $pm->unit->name : 'Unit',
                            'consumed_qty' => $requiredQty,
                            'qty_per_piece' => $qtyPerPiece,
                            'rate' => $rate,
                            'total_cost' => $total,
                            'cost_per_piece' => $qty > 0 ? round($total / $qty, 4) : 0,
                        ];
                        $totalPackagingCost += $total;
                    }
                }
            }
        }

        $grandTotal = $totalRawCost + $totalPackagingCost;
        $costPerFinishedPiece = $qty > 0 ? round($grandTotal / $qty, 2) : 0;

        return [
            'raw_materials' => $rawMaterials,
            'packaging_materials' => $packagingMaterials,
            'total_raw_cost' => $totalRawCost,
            'total_packaging_cost' => $totalPackagingCost,
            'grand_total_cost' => $grandTotal,
            'cost_per_piece' => $costPerFinishedPiece,
        ];
    }
}

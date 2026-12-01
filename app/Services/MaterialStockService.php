<?php

namespace App\Services;

use App\Models\MaterialStockMovement;
use App\Models\PackagingMaterial;
use App\Models\RawMaterial;
use Illuminate\Support\Facades\DB;

class MaterialStockService
{
    public const REF_PURCHASE             = 'PURCHASE';
    public const REF_PRODUCTION           = 'PRODUCTION';
    public const REF_PRODUCTION_REJECTION = 'PRODUCTION_REJECTION';
    public const REF_RETURN_TO_STORE      = 'RETURN_TO_STORE';
    public const REF_MANUAL_IN            = 'MANUAL_IN';
    public const REF_MANUAL_OUT           = 'MANUAL_OUT';
    public const REF_MANUAL_ADJUSTMENT    = 'MANUAL_ADJUSTMENT';

    /**
     * Resolve model class from shorthand ('raw' | 'packaging') or FQCN.
     */
    public static function resolveModelClass(string $type): string
    {
        $normalized = strtolower(trim($type));
        if ($normalized === 'raw' || $type === RawMaterial::class || str_ends_with($type, 'RawMaterial')) {
            return RawMaterial::class;
        }
        if ($normalized === 'packaging' || $type === PackagingMaterial::class || str_ends_with($type, 'PackagingMaterial')) {
            return PackagingMaterial::class;
        }

        throw new \InvalidArgumentException("Invalid material type: {$type}");
    }

    /**
     * Perform an atomic manual stock adjustment (in / out / set) on a RawMaterial or PackagingMaterial.
     *
     * @return array{old_stock: float, new_stock: float, delta: float, movement: ?MaterialStockMovement, unit: string, material_name: string}
     */
    public function adjustStock(
        string $itemType,
        int $itemId,
        string $action,
        float $qty,
        string $reason = 'Manual Adjustment',
        ?string $note = null,
        ?string $refType = null,
        int $refId = 0,
        bool $allowNegative = false
    ): array {
        $modelClass = self::resolveModelClass($itemType);
        $action = strtolower(trim($action));

        if (!in_array($action, ['in', 'out', 'set'], true)) {
            throw new \InvalidArgumentException("Invalid adjustment action: {$action}");
        }

        if ($action === 'set' && $qty < 0) {
            throw new \InvalidArgumentException('Exact stock quantity cannot be negative.');
        }

        if (in_array($action, ['in', 'out'], true) && $qty <= 0) {
            throw new \InvalidArgumentException('Quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($modelClass, $itemId, $action, $qty, $reason, $note, $refType, $refId, $allowNegative) {
            /** @var RawMaterial|PackagingMaterial $material */
            $material = $modelClass::with('unit')->lockForUpdate()->findOrFail($itemId);
            $unitName = $material->unit ? ($material->unit->short_code ?: $material->unit->name) : 'Units';

            $oldStock = round((float) ($material->current_stock ?? 0), 4);
            $inputQty = round($qty, 4);

            if ($action === 'in') {
                $movementType = 'in';
                $movementQty = $inputQty;
                $newStock = round($oldStock + $movementQty, 4);
                $resolvedRefType = $refType ?: self::REF_MANUAL_IN;
            } elseif ($action === 'out') {
                if (!$allowNegative && $inputQty > $oldStock) {
                    throw new \RuntimeException(
                        "Insufficient stock for '{$material->name}'. Available: {$oldStock} {$unitName}, Requested Out: {$inputQty} {$unitName}."
                    );
                }
                $movementType = 'out';
                $movementQty = $inputQty;
                $newStock = round($oldStock - $movementQty, 4);
                if (!$allowNegative && $newStock < 0) {
                    $newStock = 0.0;
                }
                $resolvedRefType = $refType ?: self::REF_MANUAL_OUT;
            } else { // 'set'
                $diff = round($inputQty - $oldStock, 4);
                if (abs($diff) < 0.0001) {
                    return [
                        'old_stock' => $oldStock,
                        'new_stock' => $oldStock,
                        'delta' => 0.0,
                        'movement' => null,
                        'unit' => $unitName,
                        'material_name' => $material->name,
                    ];
                }
                $movementType = $diff > 0 ? 'in' : 'out';
                $movementQty = abs($diff);
                $newStock = $inputQty;
                $resolvedRefType = $refType ?: self::REF_MANUAL_ADJUSTMENT;
            }

            $material->current_stock = $newStock;
            $material->save();

            $userName = auth()->check() ? auth()->user()->name : 'System';
            $noteParts = array_filter([
                trim($reason),
                $note ? trim($note) : null,
                "Stock: {$oldStock} -> {$newStock} {$unitName}",
                "By: {$userName}",
            ]);

            $movement = MaterialStockMovement::create([
                'item_type' => $modelClass,
                'item_id' => $material->id,
                'type' => $movementType,
                'qty' => $movementQty,
                'ref_type' => $resolvedRefType,
                'ref_id' => max(0, $refId),
                'note' => implode(' | ', $noteParts),
            ]);

            return [
                'old_stock' => $oldStock,
                'new_stock' => $newStock,
                'delta' => $movementType === 'in' ? $movementQty : -$movementQty,
                'movement' => $movement,
                'unit' => $unitName,
                'material_name' => $material->name,
            ];
        });
    }

    /**
     * Map a human-friendly reason string to a standardized ref_type when not explicitly supplied.
     */
    public static function inferRefType(string $action, ?string $reason): string
    {
        $r = strtolower(trim((string) $reason));

        if ($action === 'set') {
            return self::REF_MANUAL_ADJUSTMENT;
        }

        if ($action === 'in') {
            if (str_contains($r, 'return')) {
                return self::REF_RETURN_TO_STORE;
            }
            return self::REF_MANUAL_IN;
        }

        // action === 'out'
        if (str_contains($r, 'reject') || str_contains($r, 'wast') || str_contains($r, 'damag') || str_contains($r, 'broken') || str_contains($r, 'spoil')) {
            return self::REF_PRODUCTION_REJECTION;
        }

        return self::REF_MANUAL_OUT;
    }
}

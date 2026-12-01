<?php

namespace App\Http\Controllers\Concerns;

use App\Models\MaterialStockMovement;
use App\Services\MaterialStockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

trait HandlesMaterialStockAdjustment
{
    /**
     * Handle manual stock IN / OUT / SET adjustment for a Raw or Packaging material.
     */
    protected function handleAdjustStock(Request $request, string $materialKind): JsonResponse
    {
        $modelClass = MaterialStockService::resolveModelClass($materialKind);
        $table = (new $modelClass())->getTable();

        $validator = Validator::make($request->all(), [
            'material_id' => "required|integer|exists:{$table},id",
            'action' => 'required|in:in,out,set',
            'qty' => 'required|numeric|min:0',
            'reason' => 'required|string|max:120',
            'note' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $action = strtolower($request->input('action'));
        $qty = (float) $request->input('qty');

        if (in_array($action, ['in', 'out'], true) && $qty <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'Quantity must be greater than 0 for Stock In or Stock Out.',
            ], 422);
        }

        try {
            $reason = trim((string) $request->input('reason'));
            $refType = MaterialStockService::inferRefType($action, $reason);

            $service = app(MaterialStockService::class);
            $result = $service->adjustStock(
                $modelClass,
                (int) $request->input('material_id'),
                $action,
                $qty,
                $reason,
                $request->input('note'),
                $refType,
                0
            );

            $msg = $result['delta'] == 0.0
                ? "Stock for {$result['material_name']} is already {$result['new_stock']} {$result['unit']}."
                : "Stock updated for {$result['material_name']}: {$result['old_stock']} → {$result['new_stock']} {$result['unit']}.";

            return response()->json([
                'ok' => true,
                'success' => $msg,
                'data' => [
                    'old_stock' => $result['old_stock'],
                    'new_stock' => $result['new_stock'],
                    'delta' => $result['delta'],
                    'unit' => $result['unit'],
                ],
                'reload' => true,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Return recent stock movements for a single material.
     */
    protected function handleStockHistory(string $materialKind, int $id): JsonResponse
    {
        $modelClass = MaterialStockService::resolveModelClass($materialKind);
        $material = $modelClass::with('unit')->findOrFail($id);

        $movements = MaterialStockMovement::where('item_type', $modelClass)
            ->where('item_id', $id)
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(function (MaterialStockMovement $m) {
                return [
                    'id' => $m->id,
                    'date' => $m->created_at ? $m->created_at->format('d M Y, h:i A') : '-',
                    'type' => $m->type,
                    'qty' => (float) $m->qty,
                    'ref_type' => $m->ref_type,
                    'ref_id' => $m->ref_id,
                    'note' => $m->note,
                ];
            });

        return response()->json([
            'ok' => true,
            'material' => [
                'id' => $material->id,
                'name' => $material->name,
                'code' => $material->code,
                'current_stock' => (float) ($material->current_stock ?? 0),
                'unit' => $material->unit ? ($material->unit->short_code ?: $material->unit->name) : 'Units',
            ],
            'movements' => $movements,
        ]);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    protected $fillable = [
        'name',
        'short_code',
        'unit_type',
        'base_unit',
        'conversion_factor',
        'status',
    ];

    /**
     * Get the base unit for this unit.
     */
    public function baseUnit()
    {
        return $this->belongsTo(Unit::class, 'base_unit');
    }

    /**
     * Get the sub units that use this unit as a base.
     */
    public function subUnits()
    {
        return $this->hasMany(Unit::class, 'base_unit');
    }

    /**
     * Get the raw materials that use this unit.
     */
    public function rawMaterials()
    {
        return $this->hasMany(RawMaterial::class);
    }

    /**
     * Get the packaging materials that use this unit for capacity or stock.
     */
    public function packagingMaterials()
    {
        return $this->hasMany(PackagingMaterial::class, 'unit_id');
    }

    /**
     * In-request cache for unit records used during conversions.
     */
    protected static array $unitCache = [];

    /**
     * Convert a quantity from one unit to another using base_unit/conversion_factor
     * with a standard metric fallback (mg/g/kg/ton, ml/l).
     */
    public static function convertQuantity(float $qty, ?int $fromUnitId, ?int $toUnitId): float
    {
        if ($qty == 0.0 || !$fromUnitId || !$toUnitId || $fromUnitId === $toUnitId) {
            return $qty;
        }

        $factor = static::getConversionFactor($fromUnitId, $toUnitId);
        return $qty * $factor;
    }

    /**
     * Get the multiplier to convert 1 unit of $fromUnitId into $toUnitId.
     */
    public static function getConversionFactor(?int $fromUnitId, ?int $toUnitId): float
    {
        if (!$fromUnitId || !$toUnitId || $fromUnitId === $toUnitId) {
            return 1.0;
        }

        $fromRoot = static::resolveRootFactor($fromUnitId);
        $toRoot = static::resolveRootFactor($toUnitId);

        if ($fromRoot !== null && $toRoot !== null && $fromRoot['root_id'] === $toRoot['root_id'] && $toRoot['factor'] > 0) {
            return $fromRoot['factor'] / $toRoot['factor'];
        }

        // Fallback to standard metric units if base_unit hierarchy wasn't configured
        $fromUnit = static::getCachedUnit($fromUnitId);
        $toUnit = static::getCachedUnit($toUnitId);
        if ($fromUnit && $toUnit) {
            $fromMetric = static::getMetricInfo($fromUnit);
            $toMetric = static::getMetricInfo($toUnit);
            if ($fromMetric !== null && $toMetric !== null && $fromMetric['family'] === $toMetric['family'] && $toMetric['factor'] > 0) {
                return $fromMetric['factor'] / $toMetric['factor'];
            }
        }

        return 1.0;
    }

    protected static function getCachedUnit(int $id): ?self
    {
        if (!array_key_exists($id, static::$unitCache)) {
            static::$unitCache[$id] = static::find($id);
        }
        return static::$unitCache[$id];
    }

    protected static function resolveRootFactor(int $unitId): ?array
    {
        $factor = 1.0;
        $currentId = $unitId;
        $visited = [];

        while ($currentId) {
            if (isset($visited[$currentId])) {
                break; // Prevent infinite loop on cyclic base_unit
            }
            $visited[$currentId] = true;

            $unit = static::getCachedUnit($currentId);
            if (!$unit) {
                return null;
            }

            if ($unit->base_unit && $unit->base_unit != $unit->id) {
                $cf = (float) $unit->conversion_factor;
                if ($cf <= 0) {
                    return null;
                }
                $factor *= $cf;
                $currentId = (int) $unit->base_unit;
            } else {
                return ['root_id' => (int) $unit->id, 'factor' => $factor];
            }
        }

        return null;
    }

    protected static function getMetricInfo(self $unit): ?array
    {
        $candidates = array_filter([
            strtoupper(trim((string) $unit->short_code)),
            strtoupper(trim((string) $unit->name)),
        ]);

        $weightMap = [
            'MG' => 0.001, 'MILLIGRAM' => 0.001, 'MILLIGRAMS' => 0.001,
            'G' => 1.0, 'GM' => 1.0, 'GMS' => 1.0, 'GRAM' => 1.0, 'GRAMS' => 1.0,
            'KG' => 1000.0, 'KGS' => 1000.0, 'KILOGRAM' => 1000.0, 'KILOGRAMS' => 1000.0,
            'TON' => 1000000.0, 'TONS' => 1000000.0, 'MT' => 1000000.0, 'TONNE' => 1000000.0,
        ];

        $volumeMap = [
            'ML' => 1.0, 'MILLILITER' => 1.0, 'MILLILITRE' => 1.0, 'MILLILITERS' => 1.0, 'MILLILITRES' => 1.0,
            'L' => 1000.0, 'LT' => 1000.0, 'LTR' => 1000.0, 'LITER' => 1000.0, 'LITRE' => 1000.0, 'LITERS' => 1000.0, 'LITRES' => 1000.0,
        ];

        foreach ($candidates as $code) {
            if (isset($weightMap[$code])) {
                return ['family' => 'weight', 'factor' => $weightMap[$code]];
            }
            if (isset($volumeMap[$code])) {
                return ['family' => 'volume', 'factor' => $volumeMap[$code]];
            }
        }

        return null;
    }
}

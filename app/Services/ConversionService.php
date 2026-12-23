<?php

namespace App\Services;

use App\Models\UnitConversion;

class ConversionService
{
    /**
     * Get the conversion factor from fromUnit to toUnit.
     * If fromUnit == toUnit, factor is 1.0.
     */
    public function getConversionFactor(string $fromUnitId, string $toUnitId, ?string $ingredientId = null): ?float
    {
        if ($fromUnitId === $toUnitId) {
            return 1.0;
        }

        // 1. Try ingredient-specific conversion
        if ($ingredientId !== null) {
            $specific = UnitConversion::query()
                ->where('ingredient_id', $ingredientId)
                ->where('from_unit_id', $fromUnitId)
                ->where('to_unit_id', $toUnitId)
                ->where('active', true)
                ->value('factor');

            if ($specific !== null) {
                return (float) $specific;
            }

            // Check inverse ingredient-specific
            $inverseSpecific = UnitConversion::query()
                ->where('ingredient_id', $ingredientId)
                ->where('from_unit_id', $toUnitId)
                ->where('to_unit_id', $fromUnitId)
                ->where('active', true)
                ->value('factor');

            if ($inverseSpecific !== null && (float) $inverseSpecific > 0) {
                return 1.0 / (float) $inverseSpecific;
            }
        }

        // 2. Try general conversion (ingredient_id is null)
        $general = UnitConversion::query()
            ->whereNull('ingredient_id')
            ->where('from_unit_id', $fromUnitId)
            ->where('to_unit_id', $toUnitId)
            ->where('active', true)
            ->value('factor');

        if ($general !== null) {
            return (float) $general;
        }

        // Check inverse general
        $inverseGeneral = UnitConversion::query()
            ->whereNull('ingredient_id')
            ->where('from_unit_id', $toUnitId)
            ->where('to_unit_id', $fromUnitId)
            ->where('active', true)
            ->value('factor');

        if ($inverseGeneral !== null && (float) $inverseGeneral > 0) {
            return 1.0 / (float) $inverseGeneral;
        }

        return null;
    }

    public function canConvert(string $fromUnitId, string $toUnitId, ?string $ingredientId = null): bool
    {
        return $this->getConversionFactor($fromUnitId, $toUnitId, $ingredientId) !== null;
    }
}

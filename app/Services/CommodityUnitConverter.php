<?php

namespace App\Services;

class CommodityUnitConverter
{
    public function toKilograms(float $quantity, string $unit): float
    {
        return match (strtolower(trim($unit))) {
            'g', 'gram', 'grams' => $quantity / 1000,
            'kg', 'kilogram', 'kilograms' => $quantity,
            'mt', 'metric ton', 'metric tons' => $quantity * 1000,
            default => throw new \InvalidArgumentException("Unsupported mass unit: {$unit}"),
        };
    }

    public function toKilogramsSql(string $quantityExpression, string $unitExpression): string
    {
        foreach ([$quantityExpression, $unitExpression] as $expression) {
            if (! preg_match('/^[a-zA-Z0-9_.]+$/', $expression)) {
                throw new \InvalidArgumentException('SQL column expressions must be simple qualified identifiers.');
            }
        }

        return "CASE WHEN LOWER(TRIM({$unitExpression})) IN ('g', 'gram', 'grams') THEN ({$quantityExpression}) / 1000.0 WHEN LOWER(TRIM({$unitExpression})) IN ('mt', 'metric ton', 'metric tons') THEN ({$quantityExpression}) * 1000.0 ELSE ({$quantityExpression}) END";
    }
}

<?php

namespace App\Support\Import;

use Illuminate\Support\Str;
use InvalidArgumentException;

class CsvValueNormalizer
{
    /**
     * Menyeragamkan nama bahan dengan menghapus spasi berlebih
     * dan mengubah huruf menjadi huruf kecil.
     */
    public static function normalizeName(string $name): string
    {
        return (string) Str::of($name)
            ->trim()
            ->lower()
            ->replaceMatches('/\s+/', ' ');
    }

    /**
     * Mengubah kuantitas dari satuan CSV menjadi satuan dasar.
     *
     * @return array{base_unit: string, quantity: float, factor: int, unit: string, value: float}
     */
    public static function toBaseUnit(float $quantity, string $unit): array
    {
        $unit = strtolower(trim($unit));

        [$baseUnit, $factor] = match ($unit) {
            'kg' => ['g', 1000],
            'liter', 'l' => ['ml', 1000],
            'g' => ['g', 1],
            'ml' => ['ml', 1],
            'pcs' => ['pcs', 1],
            default => throw new InvalidArgumentException(
                "Satuan tidak dikenali: {$unit}"
            ),
        };

        $convertedQuantity = round($quantity * $factor, 3);

        return [
            'base_unit' => $baseUnit,
            'quantity' => $convertedQuantity,
            'factor' => $factor,
            'unit' => $baseUnit,
            'value' => $convertedQuantity,
        ];
    }

    /**
     * Mengubah harga per satuan asal menjadi harga per satuan dasar.
     */
    public static function pricePerBaseUnit(float $price, float $factor): float
    {
        if ($factor <= 0) {
            throw new InvalidArgumentException('Faktor konversi harus lebih besar dari nol.');
        }

        return round($price / $factor, 4);
    }

    /**
     * Mencari nama padanan bahan baku dari daftar alias.
     */
    public static function resolveAlias(string $name, ?array $aliases = null): string
    {
        $normalized = self::normalizeName($name);
        $aliasMap = $aliases ?? config(
            'import.ingredient_aliases',
            config('import.aliases', [])
        );

        return $aliasMap[$normalized] ?? $normalized;
    }
}

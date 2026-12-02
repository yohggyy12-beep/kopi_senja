<?php

namespace Tests\Unit;

use App\Support\Import\CsvValueNormalizer;
use InvalidArgumentException;
use Tests\TestCase;

class CsvValueNormalizerTest extends TestCase
{
    public function test_normalize_name_removes_extra_spaces_and_lowercases(): void
    {
        $this->assertSame(
            'biji kopi arabika',
            CsvValueNormalizer::normalizeName('  Biji  Kopi Arabika  ')
        );
    }

    public function test_to_base_unit_converts_kg_and_liter_and_keeps_base_units(): void
    {
        $kg = CsvValueNormalizer::toBaseUnit(5, 'kg');
        $this->assertSame('g', $kg['base_unit']);
        $this->assertSame(5000.0, $kg['quantity']);
        $this->assertSame(1000, $kg['factor']);

        $liter = CsvValueNormalizer::toBaseUnit(1.5, 'liter');
        $this->assertSame('ml', $liter['base_unit']);
        $this->assertSame(1500.0, $liter['quantity']);

        $gram = CsvValueNormalizer::toBaseUnit(25, 'g');
        $this->assertSame('g', $gram['base_unit']);
        $this->assertSame(25.0, $gram['quantity']);

        $ml = CsvValueNormalizer::toBaseUnit(250, 'ml');
        $this->assertSame('ml', $ml['base_unit']);
        $this->assertSame(250.0, $ml['quantity']);

        $pcs = CsvValueNormalizer::toBaseUnit(3, 'pcs');
        $this->assertSame('pcs', $pcs['base_unit']);
        $this->assertSame(3.0, $pcs['quantity']);
    }

    public function test_price_per_base_unit_uses_conversion_factor(): void
    {
        $this->assertSame(
            180.0,
            CsvValueNormalizer::pricePerBaseUnit(180000, 1000)
        );
    }

    public function test_resolve_alias_maps_known_variation(): void
    {
        $aliases = ['biji kopi arabica' => 'biji kopi arabika'];

        $this->assertSame(
            'biji kopi arabika',
            CsvValueNormalizer::resolveAlias('Biji kopi Arabica', $aliases)
        );
    }

    public function test_unknown_unit_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        CsvValueNormalizer::toBaseUnit(1, 'box');
    }
}

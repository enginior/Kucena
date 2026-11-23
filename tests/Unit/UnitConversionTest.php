<?php

namespace Tests\Unit;

use App\Services\UnitConversionService;
use PHPUnit\Framework\TestCase;

class UnitConversionTest extends TestCase
{
    protected UnitConversionService $units;

    protected function setUp(): void
    {
        parent::setUp();
        $this->units = new UnitConversionService();
    }

    public function test_converts_kg_to_g()
    {
        $this->assertEqualsWithDelta(1500.0, $this->units->convert(1.5, 'kg', 'g'), 0.001);
    }

    public function test_converts_g_to_kg()
    {
        $this->assertEqualsWithDelta(0.25, $this->units->convert(250, 'g', 'kg'), 0.001);
    }

    public function test_converts_l_to_ml()
    {
        $this->assertEqualsWithDelta(5000.0, $this->units->convert(5, 'L', 'ml'), 0.001);
    }

    public function test_converts_tsp_to_ml()
    {
        $this->assertEqualsWithDelta(15.0, $this->units->convert(3, 'tsp', 'ml'), 0.001);
    }

    public function test_converts_tbsp_to_ml()
    {
        $this->assertEqualsWithDelta(30.0, $this->units->convert(2, 'tbsp', 'ml'), 0.001);
    }

    public function test_same_unit_returns_value()
    {
        $this->assertEquals(4.0, $this->units->convert(4, 'pcs', 'pcs'));
    }

    public function test_converts_kg_to_g_via_direct_family()
    {
        $this->assertEqualsWithDelta(2000.0, $this->units->convert(2, 'kg', 'g'), 0.001);
    }

    public function test_rejects_incompatible_conversion_weight_to_volume()
    {
        $this->assertNull($this->units->convert(1, 'kg', 'ml'));
    }

    public function test_rejects_incompatible_conversion_unit_to_mass()
    {
        $this->assertNull($this->units->convert(1, 'kg', 'pcs'));
    }

    public function test_rejects_unknown_units()
    {
        $this->assertNull($this->units->convert(1, 'bundle', 'pcs'));
    }

    public function test_supports_compatible_units()
    {
        $this->assertTrue($this->units->supports('kg', 'g'));
        $this->assertTrue($this->units->supports('L', 'ml'));
        $this->assertTrue($this->units->supports('tbsp', 'tsp'));
    }

    public function test_does_not_support_incompatible_units()
    {
        $this->assertFalse($this->units->supports('kg', 'ml'));
        $this->assertFalse($this->units->supports('pcs', 'g'));
    }
}

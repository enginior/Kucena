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
        $this->assertFalse($this->units->supports('cup', 'g'));
        $this->assertFalse($this->units->supports('oz', 'ml'));
    }

    public function test_converts_cup_to_ml_and_tbsp()
    {
        $this->assertEqualsWithDelta(240.0, $this->units->convert(1, 'cup', 'ml'), 0.001);
        $this->assertEqualsWithDelta(1.0, $this->units->convert(240, 'ml', 'cup'), 0.001);
        $this->assertEqualsWithDelta(16.0, $this->units->convert(1, 'cups', 'tbsp'), 0.001);
    }

    public function test_converts_mg_oz_and_lb_within_weight_family()
    {
        $this->assertEqualsWithDelta(0.5, $this->units->convert(500, 'mg', 'g'), 0.001);
        $this->assertEqualsWithDelta(500.0, $this->units->convert(0.5, 'g', 'mg'), 0.001);
        $this->assertEqualsWithDelta(28.3495, $this->units->convert(1, 'oz', 'g'), 0.001);
        $this->assertEqualsWithDelta(453.5924, $this->units->convert(1, 'lb', 'g'), 0.001);
        $this->assertEqualsWithDelta(0.9072, $this->units->convert(2, 'lbs', 'kg'), 0.001);
    }

    public function test_rejects_density_conversions_for_new_units()
    {
        $this->assertNull($this->units->convert(1, 'cup', 'g'));
        $this->assertNull($this->units->convert(1, 'oz', 'ml'));
    }

    public function test_converts_piece_and_pieces_with_pcs()
    {
        $this->assertEqualsWithDelta(2.0, $this->units->convert(2, 'piece', 'pcs'), 0.001);
        $this->assertEqualsWithDelta(3.0, $this->units->convert(3, 'pieces', 'pcs'), 0.001);
        $this->assertEqualsWithDelta(4.0, $this->units->convert(4, 'pcs', 'piece'), 0.001);
        $this->assertTrue($this->units->supports('piece', 'pcs'));
    }
}

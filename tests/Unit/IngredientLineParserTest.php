<?php

namespace Tests\Unit;

use App\Services\IngredientLineParser;
use PHPUnit\Framework\TestCase;

class IngredientLineParserTest extends TestCase
{
    protected IngredientLineParser $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new IngredientLineParser();
    }

    public function test_parses_quantity_unit_and_name()
    {
        $row = $this->parser->parse('2 kg chicken thighs');

        $this->assertEqualsWithDelta(2.0, $row['quantity'], 0.001);
        $this->assertSame('kg', $row['unit']);
        $this->assertSame('chicken thighs', $row['name']);
    }

    public function test_parses_mixed_numbers()
    {
        $row = $this->parser->parse('1 1/2 cups jasmine rice');

        $this->assertEqualsWithDelta(1.5, $row['quantity'], 0.001);
        $this->assertSame('cup', $row['unit']);
        $this->assertSame('jasmine rice', $row['name']);
    }

    public function test_parses_hyphenated_mixed_numbers()
    {
        $row = $this->parser->parse('1-1/2 cups water');

        $this->assertEqualsWithDelta(1.5, $row['quantity'], 0.001);
        $this->assertSame('cup', $row['unit']);
        $this->assertSame('water', $row['name']);
    }

    public function test_parses_simple_fractions()
    {
        $row = $this->parser->parse('1/2 tsp salt');

        $this->assertEqualsWithDelta(0.5, $row['quantity'], 0.001);
        $this->assertSame('tsp', $row['unit']);
        $this->assertSame('salt', $row['name']);
    }

    public function test_parses_unicode_fractions()
    {
        $row = $this->parser->parse('½ cup milk');

        $this->assertEqualsWithDelta(0.5, $row['quantity'], 0.001);
        $this->assertSame('cup', $row['unit']);
        $this->assertSame('milk', $row['name']);
    }

    public function test_parses_unicode_fraction_attached_to_a_whole_number()
    {
        $row = $this->parser->parse('1½ tbsp sugar');

        $this->assertEqualsWithDelta(1.5, $row['quantity'], 0.001);
        $this->assertSame('tbsp', $row['unit']);
        $this->assertSame('sugar', $row['name']);
    }

    public function test_uses_the_lower_bound_of_a_range()
    {
        $row = $this->parser->parse('2-3 tbsp soy sauce');

        $this->assertEqualsWithDelta(2.0, $row['quantity'], 0.001);
        $this->assertSame('tbsp', $row['unit']);
        $this->assertSame('soy sauce', $row['name']);
    }

    public function test_normalises_plural_units()
    {
        $row = $this->parser->parse('3 cloves garlic');

        $this->assertEqualsWithDelta(3.0, $row['quantity'], 0.001);
        $this->assertSame('cloves', $row['unit']);
        $this->assertSame('garlic', $row['name']);
    }

    public function test_leaves_unknown_units_as_part_of_the_name()
    {
        $row = $this->parser->parse('2 large eggs');

        $this->assertEqualsWithDelta(2.0, $row['quantity'], 0.001);
        $this->assertNull($row['unit']);
        $this->assertSame('large eggs', $row['name']);
    }

    public function test_lines_without_a_quantity_are_kept_whole()
    {
        $row = $this->parser->parse('Salt to taste');

        $this->assertEqualsWithDelta(0.0, $row['quantity'], 0.001);
        $this->assertNull($row['unit']);
        $this->assertSame('Salt to taste', $row['name']);
    }

    public function test_strips_list_markers_and_leading_of()
    {
        $row = $this->parser->parse('- 500 g of pork belly');

        $this->assertEqualsWithDelta(500.0, $row['quantity'], 0.001);
        $this->assertSame('g', $row['unit']);
        $this->assertSame('pork belly', $row['name']);
    }
}

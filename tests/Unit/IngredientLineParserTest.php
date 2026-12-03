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

    public function test_extracts_parenthetical_cut_and_prep_descriptions_into_notes()
    {
        $cabbage = $this->parser->parse('1/2 head cabbage (quartered)');
        $this->assertEqualsWithDelta(0.5, $cabbage['quantity'], 0.001);
        $this->assertSame('head', $cabbage['unit']);
        $this->assertSame('cabbage', $cabbage['name']);
        $this->assertSame('quartered', $cabbage['notes']);

        $potato = $this->parser->parse('2 pieces potato (cubed)');
        $this->assertEqualsWithDelta(2.0, $potato['quantity'], 0.001);
        $this->assertSame('pcs', $potato['unit']);
        $this->assertSame('potato', $potato['name']);
        $this->assertSame('cubed', $potato['notes']);
    }

    public function test_extracts_parenthetical_package_sizes_and_keeps_unit()
    {
        $afterUnit = $this->parser->parse('1 can (8 oz) tomato sauce');
        $this->assertEqualsWithDelta(1.0, $afterUnit['quantity'], 0.001);
        $this->assertSame('can', $afterUnit['unit']);
        $this->assertSame('tomato sauce', $afterUnit['name']);
        $this->assertSame('8 oz', $afterUnit['notes']);

        $beforeUnit = $this->parser->parse('1 (8 oz) can tomato sauce');
        $this->assertEqualsWithDelta(1.0, $beforeUnit['quantity'], 0.001);
        $this->assertSame('can', $beforeUnit['unit']);
        $this->assertSame('tomato sauce', $beforeUnit['name']);
        $this->assertSame('8 oz', $beforeUnit['notes']);
    }

    public function test_extracts_comma_and_unpunctuated_trailing_prep_phrases()
    {
        $onion = $this->parser->parse('1 piece onion, peeled and chopped');
        $this->assertEqualsWithDelta(1.0, $onion['quantity'], 0.001);
        $this->assertSame('pcs', $onion['unit']);
        $this->assertSame('onion', $onion['name']);
        $this->assertSame('peeled and chopped', $onion['notes']);

        $chicken = $this->parser->parse('2 lbs. chicken cut into serving pieces');
        $this->assertEqualsWithDelta(2.0, $chicken['quantity'], 0.001);
        $this->assertSame('lb', $chicken['unit']);
        $this->assertSame('chicken', $chicken['name']);
        $this->assertSame('cut into serving pieces', $chicken['notes']);

        $bokChoy = $this->parser->parse('1 bunch bok choy, cleaned');
        $this->assertEqualsWithDelta(1.0, $bokChoy['quantity'], 0.001);
        $this->assertSame('bundle', $bokChoy['unit']);
        $this->assertSame('bok choy', $bokChoy['name']);
        $this->assertSame('cleaned', $bokChoy['notes']);

        $garlic = $this->parser->parse('3 cloves garlic minced');
        $this->assertEqualsWithDelta(3.0, $garlic['quantity'], 0.001);
        $this->assertSame('cloves', $garlic['unit']);
        $this->assertSame('garlic', $garlic['name']);
        $this->assertSame('minced', $garlic['notes']);
    }

    public function test_preserves_leading_prep_adjectives_in_ingredient_name()
    {
        $pepper = $this->parser->parse('1/2 tsp ground black pepper');

        $this->assertEqualsWithDelta(0.5, $pepper['quantity'], 0.001);
        $this->assertSame('tsp', $pepper['unit']);
        $this->assertSame('ground black pepper', $pepper['name']);
        $this->assertNull($pepper['notes']);
    }
}

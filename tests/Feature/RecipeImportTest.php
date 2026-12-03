<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecipeImportTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_import_form_renders()
    {
        $this->actingAs($this->user)
            ->get(route('recipes.import.create'))
            ->assertOk()
            ->assertSee('Import Recipe from URL');
    }

    public function test_preview_reads_structured_recipe_data()
    {
        Http::fake([
            'https://example.com/adobo' => Http::response($this->recipePage(), 200, ['Content-Type' => 'text/html']),
        ]);

        $this->actingAs($this->user)
            ->post(route('recipes.import.preview'), ['url' => 'https://example.com/adobo'])
            ->assertOk()
            ->assertSee('Chicken Adobo')
            ->assertSee('chicken thighs')
            ->assertSee('soy sauce')
            ->assertSee('Simmer until tender')
            ->assertSee('Serves 4');
    }

    public function test_preview_pages_without_structured_data_return_a_warning()
    {
        Http::fake([
            'https://example.com/plain' => Http::response(
                '<html><head><title>Grandma Stew</title>'
                .'<meta property="og:description" content="A hearty stew">'
                .'</head><body></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
        ]);

        $this->actingAs($this->user)
            ->post(route('recipes.import.preview'), ['url' => 'https://example.com/plain'])
            ->assertOk()
            ->assertSee('Grandma Stew')
            ->assertSee('No structured recipe data was found');
    }

    public function test_preview_rejects_private_network_urls()
    {
        Http::fake();

        $this->actingAs($this->user)
            ->post(route('recipes.import.preview'), ['url' => 'http://127.0.0.1/recipe'])
            ->assertSessionHasErrors('url');

        Http::assertNothingSent();
    }

    public function test_preview_reports_failed_requests()
    {
        Http::fake([
            'https://example.com/gone' => Http::response('', 404),
        ]);

        $this->actingAs($this->user)
            ->post(route('recipes.import.preview'), ['url' => 'https://example.com/gone'])
            ->assertSessionHasErrors('url');
    }

    public function test_preview_rejects_invalid_urls()
    {
        Http::fake();

        $this->actingAs($this->user)
            ->post(route('recipes.import.preview'), ['url' => 'not a url at all'])
            ->assertSessionHasErrors('url');

        Http::assertNothingSent();
    }

    public function test_a_reviewed_import_is_saved_as_a_recipe()
    {
        $this->actingAs($this->user)
            ->post(route('recipes.import.store'), [
                'name' => 'Chicken Adobo',
                'description' => 'A Filipino classic',
                'servings' => 4,
                'instructions' => "Marinate the chicken.\nSimmer until tender.",
                'tags' => 'Filipino, Dinner',
                'ingredients' => [
                    ['name' => 'chicken thighs', 'quantity' => '1', 'unit' => 'kg', 'notes' => ''],
                    ['name' => 'soy sauce', 'quantity' => '2', 'unit' => 'tbsp', 'notes' => ''],
                ],
                'source_url' => 'https://example.com/adobo',
            ])
            ->assertRedirect();

        $recipe = Recipe::first();

        $this->assertNotNull($recipe);
        $this->assertSame('Chicken Adobo', $recipe->name);
        $this->assertSame(['Filipino', 'Dinner'], $recipe->tags);
        $this->assertCount(2, $recipe->recipeIngredients);
        $this->assertSame(1, $recipe->user_id);
        $this->assertFalse($recipe->is_favorite);
    }

    public function test_the_source_image_is_downloaded_and_stored()
    {
        Storage::fake('public');

        Http::fake([
            'https://example.com/adobo.jpg' => Http::response($this->png(), 200, ['Content-Type' => 'image/png']),
        ]);

        $this->actingAs($this->user)
            ->post(route('recipes.import.store'), [
                'name' => 'Chicken Adobo',
                'ingredients' => [
                    ['name' => 'chicken', 'quantity' => '1', 'unit' => 'kg', 'notes' => ''],
                ],
                'source_url' => 'https://example.com/adobo',
                'remote_image_url' => 'https://example.com/adobo.jpg',
                'use_remote_image' => '1',
            ])
            ->assertRedirect();

        $recipe = Recipe::first();

        $this->assertNotNull($recipe->image);
        $this->assertStringEndsWith('.webp', $recipe->image);
        Storage::disk('public')->assertExists($recipe->image);
    }

    public function test_the_source_image_is_skipped_when_unchecked()
    {
        Storage::fake('public');

        Http::fake();

        $this->actingAs($this->user)
            ->post(route('recipes.import.store'), [
                'name' => 'Chicken Adobo',
                'ingredients' => [
                    ['name' => 'chicken', 'quantity' => '1', 'unit' => 'kg', 'notes' => ''],
                ],
                'source_url' => 'https://example.com/adobo',
                'remote_image_url' => 'https://example.com/adobo.jpg',
            ])
            ->assertRedirect();

        $this->assertNull(Recipe::first()->image);

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'adobo.jpg'));
    }

    public function test_a_failed_save_re_renders_the_review_page_with_the_draft()
    {
        $this->actingAs($this->user)
            ->post(route('recipes.import.store'), [
                'name' => '',
                'ingredients' => [
                    ['name' => 'chicken', 'quantity' => '1', 'unit' => 'kg', 'notes' => ''],
                ],
                'source_url' => 'https://example.com/adobo',
            ])
            ->assertOk()
            ->assertSee('This recipe has not been saved yet')
            ->assertSee('chicken');

        $this->assertSame(0, Recipe::count());
    }

    public function test_imported_recipe_separates_prep_notes_for_availability_while_displaying_them()
    {
        $cabbage = \App\Models\Ingredient::create(['name' => 'Cabbage']);
        $potato = \App\Models\Ingredient::create(['name' => 'Potato']);

        \App\Models\InventoryItem::create([
            'user_id' => $this->user->id,
            'ingredient_id' => $cabbage->id,
            'quantity' => 1,
            'unit' => 'head',
        ]);
        \App\Models\InventoryItem::create([
            'user_id' => $this->user->id,
            'ingredient_id' => $potato->id,
            'quantity' => 4,
            'unit' => 'pcs',
        ]);

        $json = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Recipe',
            'name' => 'Pocherong Manok',
            'recipeYield' => '4 servings',
            'recipeIngredient' => [
                '1/2 head cabbage (quartered)',
                '2 pieces potatoes, peeled and cubed',
            ],
            'recipeInstructions' => [
                ['@type' => 'HowToStep', 'text' => 'Simmer everything together.'],
            ],
        ], JSON_UNESCAPED_SLASHES);

        Http::fake([
            'https://example.com/pochero' => Http::response(
                '<html><head><script type="application/ld+json">'.$json.'</script></head><body></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
        ]);

        $preview = $this->actingAs($this->user)
            ->post(route('recipes.import.preview'), ['url' => 'https://example.com/pochero'])
            ->assertOk();

        $draft = $preview->viewData('draft');
        $this->assertSame('cabbage', $draft['ingredients'][0]['name']);
        $this->assertSame('quartered', $draft['ingredients'][0]['notes']);
        $this->assertSame('potatoes', $draft['ingredients'][1]['name']);
        $this->assertSame('peeled and cubed', $draft['ingredients'][1]['notes']);

        $this->actingAs($this->user)
            ->post(route('recipes.import.store'), [
                'name' => $draft['name'],
                'servings' => $draft['servings'],
                'instructions' => implode("\n", $draft['instructions']),
                'ingredients' => $draft['ingredients'],
                'source_url' => $draft['source_url'],
            ])
            ->assertRedirect();

        $recipe = Recipe::where('name', 'Pocherong Manok')->firstOrFail();
        $this->assertSame(2, \App\Models\Ingredient::count());

        $this->actingAs($this->user)
            ->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertSee('Cabbage')
            ->assertSee('quartered')
            ->assertSee('Potato')
            ->assertSee('peeled and cubed')
            ->assertViewHas('availability', fn (array $a) => $a['total'] === 2 && $a['available_count'] === 2);
    }

    /**
     * A minimal recipe page with schema.org JSON-LD.
     */
    protected function recipePage(): string
    {
        $json = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Recipe',
            'name' => 'Chicken Adobo',
            'description' => 'A Filipino classic',
            'recipeYield' => '4 servings',
            'keywords' => 'Filipino, Dinner',
            'image' => 'https://example.com/adobo.jpg',
            'recipeIngredient' => [
                '1 kg chicken thighs',
                '2 tbsp soy sauce',
                '3 cloves garlic',
            ],
            'recipeInstructions' => [
                ['@type' => 'HowToStep', 'text' => 'Marinate the chicken.'],
                ['@type' => 'HowToStep', 'text' => 'Simmer until tender.'],
            ],
        ], JSON_UNESCAPED_SLASHES);

        return '<html><head><script type="application/ld+json">'.$json.'</script></head><body></body></html>';
    }

    /**
     * Encode a tiny PNG for the fake image response.
     */
    protected function png(): string
    {
        $image = imagecreatetruecolor(80, 60);
        ob_start();
        imagepng($image);
        $data = (string) ob_get_clean();

        return $data;
    }
}

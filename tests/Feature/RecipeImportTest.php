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

    public function test_import_service_extracts_source_name_with_fallbacks()
    {
        $importer = app(\App\Services\RecipeImportService::class);

        $withOgSite = '<html><head><meta property="og:site_name" content="Panlasang Pinoy">'
            .'<script type="application/ld+json">'
            .json_encode(['@type' => 'Recipe', 'name' => 'Adobo', 'publisher' => ['@type' => 'Organization', 'name' => 'Publisher Org']])
            .'</script></head><body></body></html>';

        $this->assertSame(
            'Panlasang Pinoy',
            $importer->parse($withOgSite, 'https://www.panlasangpinoy.com/adobo')['source_name'],
        );

        $withPublisher = '<html><head><script type="application/ld+json">'
            .json_encode(['@type' => 'Recipe', 'name' => 'Sinigang', 'publisher' => ['@type' => 'Organization', 'name' => 'Knorr Kitchen']])
            .'</script></head><body></body></html>';

        $this->assertSame(
            'Knorr Kitchen',
            $importer->parse($withPublisher, 'https://www.knorr.com/ph/r/sinigang')['source_name'],
        );

        $hostFallback = '<html><head><script type="application/ld+json">'
            .json_encode(['@type' => 'Recipe', 'name' => 'Tinola'])
            .'</script></head><body></body></html>';

        $this->assertSame(
            'kawalingpinoy.com',
            $importer->parse($hostFallback, 'https://www.kawalingpinoy.com/tinola')['source_name'],
        );
    }

    public function test_import_preview_warns_when_a_recipe_with_the_same_name_already_exists()
    {
        Recipe::create([
            'user_id' => $this->user->id,
            'name' => 'Chicken Adobo',
            'source_name' => 'Panlasang Pinoy',
        ]);

        Http::fake([
            'https://example.com/adobo' => Http::response($this->recipePage(), 200, ['Content-Type' => 'text/html']),
        ]);

        $this->actingAs($this->user)
            ->post(route('recipes.import.preview'), ['url' => 'https://example.com/adobo'])
            ->assertOk()
            ->assertSee('You already have 1 recipe named "Chicken Adobo".', false)
            ->assertSee('Panlasang Pinoy');
    }

    public function test_imported_recipe_persists_source_name_and_source_url()
    {
        $this->actingAs($this->user)
            ->post(route('recipes.import.store'), [
                'name' => 'Sinigang na Baboy',
                'source_name' => 'Knorr PH',
                'source_url' => 'https://www.knorr.com/ph/r/sinigang-na-baboy.html/214408',
                'ingredients' => [
                    ['name' => 'Pork', 'quantity' => '1', 'unit' => 'kg', 'notes' => ''],
                ],
            ])
            ->assertRedirect();

        $recipe = Recipe::where('name', 'Sinigang na Baboy')->firstOrFail();

        $this->assertSame('Knorr PH', $recipe->source_name);
        $this->assertSame('https://www.knorr.com/ph/r/sinigang-na-baboy.html/214408', $recipe->source_url);
    }

    public function test_preview_parses_pasted_html_with_explicit_source_url()
    {
        Http::fake();

        $json = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Recipe',
            'name' => 'Sinigang na Baboy',
            'recipeYield' => '6 servings',
            'recipeIngredient' => [
                '1 kg pork belly',
                '1 pack sinigang mix',
            ],
            'recipeInstructions' => [
                ['@type' => 'HowToStep', 'text' => 'Boil pork until tender.'],
            ],
        ], JSON_UNESCAPED_SLASHES);

        $html = '<html><head><meta property="og:site_name" content="Knorr PH">'
            .'<script type="application/ld+json">'.$json.'</script></head><body></body></html>';

        $this->actingAs($this->user)
            ->post(route('recipes.import.preview'), [
                'mode' => 'html',
                'source_url' => 'https://www.knorr.com/ph/r/sinigang-na-baboy.html/214408',
                'html' => $html,
            ])
            ->assertOk()
            ->assertSee('Sinigang na Baboy')
            ->assertSee('Knorr PH')
            ->assertSee('https://www.knorr.com/ph/r/sinigang-na-baboy.html/214408')
            ->assertSee('pork belly')
            ->assertSee('Boil pork until tender.');

        Http::assertNothingSent();
    }

    public function test_preview_pasted_html_detects_canonical_url_when_source_url_is_omitted()
    {
        Http::fake();

        $json = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Recipe',
            'name' => 'Sinigang na Baboy',
            'recipeIngredient' => ['1 kg pork'],
        ], JSON_UNESCAPED_SLASHES);

        $html = '<html><head>'
            .'<link rel="canonical" href="https://www.knorr.com/ph/r/sinigang-na-baboy.html/214408">'
            .'<script type="application/ld+json">'.$json.'</script>'
            .'</head><body></body></html>';

        $response = $this->actingAs($this->user)
            ->post(route('recipes.import.preview'), [
                'mode' => 'html',
                'html' => $html,
            ])
            ->assertOk();

        $draft = $response->viewData('draft');
        $this->assertSame('https://www.knorr.com/ph/r/sinigang-na-baboy.html/214408', $draft['source_url']);
        $this->assertSame('knorr.com', $draft['source_name']);
    }

    public function test_preview_pasted_html_rejects_oversized_payload()
    {
        Http::fake();

        $oversized = str_repeat('a', \App\Services\RecipeImportService::MAX_BYTES + 1);

        $this->actingAs($this->user)
            ->from(route('recipes.import.create'))
            ->post(route('recipes.import.preview'), [
                'mode' => 'html',
                'html' => $oversized,
            ])
            ->assertRedirect(route('recipes.import.create'))
            ->assertSessionHasErrors('html');

        Http::assertNothingSent();
    }

    public function test_preview_403_response_suggests_paste_html_fallback()
    {
        Http::fake([
            'https://www.knorr.com/ph/r/sinigang-na-baboy.html/214408' => Http::response('', 403),
        ]);

        $response = $this->actingAs($this->user)
            ->from(route('recipes.import.create'))
            ->post(route('recipes.import.preview'), [
                'url' => 'https://www.knorr.com/ph/r/sinigang-na-baboy.html/214408',
            ])
            ->assertRedirect(route('recipes.import.create'))
            ->assertSessionHasErrors('url');

        $errors = session('errors');
        $this->assertStringContainsString('Paste Page HTML', (string) $errors->first('url'));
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

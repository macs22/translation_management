<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TranslationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_translation(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $payload = [
            'key' => 'homepage.title',
            'locale' => 'en',
            'value' => 'Welcome',
            'tags' => ['web', 'mobile'],
        ];

        $response = $this->postJson('/api/translations', $payload);

        $response->assertCreated()
            ->assertJsonFragment([
                'key' => 'homepage.title',
                'locale' => 'en',
                'value' => 'Welcome',
            ]);

        $this->assertDatabaseHas('translations', [
            'key' => 'homepage.title',
            'locale' => 'en',
        ]);

        $this->assertDatabaseHas('tags', ['name' => 'web']);
        $this->assertDatabaseHas('tags', ['name' => 'mobile']);
    }

    public function test_can_filter_translations(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $web = Tag::create(['name' => 'web']);
        $mobile = Tag::create(['name' => 'mobile']);

        $match = Translation::factory()->create([
            'key' => 'homepage.title',
            'locale' => 'en',
            'value' => 'Welcome home',
        ]);
        $match->tags()->sync([$web->id]);

        $other = Translation::factory()->create([
            'key' => 'homepage.subtitle',
            'locale' => 'fr',
            'value' => 'Bienvenue',
        ]);
        $other->tags()->sync([$mobile->id]);

        $response = $this->getJson('/api/translations?locale=en&tag=web&search=Welcome');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['id' => $match->id]);
    }

    public function test_export_returns_flat_json(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Translation::factory()->create([
            'key' => 'homepage.title',
            'locale' => 'en',
            'value' => 'Welcome',
        ]);

        Translation::factory()->create([
            'key' => 'button.save',
            'locale' => 'en',
            'value' => 'Save',
        ]);

        Translation::factory()->create([
            'key' => 'homepage.title',
            'locale' => 'fr',
            'value' => 'Bienvenue',
        ]);

        $response = $this->getJson('/api/translations/export?locale=en');

        $response->assertOk()
            ->assertJson([
                'button.save' => 'Save',
                'homepage.title' => 'Welcome',
            ])
            ->assertJsonMissing(['homepage.title' => 'Bienvenue']);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_set_preferences()
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->putJson('/api/v1/me/preferences', [
                'sources' => ['bbc', 'newsapi'],
                'categories' => ['tech', 'science'],
            ]);

        $response->assertStatus(200);

        $this->assertEquals(
            ['bbc', 'newsapi'],
            $user->preference->fresh()->sources
        );
    }

    public function test_feed_uses_preferences()
    {
        $user = User::factory()->create();
        $pref = $user->preference()->create([
            'sources' => ['bbc'],
        ]);
        $token = $user->createToken('test')->plainTextToken;

        Article::factory()->create(['source' => 'bbc', 'title' => 'BBC News']);
        Article::factory()->create(['source' => 'guardian', 'title' => 'Guardian News']);

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->getJson('/api/v1/me/feed');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.source', 'bbc');
    }

    public function test_feed_can_be_filtered_further()
    {
        $user = User::factory()->create();
        $pref = $user->preference()->create([
            'sources' => ['bbc'],
        ]);
        $token = $user->createToken('test')->plainTextToken;

        Article::factory()->create(['source' => 'bbc', 'category' => 'tech']);
        Article::factory()->create(['source' => 'bbc', 'category' => 'sport']);

        $response = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->getJson('/api/v1/me/feed?category=tech');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.category', 'tech');
    }
}

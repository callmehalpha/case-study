<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class ArticleTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_articles()
    {
        Article::factory()->count(15)->create();

        $response = $this->getJson('/api/v1/articles');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Articles retrieved successfully',
            ])
            ->assertJsonStructure([
                'data' => [
                    'data' => [
                        '*' => [
                            'id', 'source', 'title', 'description', 'url', 'published_at'
                        ]
                    ],
                    'links',
                    'meta' => ['current_page', 'last_page']
                ]
            ]);
    }

    public function test_can_search_articles()
    {
        Article::factory()->create(['title' => 'Special Keyword']);
        Article::factory()->create(['title' => 'Other Title']);

        $response = $this->getJson('/api/v1/articles?q=Special');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.title', 'Special Keyword');
    }

    public function test_can_filter_by_source()
    {
        Article::factory()->create(['source' => 'bbc']);
        Article::factory()->create(['source' => 'newsapi']);

        $response = $this->getJson('/api/v1/articles?source=bbc');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.source', 'bbc');
    }

    public function test_can_filter_by_date_range()
    {
        Article::factory()->create(['published_at' => '2025-01-01']);
        Article::factory()->create(['published_at' => '2025-02-01']);
        Article::factory()->create(['published_at' => '2025-03-01']);

        $response = $this->getJson('/api/v1/articles?from=2025-01-15&to=2025-02-15');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.published_at', '2025-02-01T00:00:00.000000Z');
    }
}

<?php

namespace Tests\Unit;

use App\News\Clients\BbcClient;
use App\News\Clients\GuardianClient;
use App\News\Clients\NewsApiClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NewsClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.newsapi.key' => 'test-key']);
        config(['services.guardian.key' => 'test-key']);
        config(['services.bbc.base_url' => 'https://bbc-news-api.vercel.app']);
    }

    public function test_newsapi_client_returns_dto()
    {
        Http::fake([
            'newsapi.org/*' => Http::response([
                'articles' => [
                    [
                        'url' => 'https://example.com/story',
                        'title' => 'Test Story',
                        'description' => 'Test Desc',
                        'content' => 'Test Content',
                        'urlToImage' => 'img.jpg',
                        'author' => 'Author',
                        'publishedAt' => '2025-01-01T12:00:00Z',
                    ]
                ]
            ], 200),
        ]);

        $client = new NewsApiClient();
        $articles = $client->fetchLatest();

        $this->assertCount(1, $articles);
        $this->assertEquals('newsapi', $articles[0]->source);
        $this->assertEquals('Test Story', $articles[0]->title);
    }

    public function test_guardian_client_returns_dto()
    {
        Http::fake([
            'content.guardianapis.com/*' => Http::response([
                'response' => [
                    'results' => [
                        [
                            'id' => 'tech/story',
                            'webUrl' => 'https://guardian.com/story',
                            'webTitle' => 'Guardian Story',
                            'sectionName' => 'Tech',
                            'webPublicationDate' => '2025-01-01T12:00:00Z',
                            'fields' => ['thumbnail' => 'img.jpg', 'bodyText' => 'content'],
                        ]
                    ]
                ]
            ], 200),
        ]);

        $client = new GuardianClient();
        $articles = $client->fetchLatest();

        $this->assertCount(1, $articles);
        $this->assertEquals('guardian', $articles[0]->source);
        $this->assertEquals('Tech', $articles[0]->category);
    }

    public function test_bbc_client_returns_dto()
    {
        Http::fake([
            '*bbc-news-api*' => Http::response([
                'latest' => [
                    [
                        'title' => 'BBC Story',
                        'summary' => 'Summary',
                        'news_link' => 'https://bbc.com/story',
                        'image_link' => 'img.jpg',
                    ]
                ]
            ], 200),
        ]);

        $client = new BbcClient();
        $articles = $client->fetchLatest();

        $this->assertCount(1, $articles);
        $this->assertEquals('bbc', $articles[0]->source);
        $this->assertEquals('BBC Story', $articles[0]->title);
    }
}

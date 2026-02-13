<?php

namespace App\News\Clients;

use App\News\Contracts\NewsSourceClient;
use App\News\DTO\ExternalArticleDTO;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NewsApiClient implements NewsSourceClient
{
    protected string $baseUrl = 'https://newsapi.org/v2';
    protected string $apiKey;

    public function __construct()
    {
        $this->apiKey = (string) config('services.newsapi.key');
    }

    public function fetchLatest(?Carbon $since = null, int $page = 1, int $pageSize = 20): array
    {
        $response = Http::timeout(10)
            ->retry(2, 200)
            ->get("{$this->baseUrl}/top-headlines", [
                'apiKey' => $this->apiKey,
                'country' => 'us',
                'page' => $page,
                'pageSize' => $pageSize,
            ]);

        if ($response->failed()) {
            Log::error('NewsAPI fetch failed', ['status' => $response->status(), 'body' => $response->body()]);
            return [];
        }

        $data = $response->json();
        $articles = $data['articles'] ?? [];

        return array_map(function ($article) {
            $publishedAt = isset($article['publishedAt']) ? Carbon::parse($article['publishedAt']) : null;
            
            $externalId = $article['url'] ?? null;
            if ($externalId) {
                 $externalId = md5($externalId);
            }

            return new ExternalArticleDTO(
                source: 'newsapi',
                externalId: $externalId,
                url: $article['url'] ?? '',
                title: $article['title'] ?? 'No Title',
                description: $article['description'],
                content: $article['content'],
                imageUrl: $article['urlToImage'],
                author: $article['author'],
                category: null,
                publishedAt: $publishedAt,
            );
        }, $articles);
    }
}

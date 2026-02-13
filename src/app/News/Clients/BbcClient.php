<?php

namespace App\News\Clients;

use App\News\Contracts\NewsSourceClient;
use App\News\DTO\ExternalArticleDTO;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BbcClient implements NewsSourceClient
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.bbc.base_url', 'https://bbc-news-api.vercel.app');
    }

    public function fetchLatest(?Carbon $since = null, int $page = 1, int $pageSize = 20): array
    {

        $response = Http::timeout(10)
            ->retry(2, 200)
            ->get("{$this->baseUrl}/news", [
                'lang' => 'english'
            ]);

        if ($response->failed()) {
            Log::error('BBC fetch failed', ['status' => $response->status(), 'body' => $response->body()]);
            return [];
        }

        $data = $response->json();
        
        $articles = [];
        
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                foreach ($value as $item) {
                     if (isset($item['title'], $item['news_link'])) {
                         $articles[] = $item;
                     }
                }
            }
        }

        return array_map(function ($article) {
             
             $url = $article['news_link'] ?? $article['link'] ?? '';
             $title = $article['title'] ?? 'No Title';
             $summary = $article['summary'] ?? $article['description'] ?? null;
             $image = $article['image_link'] ?? $article['image'] ?? null;
             
             $externalId = $url ? md5($url) : null;
             
             return new ExternalArticleDTO(
                source: 'bbc',
                externalId: $externalId,
                url: $url,
                title: $title,
                description: $summary,
                content: null,
                imageUrl: $image,
                author: 'BBC News',
                category: null,
                publishedAt: null,
            );
        }, $articles);
    }
}

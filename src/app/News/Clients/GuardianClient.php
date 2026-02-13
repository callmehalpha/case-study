<?php

namespace App\News\Clients;

use App\News\Contracts\NewsSourceClient;
use App\News\DTO\ExternalArticleDTO;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GuardianClient implements NewsSourceClient
{
    protected string $baseUrl = 'https://content.guardianapis.com/search';
    protected string $apiKey;

    public function __construct()
    {
        $this->apiKey = (string) config('services.guardian.key');
    }

    public function fetchLatest(?Carbon $since = null, int $page = 1, int $pageSize = 20): array
    {
        $params = [
            'api-key' => $this->apiKey,
            'page' => $page,
            'page-size' => $pageSize,
            'show-fields' => 'thumbnail,bodyText,byline',
            'order-by' => 'newest',
        ];

        if ($since) {
            $params['from-date'] = $since->format('Y-m-d');
        }

        $response = Http::timeout(10)
            ->retry(2, 200)
            ->get($this->baseUrl, $params);

        if ($response->failed()) {
            Log::error('GuardianAPI fetch failed', ['status' => $response->status(), 'body' => $response->body()]);
            return [];
        }

        $data = $response->json();
        $articles = $data['response']['results'] ?? [];

        return array_map(function ($article) {
            $publishedAt = isset($article['webPublicationDate']) ? Carbon::parse($article['webPublicationDate']) : null;
            $externalId = $article['id'] ?? null;
            $fields = $article['fields'] ?? [];

            return new ExternalArticleDTO(
                source: 'guardian',
                externalId: $externalId,
                url: $article['webUrl'] ?? '',
                title: $article['webTitle'] ?? 'No Title',
                description: null, 
                content: $fields['bodyText'] ?? null,
                imageUrl: $fields['thumbnail'] ?? null,
                author: $fields['byline'] ?? null,
                category: $article['sectionName'] ?? null,
                publishedAt: $publishedAt,
            );
        }, $articles);
    }
}

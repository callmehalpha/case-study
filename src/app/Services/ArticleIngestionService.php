<?php

namespace App\Services;

use App\Models\Article;
use App\News\Contracts\NewsSourceClient;
use App\News\DTO\ExternalArticleDTO;
use Illuminate\Support\Facades\Log;

class ArticleIngestionService
{
    public function ingest(string $sourceName, NewsSourceClient $client, $since = null)
    {
        Log::info("Starting ingestion for source: {$sourceName}");

        try {
            $articles = $client->fetchLatest($since);
            $count = 0;
            $updated = 0;
            $created = 0;
            $failed = 0;

            foreach ($articles as $dto) {
                try {
                    $this->upsertArticle($dto);
                    $count++;
                } catch (\Exception $e) {
                    Log::error("Failed to upsert article from {$sourceName}: " . $e->getMessage(), ['url' => $dto->url]);
                    $failed++;
                }
            }

            Log::info("Finished ingestion for {$sourceName}. Processed: {$count}, Failed: {$failed}");
        } catch (\Exception $e) {
            Log::error("Ingestion failed for {$sourceName}: " . $e->getMessage());
        }
    }

    protected function upsertArticle(ExternalArticleDTO $dto)
    {
        $payload = $dto->toArray();
        $payload['fetched_at'] = now();

        $article = null;

        // Find by external_id first
        if ($dto->externalId) {
            $existing = Article::where('source', $dto->source)
                ->where('external_id', $dto->externalId)
                ->first();
            
            if ($existing) {
                $existing->update($payload);
                return;
            }
        }

        // If id not found, try to find by URL
        $existingByUrl = Article::where('url', $dto->url)->first();

        if ($existingByUrl) {
            $existingByUrl->update($payload);
            return;
        }

        // Create new
        Article::create($payload);
    }
}

<?php

namespace App\Jobs;

use App\News\Clients\BbcClient;
use App\News\Clients\GuardianClient;
use App\News\Clients\NewsApiClient;
use App\Services\ArticleIngestionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class SyncNewsSourceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $source,
        public ?Carbon $since
    ) {}

    /**
     * Execute the job.
     */
    public function handle(ArticleIngestionService $service): void
    {
        Log::info("Processing sync for source: {$this->source}");

        $client = match ($this->source) {
            'newsapi' => new NewsApiClient(),
            'guardian' => new GuardianClient(),
            'bbc' => new BbcClient(),
            default => null,
        };

        if (!$client) {
            Log::error("Unknown source: {$this->source}");
            return;
        }

        $service->ingest($this->source, $client, $this->since);
    }
}

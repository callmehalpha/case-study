<?php

namespace App\News\Contracts;

use Illuminate\Support\Carbon;

interface NewsSourceClient
{
    /**
     * Fetch latest articles.
     * 
     * @param Carbon|null $since
     * @param int $page
     * @param int $pageSize
     * @return array<\App\News\DTO\ExternalArticleDTO>
     */
    public function fetchLatest(?Carbon $since = null, int $page = 1, int $pageSize = 20): array;
}

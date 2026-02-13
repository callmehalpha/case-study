<?php

namespace App\News\DTO;

use Illuminate\Support\Carbon;

class ExternalArticleDTO
{
    public function __construct(
        public string $source,
        public ?string $externalId,
        public string $url,
        public string $title,
        public ?string $description,
        public ?string $content,
        public ?string $imageUrl,
        public ?string $author,
        public ?string $category, // normalized
        public ?Carbon $publishedAt,
    ) {}

    public function toArray(): array
    {
        return [
            'source' => $this->source,
            'external_id' => $this->externalId,
            'url' => $this->url,
            'title' => $this->title,
            'description' => $this->description,
            'content' => $this->content,
            'image_url' => $this->imageUrl,
            'author' => $this->author,
            'category' => $this->category,
            'published_at' => $this->publishedAt,
            'fetched_at' => now(),
        ];
    }
}

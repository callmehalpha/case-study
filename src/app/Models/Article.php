<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    use HasFactory;

    protected $fillable = [
        'source',
        'external_id',
        'url',
        'title',
        'description',
        'content',
        'image_url',
        'author',
        'category',
        'published_at',
        'fetched_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'fetched_at' => 'datetime',
    ];

    public function scopeSearch(Builder $query, string $term): void
    {
        $query->where(function ($q) use ($term) {
            $q->where('title', 'ilike', "%{$term}%")
              ->orWhere('description', 'ilike', "%{$term}%")
              ->orWhere('content', 'ilike', "%{$term}%");
        });
    }

    public function scopeSources(Builder $query, array $sources): void
    {
        $query->whereIn('source', $sources);
    }

    public function scopeCategory(Builder $query, string $category): void
    {
        $query->where('category', 'ilike', $category);
    }

    public function scopeAuthor(Builder $query, string $author): void
    {
        $query->where('author', 'ilike', "%{$author}%");
    }

    public function scopePublishedBetween(Builder $query, $from, $to): void
    {
        if ($from) {
            $query->where('published_at', '>=', $from);
        }
        if ($to) {
            $query->where('published_at', '<=', $to);
        }
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ArticleIndexRequest;
use App\Http\Resources\ArticleResource;
use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Traits\ResponseTrait;

class ArticleController extends Controller
{
    use ResponseTrait;

    public function index(ArticleIndexRequest $request)
    {
        $query = Article::query();

        $this->applyFilters($query, $request);

        $sort = $request->input('sort', 'published_at');
        $direction = $request->input('direction', 'desc') ?: 'desc';

        if ($sort === 'relevance' && !$request->filled('q')) {
             $sort = 'published_at';
        }
        
        $query->orderBy($sort === 'relevance' ? 'published_at' : $sort, $direction);

        $articles = $query->paginate($request->get('per_page', 20));
        $data = ArticleResource::collection($articles)->response()->getData(true);

        return $this->successResponse('Articles retrieved successfully', $data);
    }

    public function show($id)
    {
        $article = Article::findOrFail($id);
        return $this->successResponse('Article retrieved successfully', new ArticleResource($article));
    }

    public function feed(ArticleIndexRequest $request)
    {
        $user = $request->user();
        $query = Article::query();

        if ($user && $user->preference) {
            $preferences = $user->preference;
            
            if (!empty($preferences->sources) && is_array($preferences->sources)) {
                $query->whereIn('source', $preferences->sources);
            }

            if (!empty($preferences->categories) && is_array($preferences->categories)) {
                $query->whereIn('category', $preferences->categories);
            }

            if (!empty($preferences->authors) && is_array($preferences->authors)) {
                $query->whereIn('author', $preferences->authors);
            }
        }

        $this->applyFilters($query, $request);

        $sort = $request->input('sort', 'published_at');
        $direction = $request->input('direction', 'desc') ?: 'desc';

        if ($sort === 'relevance' && !$request->filled('q')) {
             $sort = 'published_at';
        }

        $query->orderBy($sort === 'relevance' ? 'published_at' : $sort, $direction);

        $articles = $query->paginate($request->get('per_page', 20));
        $data = ArticleResource::collection($articles)->response()->getData(true);

        return $this->successResponse('Feed retrieved successfully', $data);
    }

    protected function applyFilters($query, ArticleIndexRequest $request)
    {
        if ($request->filled('q')) {
            $query->search($request->input('q'));
        }

        if ($request->filled('source')) {
            $sources = explode(',', $request->input('source'));
            $query->whereIn('source', $sources);
        }

        if ($request->filled('category')) {
            $query->category($request->input('category'));
        }

        if ($request->filled('author')) {
            $query->author($request->input('author'));
        }

        if ($request->filled('from') || $request->filled('to')) {
            $from = $request->input('from');
            $to = $request->input('to');
            if ($from && $to) {
                $query->whereBetween('published_at', [$from, $to]);
            } elseif ($from) {
                $query->where('published_at', '>=', $from);
            } elseif ($to) {
                $query->where('published_at', '<=', $to);
            }
        }
    }
}

# News Aggregator API

A Laravel API backend that aggregates news from NewsAPI, The Guardian, and BBC News.

## Prerequisites

- Docker and Docker Compose

## Setup

1. **Environment Configuration**

   Copy the example environment file:
   ```bash
   cp src/.env.example src/.env
   ```

   Update `src/.env` with your API keys:
   ```ini
   NEWSAPI_KEY=your_newsapi_key
   GUARDIAN_KEY=your_guardian_key
   # BBC_API_BASE_URL is optional, defaults to https://bbc-news-api.vercel.app
   ```

2. **Start Docker**

   I have provided a `compose.yaml` file. Start the containers:
   ```bash
   docker compose up -d
   ```

3. **Install Dependencies**

   If needed (already handled if reusing existing volume), run composer install:
   ```bash
   docker compose exec php-fpm composer install
   ```
   
   Ensure migrations are run:
   ```bash
   docker compose exec php-fpm php artisan migrate
   ```

## Usage

### Syncing News

Manually sync news from all sources:
```bash
docker compose exec php-fpm php artisan news:sync
```

Sync strictly one source:
```bash
docker compose exec php-fpm php artisan news:sync --source=guardian
```

Sync from a specific date (if supported by client):
```bash
docker compose exec php-fpm php artisan news:sync --since="2025-01-01"
```

### Scheduler

The scheduler is configured to run `news:sync` hourly. To run the scheduler worker locally:
```bash
docker compose exec php-fpm php artisan schedule:work
```

### Queue Monitoring (Horizon)

This project uses Laravel Horizon to monitor queues.
- Dashboard URL: `http://localhost:8099/horizon`
- Horizon is running as a separate service in Docker (`horizon`).
- Queues are processed via Redis.

### Testing

Run the test suite (requires Docker):
```bash
docker compose exec php-fpm php artisan test
```

## API Endpoints

Base URL: `http://localhost:8099/api/v1` (Port depends on your `compose.yaml`, default mapped to host)

### Public

- **GET /articles**: List articles.
  - Params: `page`, `per_page`, `q` (keyword), `source` (comma-separated), `category`, `author`, `from` (date), `to` (date), `sort` (`published_at`|`relevance`).
- **GET /articles/{id}**: Get single article.

### Authentication

- **POST /auth/register**: `{ "name": "...", "email": "...", "password": "...", "password_confirmation": "..." }`
- **POST /auth/login**: `{ "email": "...", "password": "..." }`
- **POST /auth/logout**: Header `Authorization: Bearer <token>`

### User Preferences (Authenticated)

- **GET /me/preferences**: Get saved preferences.
- **PUT /me/preferences**: Update preferences.
  - Body: `{ "sources": ["bbc","guardian"], "categories": ["tech"], "authors": [] }`
- **GET /me/feed**: Personalized feed based on preferences + any additional query filters.

## Design & Architecture

- **Clean Architecture**: Services (`ArticleIngestionService`), DTOs (`ExternalArticleDTO`), Contracts (`NewsSourceClient`).
- **Adapter Pattern**: Each news source has its own client implementation (`NewsApiClient`, `GuardianClient`, `BbcClient`).
- **Commands & Jobs**: Syncing is handled via `NewsSyncCommand` dispatching `SyncNewsSourceJob` for scalability.
- **Sanctum Auth**: Simple token-based authentication.
- **Queue Monitoring**: Laravel Horizon.
- **Standardized Response**: All articles are normalized to a common schema.

## Notes & TODOs

- BBC API is unofficial; `BbcClient` is implemented based on scraped API structure.
- NewsAPI `top-headlines` is used for syncing default news.
- Rate limiting is handled via basic `retry` middleware in HTTP client, but production apps should respect specific headers.
- Duplicate checked by `external_id` (if available) or `url`.


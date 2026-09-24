---
name: sharpapi-seo-generate-tags
description: "Generate SEO meta tags (title, description, keywords, Open Graph, Twitter Card) from page content via SharpAPI (sharpapi/laravel-seo-generate-tags). Use when filling meta_title/meta_description/meta_keywords or og:/twitter: tags with AI, or when code touches SeoGenerateTagsService, generateSeoTags(), fetchResults() or config/sharpapi-seo-generate-tags.php."
---

# SharpAPI SEO Generate Tags (`sharpapi/laravel-seo-generate-tags`)

Generates SEO meta tags (title, description, keywords, Open Graph, Twitter Card) from page content. The package is a thin Laravel wrapper around `sharpapi/php-core`: one service class (`SharpAPI\SeoGenerateTags\SeoGenerateTagsService`), one config file, no facade and no container binding. Requires `sharpapi/php-core` ≥ 1.4.1 (pulled in by v1.1.0 of this package).

## When to use this skill

- Generating SEO meta tags, meta titles, meta descriptions, keywords or Open Graph / Twitter Card tags with AI.
- Back-filling empty `meta_title` / `meta_description` / `meta_keywords` columns on posts, tags or pages.
- Writing or reviewing code that calls `SeoGenerateTagsService::generateSeoTags()` or `fetchResults()`, or reads `config('sharpapi-seo-generate-tags.*')`.
- Moving a SharpAPI call out of a web request into a queued job, or writing tests around it.

## Install / wiring checklist

1. `composer require sharpapi/laravel-seo-generate-tags`. `SharpAPI\SeoGenerateTags\SeoGenerateTagsProvider` is auto-discovered; it only merges and publishes config.
2. Set `SHARP_API_KEY` in `.env`. The service constructor throws `InvalidArgumentException` when the key is empty, so resolving the service without a key fails at once (in tests too).
3. Optional: `php artisan vendor:publish --tag=sharpapi-seo-generate-tags` copies `config/sharpapi-seo-generate-tags.php`. Only publish it if you need per-package overrides; the env keys below already work without it.
4. Get the service by type-hinting `SeoGenerateTagsService` (constructor or `handle()` injection) or `app(SeoGenerateTagsService::class)`. `new SeoGenerateTagsService()` works too (no constructor args) but tests can't swap it with `$this->mock()`.

## API & config reference

### Config: `config/sharpapi-seo-generate-tags.php`

| Key | Env | Default | Effect |
|---|---|---|---|
| `api_key` | `SHARP_API_KEY` | none | Required. |
| `base_url` | `SHARP_API_BASE_URL` | `https://sharpapi.com/api/v1` | API base URL. |
| `api_job_status_polling_wait` | `SHARP_API_JOB_STATUS_POLLING_WAIT` | `180` | Seconds `fetchResults()` keeps polling before it throws `ApiException`. |
| `api_job_status_polling_interval` | `SHARP_API_JOB_STATUS_POLLING_INTERVAL` | `10` | Seconds between status checks when the API sends no `Retry-After` header, or always when the next key is `true`. |
| `api_job_status_use_polling_interval` | `SHARP_API_JOB_STATUS_USE_POLLING_INTERVAL` | `false` | `true` ignores `Retry-After` and polls every `api_job_status_polling_interval` seconds. Applied since v1.1.0; older versions ignored it. |

The other `sharpapi/laravel-*` wrappers read the same `SHARP_API_*` env keys, so one `.env` block configures all of them. The service also inherits the php-core setters (`setApiJobStatusPollingWait()`, `setApiJobStatusPollingInterval()`, `setUseCustomInterval()`) for per-instance overrides.

### Submit: `generateSeoTags()`

```php
public function generateSeoTags(
    string $text,
    ?string $language = null,
    ?string $voiceTone = null
): string
```

| Parameter | Type | Default | Meaning |
|---|---|---|---|
| `$text` | `string` | (required) | The page content. Include the title, intro/body, author, canonical URL and image URLs as labelled lines ("Title: ...", "Page Image URL: ...") so the URL and image tags get filled. Sent as `content`. |
| `$language` | `?string` | `null` | Language of the generated tags as a full English name ("English", "Chinese"), not an ISO code. If your app has a locale enum, pass its human label, not its value. |
| `$voiceTone` | `?string` | `null` | Free-text tone for the generated copy, e.g. "Professional", "Friendly", "Tech-savvy". Sent as `voice_tone`. |

Sends `POST /seo/generate_tags` and returns the job's **status URL** (a string), not the result.

### Collect: `fetchResults()`

```php
public function fetchResults(string $statusUrl): \SharpAPI\Core\DTO\SharpApiJob
```

Blocks and polls until the job is `success` or `failed`, honouring `Retry-After` and the polling wait. `SharpApiJob` has public `id`, `type`, `status` (a plain string) and `?stdClass $result`, plus `getResultJson()`, `getResultArray()` (shallow) and `getResultObject()`.

### Result

Example (from the README). `fetchResults()` returns only the `result` part; the README shows it inside the full `data.attributes` envelope.

```json
{
  "meta_tags": {
    "title": "Las Vegas Grand Prix: A Showstopper Event",
    "description": "Max Verstappen and other F1 stars share their thoughts on the Las Vegas Grand Prix.",
    "keywords": "Las Vegas Grand Prix, Max Verstappen, Formula 1, F1, Lewis Hamilton, Fernando Alonso",
    "author": "",
    "og:title": "Las Vegas Grand Prix: A Showstopper Event",
    "og:description": "Max Verstappen and other F1 stars share their thoughts on the Las Vegas Grand Prix.",
    "og:type": "article",
    "og:url": "",
    "og:image": "",
    "og:site_name": "",
    "twitter:card": "summary",
    "twitter:title": "Las Vegas Grand Prix: A Showstopper Event",
    "twitter:description": "Max Verstappen and other F1 stars share their thoughts on the Las Vegas Grand Prix.",
    "twitter:image": "",
    "twitter:creator": ""
  }
}
```

- Everything sits under `meta_tags`. `keywords` is one comma-separated **string**, not an array.
- Keys with a colon need brace syntax on the object (`$tags->{'og:title'}`) or array access after `json_decode(..., true)`.
- Tags the API could not infer come back as empty strings (`""`), not `null`. Treat `""` as missing before you overwrite an existing value.

### Exceptions

- `InvalidArgumentException`: empty `SHARP_API_KEY`, thrown by the service constructor.
- `SharpAPI\Core\Exceptions\ApiException`: polling ran past `api_job_status_polling_wait`, or HTTP 429 retries ran out.
- `GuzzleHttp\Exception\ClientException` (4xx such as 401 bad key or 422 validation) and other `GuzzleHttp\Exception\GuzzleException`s (5xx, network): from either call.
- A job that finishes with status `failed` does **not** throw. See Gotchas.

## Recipes

### Queued job (the default way to call it)

```php
<?php

namespace App\Jobs;

use App\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use SharpAPI\Core\Enums\SharpApiJobStatusEnum;
use SharpAPI\SeoGenerateTags\SeoGenerateTagsService;

class GenerateSeoTags implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Must exceed SHARP_API_JOB_STATUS_POLLING_WAIT (180 s by default) plus request time.
    public int $timeout = 300;

    // Every retry submits a new SharpAPI job and spends quota again.
    public int $tries = 1;

    public function __construct(public Post $post) {}

    public function handle(SeoGenerateTagsService $service): void
    {
        $statusUrl = $service->generateSeoTags(
            "Title: {$this->post->title}\nContent: {$this->post->intro}\nAuthor: ".config('app.name'),
            language: 'English',
        );

        $job = $service->fetchResults($statusUrl);

        if ($job->status !== SharpApiJobStatusEnum::SUCCESS->value) {
            Log::warning('SharpAPI generateSeoTags failed', ['job_id' => $job->id, 'status' => $job->status]);

            return;
        }

        $result = json_decode($job->getResultJson(), true);

        // ... persist $result
    }
}
```

Dispatch it with `GenerateSeoTags::dispatch(...)`. The worker's `--timeout` (or the Horizon supervisor `timeout`) and the queue connection's `retry_after` must both be at least the job's `$timeout`. Otherwise the worker kills the job mid-poll, or a second worker picks it up and submits it again.

### Reading the result

```php
$tags = json_decode($job->getResultJson(), true)['meta_tags'] ?? [];

// '' means the API could not infer the tag
$title = ($tags['title'] ?? '') ?: null;
$description = ($tags['description'] ?? '') ?: null;
$keywords = ($tags['keywords'] ?? '') ?: null; // comma-separated string
$ogImage = ($tags['og:image'] ?? '') ?: null;

// Only fill empty columns (translatable models: getTranslation()/setTranslation() per locale)
if (! $post->meta_title && $title) {
    $post->meta_title = $title;
}

// Object access like $job->getResultObject()->meta_tags->title also works,
// but only after the status check: a failed job has no meta_tags.
```

## Gotchas

1. `fetchResults()` already blocks and polls, up to `api_job_status_polling_wait` seconds, and honours `Retry-After`. Never write your own `while ($job->status === 'pending')` loop or call `fetchResults()` repeatedly.
2. A failed job does not throw. Compare `$job->status` with `SharpApiJobStatusEnum::SUCCESS->value` (`SharpAPI\Core\Enums\SharpApiJobStatusEnum`, values `new`, `pending`, `failed`, `success`) before reading the result. A failed job's `$result` carries no usable payload, so `->field` access on it gives undefined-property warnings and `null`s.
3. Never call `fetchResults()` inside an HTTP request, Nova action or Livewire action that runs synchronously: it can block for minutes. Use a queued job whose `$timeout` exceeds the polling wait. Keep `$tries` low (1-2), because each retry re-submits and burns quota. Worker/Horizon `timeout` and `retry_after` must be ≥ the job `$timeout`.
4. For reliable arrays use `json_decode($job->getResultJson(), true)`. `getResultArray()` only converts the top level, so nested values stay `stdClass`, and a list result comes back as an object with numeric keys.
5. Language and voice tone are free-text full names ("English", "Spanish", "Professional"), not ISO or locale codes. Passing `en` or an enum `->value` gives unpredictable output; pass a human label.

## Testing

`Http::fake()` does **not** intercept this package: php-core sends requests through its own Guzzle client. Mock the service instead. That only works when your code resolves it from the container (DI or `app()`), not with `new`.

```php
use Mockery\MockInterface;
use SharpAPI\Core\DTO\SharpApiJob;
use SharpAPI\SeoGenerateTags\SeoGenerateTagsService;

$this->mock(SeoGenerateTagsService::class, function (MockInterface $mock) {
    $mock->shouldReceive('generateSeoTags')->once()->andReturn('https://sharpapi.com/api/v1/job/status/test-job');
    $mock->shouldReceive('fetchResults')->once()->andReturn(new SharpApiJob(
        id: 'test-job',
        type: 'seo_generate_tags',
        status: 'success',
        result: (object) json_decode(json_encode(['meta_tags' => ['title' => 'Title', 'description' => 'Description', 'keywords' => 'a, b, c']])),
    ));
});
```

- Also cover the failure branch: return a `SharpApiJob` with `status: 'failed'` and `result: null`, and assert nothing gets persisted.
- The real constructor needs a non-empty key. Set `SHARP_API_KEY` (any value) in `phpunit.xml` if a test resolves the real service.
- Queue tests: `Queue::fake()` plus `Queue::assertPushed(GenerateSeoTags::class)`, then test `handle()` separately with the mocked service.

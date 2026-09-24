<?php

declare(strict_types=1);

namespace SharpAPI\SeoGenerateTags;

use Illuminate\Support\ServiceProvider;

/**
 * @api
 */
class SeoGenerateTagsProvider extends ServiceProvider
{
    /**
     * Bootstrap the application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/sharpapi-seo-generate-tags.php' => config_path('sharpapi-seo-generate-tags.php'),
            ], 'sharpapi-seo-generate-tags');
        }
    }

    /**
     * Register the application services.
     */
    public function register(): void
    {
        // Merge the package configuration with the app configuration.
        $this->mergeConfigFrom(
            __DIR__.'/../config/sharpapi-seo-generate-tags.php', 'sharpapi-seo-generate-tags'
        );
    }
}

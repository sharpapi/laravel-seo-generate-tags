<?php

declare(strict_types=1);

namespace SharpAPI\SeoGenerateTags\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use SharpAPI\SeoGenerateTags\SeoGenerateTagsProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [SeoGenerateTagsProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('sharpapi-seo-generate-tags.api_key', 'test-key');
    }
}

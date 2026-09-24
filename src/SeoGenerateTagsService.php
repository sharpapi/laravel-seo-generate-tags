<?php

declare(strict_types=1);

namespace SharpAPI\SeoGenerateTags;

use GuzzleHttp\Exception\GuzzleException;
use InvalidArgumentException;
use SharpAPI\Core\Client\SharpApiClient;

/**
 * @api
 */
class SeoGenerateTagsService extends SharpApiClient
{
    /**
     * Initializes a new instance of the class.
     *
     * @throws InvalidArgumentException if the API key is empty.
     */
    public function __construct()
    {
        parent::__construct(config('sharpapi-seo-generate-tags.api_key'));
        $this->setApiBaseUrl(
            config(
                'sharpapi-seo-generate-tags.base_url',
                'https://sharpapi.com/api/v1'
            )
        );
        $this->setApiJobStatusPollingInterval(
            (int) config(
                'sharpapi-seo-generate-tags.api_job_status_polling_interval',
                5)
        );
        $this->setApiJobStatusPollingWait(
            (int) config(
                'sharpapi-seo-generate-tags.api_job_status_polling_wait',
                180)
        );
        $this->setUseCustomInterval(
            (bool) config(
                'sharpapi-seo-generate-tags.api_job_status_use_polling_interval',
                false)
        );
        $this->setUserAgent('SharpAPILaravelSeoGenerateTags/1.0.0');
    }

    /**
     * Generates all most important META tags based on the content provided.
     * Make sure to include link to the website and pictures URL to get as many tags populated as possible.
     *
     * @param  string  $text  The text content to generate SEO tags from
     * @param  string|null  $language  The language for the SEO tags (optional)
     * @param  string|null  $voiceTone  The tone of voice for the SEO tags (optional)
     * @return string The generated SEO tags or an error message
     *
     * @throws GuzzleException
     *
     * @api
     */
    public function generateSeoTags(
        string $text,
        ?string $language = null,
        ?string $voiceTone = null
    ): string {
        $response = $this->makeRequest(
            'POST',
            '/seo/generate_tags',
            [
                'content' => $text,
                'language' => $language,
                'voice_tone' => $voiceTone,
            ]
        );

        return $this->parseStatusUrl($response);
    }
}

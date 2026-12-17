<?php

declare(strict_types=1);

namespace AhmedGoba\FilamentBunnyStream\Forms\Components;

use AhmedGoba\FilamentBunnyStream\BunnyStreamClient;
use AhmedGoba\FilamentBunnyStream\Exceptions\NotConfiguredException;
use AhmedGoba\FilamentBunnyStream\Exceptions\UnexpectedResponseException;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;
use Livewire\Attributes\Renderless;

/**
 * Uploads a video from the browser straight to Bunny Stream, so the file never passes through the app server,
 * and keeps the Bunny video id as the field's state. The server only creates the empty video and signs the
 * upload (`createUpload()`); the browser sends the file over TUS, which resumes after a dropped connection.
 * Use it with a model that has `HasBunnyVideo`.
 */
class BunnyVideoUpload extends Field
{
    private const int MAX_VIDEO_ID_LENGTH = 64;

    private const int MAX_TITLE_LENGTH = 200;

    protected string $view = 'filament-bunny-stream::bunny-video-upload';

    protected bool|Closure $isPreviewable = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('filament-bunny-stream::field.video'));
        $this->rules(['nullable', 'string', 'max:'.self::MAX_VIDEO_ID_LENGTH]);
    }

    /**
     * Shows the Bunny player for the current video under the field.
     */
    public function previewable(bool|Closure $condition = true): static
    {
        $this->isPreviewable = $condition;

        return $this;
    }

    public function isPreviewable(): bool
    {
        return (bool) $this->evaluate($this->isPreviewable);
    }

    public function isConfigured(): bool
    {
        return app(BunnyStreamClient::class)->isConfigured();
    }

    public function getEmbedUrlPrefix(): ?string
    {
        if (! $this->isPreviewable() || ! $this->isConfigured()) {
            return null;
        }

        return app(BunnyStreamClient::class)->embedUrlPrefix();
    }

    /**
     * Creates an empty Bunny video named after the file, and returns what the browser needs to upload the file to
     * it (see `BunnyStreamClient::uploadAuthorization()`), or `null` when Bunny could not be reached.
     *
     * @return array{url: string, libraryId: string, videoId: string, expiresAt: int, signature: string}|null
     */
    #[Exposed]
    #[Renderless]
    public function createUpload(string $fileName): ?array
    {
        abort_if($this->isDisabled(), 403);

        $client = app(BunnyStreamClient::class);

        if (! $client->isConfigured()) {
            report(new NotConfiguredException);

            return null;
        }

        try {
            return $client->uploadAuthorization($client->createVideo($this->videoTitle($fileName)));
        } catch (RequestException|ConnectionException|UnexpectedResponseException $exception) {
            report($exception);

            return null;
        }
    }

    private function videoTitle(string $fileName): string
    {
        $title = Str::limit(pathinfo($fileName, PATHINFO_FILENAME), self::MAX_TITLE_LENGTH, '');

        return filled($title) ? $title : __('filament-bunny-stream::field.video');
    }
}

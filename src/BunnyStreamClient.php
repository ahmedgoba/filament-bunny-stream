<?php

declare(strict_types=1);

namespace AhmedGoba\FilamentBunnyStream;

use AhmedGoba\FilamentBunnyStream\Exceptions\UnexpectedResponseException;
use AhmedGoba\FilamentBunnyStream\Exceptions\VideoNotFoundException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The one place the package talks to Bunny Stream (config `filament-bunny-stream`): it creates videos, signs
 * browser uploads to them, and reads their length.
 */
class BunnyStreamClient
{
    /**
     * Waits between retries of a dropped connection, in milliseconds. Other errors are left to the caller.
     *
     * @var array<int, int>
     */
    private const array CONNECTION_RETRY_DELAYS = [200, 1000];

    public function isConfigured(): bool
    {
        return filled($this->libraryId()) && filled(config('filament-bunny-stream.api_key'));
    }

    /**
     * Creates an empty video for an upload to fill, and returns its id (`guid`).
     *
     * @throws UnexpectedResponseException when the response has no video id
     * @throws RequestException|ConnectionException on other failures
     */
    public function createVideo(string $title): string
    {
        $videoId = $this->request()
            ->post("library/{$this->libraryId()}/videos", ['title' => $title])
            ->throw()
            ->json('guid');

        if (! is_string($videoId) || blank($videoId)) {
            throw UnexpectedResponseException::withoutVideoId();
        }

        return $videoId;
    }

    /**
     * What the browser sends with a TUS upload to the video: Bunny checks `signature`, the SHA-256 of the library
     * id, the API key, the expiry time and the video id, so the API key itself never reaches the browser.
     *
     * @return array{url: string, libraryId: string, videoId: string, expiresAt: int, signature: string}
     */
    public function uploadAuthorization(string $videoId): array
    {
        $expiresAt = now()->addSeconds(config('filament-bunny-stream.upload_expires_after_seconds'))->getTimestamp();

        return [
            'url' => config('filament-bunny-stream.upload_url'),
            'libraryId' => $this->libraryId(),
            'videoId' => $videoId,
            'expiresAt' => $expiresAt,
            'signature' => hash('sha256', $this->libraryId().config('filament-bunny-stream.api_key').$expiresAt.$videoId),
        ];
    }

    /**
     * The video's length in seconds, or `null` while Bunny is still encoding it.
     *
     * @throws VideoNotFoundException when the library has no video with this id
     * @throws UnexpectedResponseException when the response has no usable `length`
     * @throws RequestException|ConnectionException on other failures, which are worth retrying
     */
    public function videoLength(string $videoId): ?int
    {
        $response = $this->request()->get("library/{$this->libraryId()}/videos/{$videoId}");

        if ($response->notFound()) {
            throw new VideoNotFoundException($videoId);
        }

        $length = $response->throw()->json('length');

        if (! is_int($length) || $length < 0) {
            throw UnexpectedResponseException::withoutLength($videoId);
        }

        return $length === 0 ? null : $length;
    }

    /**
     * The Bunny player's address for this library, without the video id (`{prefix}/{videoId}`).
     */
    public function embedUrlPrefix(): string
    {
        return rtrim(config('filament-bunny-stream.embed_url'), '/')."/{$this->libraryId()}";
    }

    private function libraryId(): string
    {
        return (string) config('filament-bunny-stream.library_id');
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(config('filament-bunny-stream.base_url'))
            ->withHeaders(['AccessKey' => config('filament-bunny-stream.api_key')])
            ->acceptJson()
            ->timeout(config('filament-bunny-stream.timeout_seconds'))
            ->retry(self::CONNECTION_RETRY_DELAYS, when: fn (Throwable $exception): bool => $exception instanceof ConnectionException, throw: false);
    }
}

<?php

declare(strict_types=1);

use AhmedGoba\FilamentBunnyStream\BunnyStreamClient;
use AhmedGoba\FilamentBunnyStream\Exceptions\UnexpectedResponseException;
use AhmedGoba\FilamentBunnyStream\Exceptions\VideoNotFoundException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

const VIDEOS_URL = 'https://video.bunnycdn.com/library/1234/videos';

beforeEach(function (): void {
    Http::preventStrayRequests();
});

it('creates a video with the library key', function (): void {
    Http::fake([VIDEOS_URL => Http::response(['guid' => 'video-1', 'title' => 'Koshari'])]);

    expect(app(BunnyStreamClient::class)->createVideo('Koshari'))->toBe('video-1');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->hasHeader('AccessKey', 'secret-key')
        && $request['title'] === 'Koshari');
});

it('reports a created video without an id', function (): void {
    Http::fake([VIDEOS_URL => Http::response(['title' => 'Koshari'])]);

    app(BunnyStreamClient::class)->createVideo('Koshari');
})->throws(UnexpectedResponseException::class);

it('signs an upload the way Bunny checks it', function (): void {
    $this->freezeTime();
    $expiresAt = now()->addHours(6)->getTimestamp();

    expect(app(BunnyStreamClient::class)->uploadAuthorization('video-1'))->toBe([
        'url' => 'https://video.bunnycdn.com/tusupload',
        'libraryId' => '1234',
        'videoId' => 'video-1',
        'expiresAt' => $expiresAt,
        'signature' => hash('sha256', '1234secret-key'.$expiresAt.'video-1'),
    ]);
});

it('reads the video length', function (): void {
    Http::fake([VIDEOS_URL.'/video-1' => Http::response(['guid' => 'video-1', 'length' => 95, 'status' => 4])]);

    expect(app(BunnyStreamClient::class)->videoLength('video-1'))->toBe(95);
});

it('returns no length while Bunny is still encoding', function (): void {
    Http::fake([VIDEOS_URL.'/video-1' => Http::response(['guid' => 'video-1', 'length' => 0, 'status' => 3])]);

    expect(app(BunnyStreamClient::class)->videoLength('video-1'))->toBeNull();
});

it('reports a video Bunny does not know', function (): void {
    Http::fake([VIDEOS_URL.'/video-1' => Http::response(['message' => 'Not found'], 404)]);

    app(BunnyStreamClient::class)->videoLength('video-1');
})->throws(VideoNotFoundException::class);

it('reports a response without a usable length', function (mixed $length): void {
    Http::fake([VIDEOS_URL.'/video-1' => Http::response(['guid' => 'video-1', 'length' => $length])]);

    app(BunnyStreamClient::class)->videoLength('video-1');
})->with([null, -1, '95'])->throws(UnexpectedResponseException::class);

it('throws on a server error, so the job retries', function (): void {
    Http::fake([VIDEOS_URL.'/video-1' => Http::response('Bad gateway', 502)]);

    app(BunnyStreamClient::class)->videoLength('video-1');
})->throws(RequestException::class);

it('knows when Bunny is not configured', function (): void {
    config(['filament-bunny-stream.api_key' => null]);

    expect(app(BunnyStreamClient::class)->isConfigured())->toBeFalse();
});

it('builds the player address for the library', function (): void {
    expect(app(BunnyStreamClient::class)->embedUrlPrefix())->toBe('https://iframe.mediadelivery.net/embed/1234');
});

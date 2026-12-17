<?php

declare(strict_types=1);

use AhmedGoba\FilamentBunnyStream\BunnyStreamClient;
use AhmedGoba\FilamentBunnyStream\Jobs\SyncVideoDuration;
use AhmedGoba\FilamentBunnyStream\Tests\Fixtures\Video;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    Http::preventStrayRequests();
});

it('queues a length lookup when a video is set, and clears the old length', function (): void {
    $video = Video::query()->create(['video_id' => 'old-video', 'video_duration' => 40]);
    Queue::fake();

    $video->update(['video_id' => 'new-video']);

    expect($video->video_duration)->toBeNull();
    Queue::assertPushed(SyncVideoDuration::class, fn (SyncVideoDuration $job): bool => $job->videoId === 'new-video'
        && $job->video->is($video));
});

it('queues the lookup on the configured queue', function (): void {
    config(['filament-bunny-stream.queue' => 'videos']);
    Queue::fake();

    Video::query()->create(['video_id' => 'video-1']);

    Queue::assertPushedOn('videos', SyncVideoDuration::class);
});

it('does not queue a lookup when the video is unchanged, removed or given with its length', function (Closure $change): void {
    $video = Video::query()->create(['video_id' => 'video-1', 'video_duration' => 40]);
    Queue::fake();

    $change($video);

    Queue::assertNothingPushed();
})->with([
    'unchanged' => fn () => fn (Video $video) => $video->update(['title' => 'Koshari']),
    'removed' => fn () => fn (Video $video) => $video->update(['video_id' => null]),
    'with length' => fn () => fn (Video $video) => $video->update(['video_id' => 'video-2', 'video_duration' => 50]),
]);

it('does not queue a lookup while Bunny is not configured', function (): void {
    config(['filament-bunny-stream.api_key' => null]);
    Queue::fake();

    Video::query()->create(['video_id' => 'video-1']);

    Queue::assertNothingPushed();
});

it('stores the length Bunny reports', function (): void {
    Http::fake(['video.bunnycdn.com/*' => Http::response(['length' => 95])]);

    $video = Video::query()->create(['video_id' => 'video-1']);

    expect($video->fresh()->video_duration)->toBe(95);
});

it('checks again later while Bunny is still encoding', function (): void {
    Queue::fake();
    $video = Video::query()->create(['video_id' => 'video-1']);
    Http::fake(['video.bunnycdn.com/*' => Http::response(['length' => 0])]);

    $job = (new SyncVideoDuration($video, 'video-1'))->withFakeQueueInteractions();
    $job->handle(app(BunnyStreamClient::class));

    $job->assertReleased(60);
    expect($video->fresh()->video_duration)->toBeNull();
});

it('fails at once for a video Bunny does not know', function (): void {
    Queue::fake();
    $video = Video::query()->create(['video_id' => 'video-1']);
    Http::fake(['video.bunnycdn.com/*' => Http::response([], 404)]);

    $job = (new SyncVideoDuration($video, 'video-1'))->withFakeQueueInteractions();
    $job->handle(app(BunnyStreamClient::class));

    $job->assertFailed();
});

it('does nothing when the video changed before the job ran', function (): void {
    Queue::fake();
    $video = Video::query()->create(['video_id' => 'video-2']);

    (new SyncVideoDuration($video, 'video-1'))->handle(app(BunnyStreamClient::class));

    Http::assertNothingSent();
    expect($video->fresh()->video_duration)->toBeNull();
});

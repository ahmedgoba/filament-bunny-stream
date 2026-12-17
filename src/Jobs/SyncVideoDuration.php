<?php

declare(strict_types=1);

namespace AhmedGoba\FilamentBunnyStream\Jobs;

use AhmedGoba\FilamentBunnyStream\BunnyStreamClient;
use AhmedGoba\FilamentBunnyStream\Concerns\HasBunnyVideo;
use AhmedGoba\FilamentBunnyStream\Exceptions\UnexpectedResponseException;
use AhmedGoba\FilamentBunnyStream\Exceptions\VideoNotFoundException;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Fills a record's `video_duration` from Bunny Stream. While Bunny is still encoding, it checks again every
 * minute, for up to a few hours. A video id Bunny does not know, or a response without a length, fails the job
 * at once (see `failed_jobs`). If the record's video changed meanwhile, it does nothing: the new video has its
 * own job.
 */
class SyncVideoDuration implements ShouldQueue
{
    use Queueable;

    private const int ENCODING_RECHECK_SECONDS = 60;

    private const int GIVE_UP_AFTER_HOURS = 6;

    public int $timeout = 30;

    public bool $deleteWhenMissingModels = true;

    /**
     * @param  Model&HasBunnyVideo  $video
     */
    public function __construct(public Model $video, public string $videoId) {}

    /**
     * Waits after an HTTP error before trying again, in seconds.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [30, 120, 600];
    }

    public function retryUntil(): DateTimeInterface
    {
        return now()->addHours(self::GIVE_UP_AFTER_HOURS);
    }

    public function handle(BunnyStreamClient $bunnyStream): void
    {
        if ($this->video->video_id !== $this->videoId) {
            return;
        }

        try {
            $length = $bunnyStream->videoLength($this->videoId);
        } catch (VideoNotFoundException|UnexpectedResponseException $exception) {
            $this->fail($exception);

            return;
        }

        if ($length === null) {
            $this->release(self::ENCODING_RECHECK_SECONDS);

            return;
        }

        $this->video->storeVideoDuration($length);
    }
}

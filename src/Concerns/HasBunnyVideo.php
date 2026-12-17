<?php

declare(strict_types=1);

namespace AhmedGoba\FilamentBunnyStream\Concerns;

use AhmedGoba\FilamentBunnyStream\BunnyStreamClient;
use AhmedGoba\FilamentBunnyStream\Jobs\SyncVideoDuration;
use Illuminate\Database\Eloquent\Model;

/**
 * A model with a Bunny Stream video, in two nullable columns: `video_id` (string) and `video_duration` (unsigned
 * integer, seconds), which only Bunny fills. Changing the video without giving a length clears the length and
 * queues `SyncVideoDuration`, which fills it once Bunny has encoded the video. Nothing is queued while Bunny is
 * not configured.
 */
trait HasBunnyVideo
{
    public static function bootHasBunnyVideo(): void
    {
        static::saving(function (Model $model): void {
            if (! $model->isDirty('video_id') || $model->isDirty('video_duration')) {
                return;
            }

            $model->video_duration = null;
        });

        static::saved(function (Model $model): void {
            if (! $model->needsVideoDuration() || ! app(BunnyStreamClient::class)->isConfigured()) {
                return;
            }

            SyncVideoDuration::dispatch($model, $model->video_id)
                ->onQueue(config('filament-bunny-stream.queue'))
                ->afterCommit();
        });
    }

    public function hasVideo(): bool
    {
        return filled($this->video_id);
    }

    public function storeVideoDuration(int $seconds): void
    {
        $this->forceFill(['video_duration' => $seconds])->saveQuietly();
    }

    private function needsVideoDuration(): bool
    {
        return $this->hasVideo()
            && $this->video_duration === null
            && ($this->wasRecentlyCreated || $this->wasChanged('video_id'));
    }
}

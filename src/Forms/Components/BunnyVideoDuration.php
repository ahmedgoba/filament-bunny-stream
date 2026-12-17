<?php

declare(strict_types=1);

namespace AhmedGoba\FilamentBunnyStream\Forms\Components;

use Filament\Forms\Components\TextInput;

/**
 * The read-only length of a `HasBunnyVideo` model's video, in seconds. Only Bunny fills it.
 */
class BunnyVideoDuration extends TextInput
{
    public static function make(?string $name = 'video_duration'): static
    {
        return parent::make($name);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('filament-bunny-stream::field.duration'));
        $this->helperText(__('filament-bunny-stream::field.duration_help'));
        $this->disabled();
        $this->dehydrated(false);
    }
}

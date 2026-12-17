<?php

declare(strict_types=1);

namespace AhmedGoba\FilamentBunnyStream\Exceptions;

use RuntimeException;

class VideoNotFoundException extends RuntimeException
{
    public function __construct(string $videoId)
    {
        parent::__construct("Bunny Stream has no video {$videoId} in the configured library.");
    }
}

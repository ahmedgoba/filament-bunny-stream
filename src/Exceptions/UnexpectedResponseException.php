<?php

declare(strict_types=1);

namespace AhmedGoba\FilamentBunnyStream\Exceptions;

use RuntimeException;

class UnexpectedResponseException extends RuntimeException
{
    public static function withoutLength(string $videoId): self
    {
        return new self("Bunny Stream returned no valid length for video {$videoId}.");
    }

    public static function withoutVideoId(): self
    {
        return new self('Bunny Stream created a video but returned no id for it.');
    }
}

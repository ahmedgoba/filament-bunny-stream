<?php

declare(strict_types=1);

namespace AhmedGoba\FilamentBunnyStream\Exceptions;

use RuntimeException;

class NotConfiguredException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Bunny Stream is not configured: set BUNNY_STREAM_LIBRARY_ID and BUNNY_STREAM_API_KEY.');
    }
}

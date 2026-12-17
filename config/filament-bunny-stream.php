<?php

declare(strict_types=1);

return [

    /*
     * The Bunny Stream library the videos live in, and its API key (Stream > your library > API).
     * Without both, uploads are refused and no video length is looked up.
     */
    'library_id' => env('BUNNY_STREAM_LIBRARY_ID'),

    'api_key' => env('BUNNY_STREAM_API_KEY'),

    'base_url' => env('BUNNY_STREAM_BASE_URL', 'https://video.bunnycdn.com'),

    'upload_url' => env('BUNNY_STREAM_UPLOAD_URL', 'https://video.bunnycdn.com/tusupload'),

    /*
     * The player shown under the upload field for the current video.
     */
    'embed_url' => env('BUNNY_STREAM_EMBED_URL', 'https://iframe.mediadelivery.net/embed'),

    'timeout_seconds' => 10,

    /*
     * How long a signed upload stays valid. Bunny recommends at least an hour; large videos on slow
     * connections need more.
     */
    'upload_expires_after_seconds' => 6 * 60 * 60,

    /*
     * The queue `SyncVideoDuration` runs on (`null` for the default queue).
     */
    'queue' => env('BUNNY_STREAM_QUEUE'),

];

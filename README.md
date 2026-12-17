# ahmedgoba/filament-bunny-stream

Bunny Stream videos for Laravel 13 and Filament 5:

- **`BunnyVideoUpload`**: a form field that uploads a video from the browser straight to Bunny Stream over TUS. The
  file never passes through your server, so PHP and nginx upload limits don't apply, and a dropped connection
  resumes. The server only creates the empty video and signs the upload; the API key never reaches the browser.
- **`HasBunnyVideo`**: a model trait that queues `SyncVideoDuration` when the video changes, to fill its length once
  Bunny has encoded it.
- **`BunnyVideoDuration`**: the read-only length input.

## Install

```json
"repositories": [
    { "type": "vcs", "url": "git@github.com:ahmedgoba/filament-bunny-stream.git" }
]
```

```sh
composer require ahmedgoba/filament-bunny-stream
```

Set the library's id and API key (Bunny: Stream > your library > API):

```dotenv
BUNNY_STREAM_LIBRARY_ID=
BUNNY_STREAM_API_KEY=
```

Optional: `php artisan vendor:publish --tag=filament-bunny-stream-config` for the upload expiry, the queue, and
the player address; `--tag=filament-bunny-stream-translations` to change the Arabic or English texts.

A queue worker must be running for video lengths to be filled.

## Use

Give the table two nullable columns:

```php
$table->string('video_id', 64)->nullable();
$table->unsignedInteger('video_duration')->nullable();
```

```php
use AhmedGoba\FilamentBunnyStream\Concerns\HasBunnyVideo;

class Recipe extends Model
{
    use HasBunnyVideo;
}
```

```php
use AhmedGoba\FilamentBunnyStream\Forms\Components\BunnyVideoDuration;
use AhmedGoba\FilamentBunnyStream\Forms\Components\BunnyVideoUpload;

BunnyVideoUpload::make('video_id')->required(),   // ->previewable(false) hides the player
BunnyVideoDuration::make(),
```

## Working on the package from a project

While you change the package, point the project at your local copy, so edits show up without a release.
Composer symlinks it into `vendor/`:

```json
"repositories": [
    { "type": "path", "url": "../../filament-bunny-stream", "options": { "symlink": true } }
]
```

```sh
composer require ahmedgoba/filament-bunny-stream:@dev
```

Switch back to the `vcs` repository and a tagged version (`composer require ahmedgoba/filament-bunny-stream:^1.0`)
before deploying: a server without the local folder cannot install from a `path` repository.

## Develop

```sh
composer install
composer test
composer lint
```

The field's JavaScript is bundled into `resources/dist/bunny-video-upload.js`, which is committed. After changing
`resources/js/`, rebuild it (with Node, or `docker run --rm -v "$PWD":/app -w /app node:lts-alpine npm run build`):

```sh
npm ci && npm run build
```

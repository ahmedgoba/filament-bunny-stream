<?php

declare(strict_types=1);

use AhmedGoba\FilamentBunnyStream\Tests\Fixtures\VideoForm;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function (): void {
    Http::preventStrayRequests();
});

function createUpload(Testable $form, string $fileName): Testable
{
    $key = $form->instance()->form->getComponent('video_id')->getKey();

    return $form->call('callSchemaComponentMethod', $key, 'createUpload', ['fileName' => $fileName]);
}

it('shows the upload button and the read-only length', function (): void {
    Livewire::test(VideoForm::class)
        ->assertOk()
        ->assertSee('Choose a video')
        ->assertFormFieldIsDisabled('video_duration');
});

it('creates the video on Bunny and signs its upload, without exposing the API key', function (): void {
    Http::fake(['video.bunnycdn.com/library/1234/videos' => Http::response(['guid' => 'video-1'])]);

    $form = createUpload(Livewire::test(VideoForm::class), 'koshari-recipe.mp4');

    expect($form->effects['returns'][0])
        ->videoId->toBe('video-1')
        ->libraryId->toBe('1234')
        ->url->toBe('https://video.bunnycdn.com/tusupload')
        ->signature->toHaveLength(64)
        ->not->toContain('secret-key');
    Http::assertSent(fn (Request $request): bool => $request['title'] === 'koshari-recipe');
});

it('returns nothing when Bunny fails', function (): void {
    Http::fake(['video.bunnycdn.com/*' => Http::response('Bad gateway', 502)]);

    $form = createUpload(Livewire::test(VideoForm::class), 'koshari.mp4');

    expect($form->effects['returns'][0])->toBeNull();
});

it('returns nothing while Bunny is not configured, and says so', function (): void {
    config(['filament-bunny-stream.api_key' => null]);

    $form = Livewire::test(VideoForm::class)->assertSee('Video uploads are not set up yet');

    expect(createUpload($form, 'koshari.mp4')->effects['returns'][0])->toBeNull();
    Http::assertNothingSent();
});

it('refuses an upload to a disabled field', function (): void {
    $form = Livewire::test(VideoForm::class)->set('isDisabled', true);

    createUpload($form, 'koshari.mp4')->assertForbidden();
    Http::assertNothingSent();
});

it('rejects a video id that is too long', function (): void {
    Livewire::test(VideoForm::class)
        ->fillForm(['video_id' => str_repeat('a', 65)])
        ->call('validateForm')
        ->assertHasFormErrors(['video_id' => 'max']);
});

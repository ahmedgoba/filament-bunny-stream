<?php

declare(strict_types=1);

namespace AhmedGoba\FilamentBunnyStream\Tests;

use AhmedGoba\FilamentBunnyStream\FilamentBunnyStreamServiceProvider;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('videos', function (Blueprint $table): void {
            $table->id();
            $table->string('title')->nullable();
            $table->string('video_id', 64)->nullable();
            $table->unsignedInteger('video_duration')->nullable();
            $table->timestamps();
        });

        $this->app['view']->addNamespace('filament-bunny-stream-tests', __DIR__.'/Fixtures/views');
    }

    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            SchemasServiceProvider::class,
            FormsServiceProvider::class,
            FilamentBunnyStreamServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('filament-bunny-stream.library_id', '1234');
        $app['config']->set('filament-bunny-stream.api_key', 'secret-key');
    }
}

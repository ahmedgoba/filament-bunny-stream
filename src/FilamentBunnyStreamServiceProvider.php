<?php

declare(strict_types=1);

namespace AhmedGoba\FilamentBunnyStream;

use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Facades\FilamentAsset;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentBunnyStreamServiceProvider extends PackageServiceProvider
{
    public const string PACKAGE = 'ahmedgoba/filament-bunny-stream';

    public function configurePackage(Package $package): void
    {
        $package
            ->name('filament-bunny-stream')
            ->hasConfigFile()
            ->hasTranslations()
            ->hasViews();
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(BunnyStreamClient::class);
    }

    public function packageBooted(): void
    {
        FilamentAsset::register([
            AlpineComponent::make('bunny-video-upload', __DIR__.'/../resources/dist/bunny-video-upload.js'),
        ], self::PACKAGE);
    }
}

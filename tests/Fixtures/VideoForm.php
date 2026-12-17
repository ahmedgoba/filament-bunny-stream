<?php

declare(strict_types=1);

namespace AhmedGoba\FilamentBunnyStream\Tests\Fixtures;

use AhmedGoba\FilamentBunnyStream\Forms\Components\BunnyVideoDuration;
use AhmedGoba\FilamentBunnyStream\Forms\Components\BunnyVideoUpload;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class VideoForm extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    /**
     * @var array<string, mixed>
     */
    public array $data = [];

    public bool $isDisabled = false;

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                BunnyVideoUpload::make('video_id')
                    ->disabled(fn (): bool => $this->isDisabled),
                BunnyVideoDuration::make(),
            ])
            ->statePath('data');
    }

    public function validateForm(): void
    {
        $this->form->validate();
    }

    public function render(): View
    {
        return view('filament-bunny-stream-tests::video-form');
    }
}

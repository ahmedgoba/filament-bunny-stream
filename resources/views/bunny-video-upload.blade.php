@php
    use AhmedGoba\FilamentBunnyStream\FilamentBunnyStreamServiceProvider;
    use Filament\Support\Facades\FilamentAsset;

    $isDisabled = $isDisabled();
    $isConfigured = $isConfigured();
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-load
        x-load-src="{{ FilamentAsset::getAlpineComponentSrc('bunny-video-upload', FilamentBunnyStreamServiceProvider::PACKAGE) }}"
        x-data="bunnyVideoUploadFormComponent({
                    state: $wire.$entangle(@js($getStatePath())),
                    embedUrlPrefix: @js($getEmbedUrlPrefix()),
                    uploadingMessage: @js(__('filament-bunny-stream::field.uploading')),
                    failedMessage: @js(__('filament-bunny-stream::field.failed')),
                })"
        wire:ignore
        wire:key="{{ $getLivewireKey() }}.{{ (int) $isDisabled }}"
        style="display: flex; flex-direction: column; gap: 0.75rem"
    >
        <template x-if="state && embedUrlPrefix">
            <div style="position: relative; padding-top: 56.25%; overflow: hidden; border-radius: 0.5rem; background: #000">
                <iframe
                    x-bind:src="embedUrlPrefix + '/' + state"
                    loading="lazy"
                    allow="accelerometer; gyroscope; encrypted-media; picture-in-picture"
                    allowfullscreen
                    style="position: absolute; inset: 0; width: 100%; height: 100%; border: 0"
                ></iframe>
            </div>
        </template>

        <div x-show="isUploading" x-cloak style="display: flex; align-items: center; gap: 0.75rem">
            <div style="flex: 1; height: 0.5rem; overflow: hidden; border-radius: 9999px; background: rgb(127 127 127 / 0.25)">
                <div
                    x-bind:style="{ width: progress + '%' }"
                    style="height: 100%; background: var(--primary-500); transition: width 0.2s"
                ></div>
            </div>
            <span x-text="progress + '%'" style="font-size: 0.875rem; font-variant-numeric: tabular-nums"></span>
        </div>

        <p x-show="isUploaded" x-cloak style="font-size: 0.875rem; color: var(--success-600)">
            {{ __('filament-bunny-stream::field.uploaded') }}
        </p>

        <p x-show="error" x-text="error" x-cloak style="font-size: 0.875rem; color: var(--danger-600)"></p>

        @if (! $isConfigured)
            <p style="font-size: 0.875rem; color: var(--warning-600)">
                {{ __('filament-bunny-stream::field.not_configured') }}
            </p>
        @elseif (! $isDisabled)
            <input type="file" accept="video/*" x-ref="file" x-on:change="upload($event.target)" hidden />

            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem">
                <x-filament::button
                    x-show="! isUploading"
                    x-on:click="$refs.file.click()"
                    color="gray"
                    icon="heroicon-m-arrow-up-tray"
                    size="sm"
                >
                    <span x-show="! state">{{ __('filament-bunny-stream::field.choose') }}</span>
                    <span x-show="state" x-cloak>{{ __('filament-bunny-stream::field.replace') }}</span>
                </x-filament::button>

                <x-filament::button x-show="isUploading" x-cloak x-on:click="cancel()" color="gray" size="sm">
                    {{ __('filament-bunny-stream::field.cancel') }}
                </x-filament::button>

                <x-filament::button
                    x-show="state && ! isUploading"
                    x-cloak
                    x-on:click="remove()"
                    color="danger"
                    outlined
                    size="sm"
                >
                    {{ __('filament-bunny-stream::field.remove') }}
                </x-filament::button>
            </div>
        @endif
    </div>
</x-dynamic-component>

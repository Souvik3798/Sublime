<x-filament-panels::page>
    <p class="text-sm text-gray-600 dark:text-gray-400" style="max-width: 44rem">
        Customers see the default design when they open their link, also on links you already sent.
        To give one package a different design, choose it in the last step of that custom package.
        @unless ($canPreview) Once you have a custom package, you can preview every design with it here. @endunless
    </p>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 19rem), 1fr)); gap: 1.5rem">
        @foreach ($designs as $key => [$name, $description])
            <x-filament::section>
                <img src="{{ asset("Images/designs/{$key}.webp") }}" alt="{{ $name }} design" width="720" height="900" loading="lazy"
                    style="width: 100%; height: auto; border-radius: .5rem; border: 1px solid rgba(128, 128, 128, .3)">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 1rem">
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $name }}</h2>
                    @if ($key === $current)<x-filament::badge color="success">Default</x-filament::badge>@endif
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400" style="margin: .25rem 0 1rem; min-height: 2.5rem">{{ $description }}</p>
                <div style="display: flex; flex-wrap: wrap; gap: .75rem">
                    @if ($key !== $current)
                        <x-filament::button wire:click="choose('{{ $key }}')">Make default</x-filament::button>
                    @endif
                    @if ($canPreview)
                        <x-filament::button color="gray" tag="a" :href="route('design.preview', $key)" target="_blank">Preview</x-filament::button>
                    @endif
                </div>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>

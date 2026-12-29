<x-filament-panels::page>
    <x-filament::section description="Tell us which page of your website needs a change, and our team will take care of it.">
        <form wire:submit="submit" class="grid gap-y-6">
            {{ $this->form }}

            <div>
                <x-filament::button type="submit">Send request</x-filament::button>
            </div>
        </form>
    </x-filament::section>
</x-filament-panels::page>

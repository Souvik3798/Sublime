<?php

namespace App\Filament\Pages;

use App\Models\WebsiteUpdate as ModelsWebsiteUpdate;
use Filament\Pages\Page;
use Filament\Forms;
use Filament\Forms\Components\Hidden;
use Filament\Notifications\Notification;

class WebsiteUpdate extends Page implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';
    protected static ?string $navigationGroup = 'Tools';
    protected static ?int $navigationSort = 2;
    protected static ?string $title = 'Website changes';
    protected static string $view = 'filament.pages.website-update';

    public $url;
    public $query;

    protected function getFormSchema(): array
    {
        return [
            Forms\Components\TextInput::make('url')
                ->label('Page address')
                ->required()
                ->url()
                ->placeholder('https://www.example.com/page'),

            Forms\Components\Textarea::make('query')
                ->label('What should we change?')
                ->rows(5)
                ->required()
                ->placeholder('Describe the change you need'),
        ];
    }

    public function submit(): void
    {
        $this->validate();

        ModelsWebsiteUpdate::create([
            'url' => $this->url,
            'user_id' => auth()->user()?->agencyId(),
            'query' => $this->query,
        ]);

        $this->url = '';
        $this->query = '';

        Notification::make()
            ->title('Request sent')
            ->success()
            ->send();
    }
}

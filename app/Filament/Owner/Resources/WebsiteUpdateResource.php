<?php

namespace App\Filament\Owner\Resources;

use App\Filament\Owner\Resources\WebsiteUpdateResource\Pages;
use App\Filament\Owner\Resources\WebsiteUpdateResource\RelationManagers;
use App\Models\WebsiteUpdate;
use Filament\Actions\StaticAction;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\MaxWidth;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class WebsiteUpdateResource extends Resource
{
    protected static ?string $model = WebsiteUpdate::class;

    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';

    protected static ?string $navigationLabel = 'Website requests';

    protected static ?string $modelLabel = 'website request';

    // public static function form(Form $form): Form
    // {
    //     return $form
    //         ->schema([
    //             //
    //         ]);
    // }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('users.name')
                    ->label('Agency')
                    ->searchable(),
                Tables\Columns\TextColumn::make('url')
                    ->label('Website')
                    ->copyable()
                    ->copyMessage('URL address copied')
                    ->searchable(),
                Tables\Columns\TextColumn::make('query')
                    ->label('Request')
                    ->limit(50)
                    ->searchable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                // Tables\Actions\EditAction::make(),
                Action::make('view')
                    ->label('View')
                    ->icon('heroicon-s-eye')
                    ->modalAlignment(Alignment::Center)
                    ->modalIcon('heroicon-s-pencil-square')
                    ->modalIconColor('warning')
                    ->modalContent(fn(WebsiteUpdate $record): View => view(
                        'filament.pages.actions.advance',
                        ['record' => $record],
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn(StaticAction $action) => $action->label('Close'))
                    ->modalHeading('Website request')
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWebsiteUpdates::route('/'),
            // 'create' => Pages\CreateWebsiteUpdate::route('/create'),
            // 'edit' => Pages\EditWebsiteUpdate::route('/{record}/edit'),
        ];
    }
}

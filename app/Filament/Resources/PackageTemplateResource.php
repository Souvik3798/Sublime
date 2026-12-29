<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PackageTemplateResource\Pages;
use App\Filament\Resources\PackageTemplateResource\RelationManagers;
use App\Models\Category;
use App\Models\PackageCategory;
use App\Models\PackageTemplate;
use Filament\Forms;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TagsColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PackageTemplateResource extends Resource
{
    use \App\Filament\Concerns\OwnRecordsOnly;

    protected static ?string $model = PackageTemplate::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document';

    protected static ?string $navigationGroup = 'Templates';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Package templates';

    protected static ?string $modelLabel = 'package template';

    protected static ?string $pluralModelLabel = 'package templates';

    public static function form(Form $form): Form
    {
        return $form
            ->columns(1)
            ->schema([
                \Filament\Forms\Components\Section::make()->columns(2)->schema([
                Select::make('category_id')
                    ->label('Category')
                    ->options(fn (Get $get) => Category::where('user_id', static::formAgency($get))->pluck('name', 'id'))
                    ->createOptionForm([TextInput::make('name')->label('Category name')->required()])
                    ->createOptionModalHeading('New category')
                    ->createOptionUsing(fn (array $data, Get $get) => Category::firstOrCreate(['name' => trim($data['name']), 'user_id' => static::formAgency($get)])->id)
                    ->required(),
                TextInput::make('days')
                    ->required()
                    ->label('Days')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(365),
                TextInput::make('nights')
                    ->required()
                    ->label('Nights')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(365),
                TextInput::make('name')
                    ->label('Title')
                    ->live()
                    ->required()
                    ->autocomplete('off'),
                TagsInput::make('inclusions')
                    ->required()
                    ->placeholder('Type an inclusion and press Enter'),
                TagsInput::make('exclusions')
                    ->required()
                    ->placeholder('Type an exclusion and press Enter')
                    ->hintColor('green'),
                Hidden::make('user_id')
                    ->default(auth()->user()?->agencyId())
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                static::agencyColumn(),
                TextColumn::make('name')
                    ->label('Title')
                    ->searchable()
                    ->sortable(),
                TagsColumn::make('inclusions')
                    ->searchable()
                    ->sortable(),

                TagsColumn::make('exclusions')
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                static::agencyFilter(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                DeleteAction::make(),
                ViewAction::make()
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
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
            'index' => Pages\ListPackageTemplates::route('/'),
            'create' => Pages\CreatePackageTemplate::route('/create'),
            'edit' => Pages\EditPackageTemplate::route('/{record}/edit'),
        ];
    }
}

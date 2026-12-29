<?php

namespace App\Filament\Agency\Resources;

use App\Filament\Agency\Resources\StaffResource\Pages;
use App\Models\User;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Password;

// Extra logins an agency gives its own people. They work on the agency's records but cannot manage logins.
class StaffResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'staff';

    protected static ?string $navigationIcon = 'heroicon-o-user-plus';

    protected static ?string $navigationGroup = 'Tools';

    protected static ?int $navigationSort = 0;

    protected static ?string $navigationLabel = 'Staff logins';

    protected static ?string $modelLabel = 'staff login';

    protected static ?string $pluralModelLabel = 'staff logins';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('agency_id', auth()->id());
    }

    public static function canViewAny(): bool
    {
        return ! auth()->user()?->agency_id;
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return $record->agency_id === auth()->id();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record);
    }

    public static function form(Form $form): Form
    {
        return $form->columns(1)->schema([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('email')->label('Email address')->required()->email()->maxLength(255)
                    ->unique(table: User::class, ignoreRecord: true),
                TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->rule(Password::default())
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Leave empty to keep the current password.' : null),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable()->sortable(),
                TextColumn::make('created_at')->label('Added')->date('d M Y')->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalDescription('They can no longer log in. The packages and customers they added stay with your agency.'),
            ])
            ->emptyStateHeading('No staff logins yet')
            ->emptyStateDescription('Give each person in your team their own login. They see and change the same packages, customers and prices as you.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStaff::route('/'),
            'create' => Pages\CreateStaff::route('/create'),
            'edit' => Pages\EditStaff::route('/{record}/edit'),
        ];
    }
}

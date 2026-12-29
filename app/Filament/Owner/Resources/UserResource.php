<?php

namespace App\Filament\Owner\Resources;

use App\Filament\Owner\Resources\UserResource\Pages;
use App\Filament\Owner\Resources\UserResource\Pages\CreateUser;
use App\Filament\Owner\Resources\UserResource\Pages\EditUser;
use App\Filament\Owner\Resources\UserResource\RelationManagers;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Storage;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationLabel = 'Agencies';

    protected static ?string $modelLabel = 'agency';

    protected static ?string $pluralModelLabel = 'agencies';

    protected static ?string $recordTitleAttribute = 'name';

    // Staff logins belong to an agency, which manages them itself.
    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()->whereNull('agency_id');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Agency details')
                    ->schema([
                        TextInput::make('name')
                            ->required(),
                        TextInput::make('email')
                            ->required()
                            ->email()
                            ->unique(table: User::class, ignoreRecord: true),
                        TextInput::make('password')
                            ->required()
                            ->password()
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                            ->visible(fn ($livewire) => $livewire instanceof CreateUser)
                            ->rule(Password::default()),
                        TextInput::make('website')
                            ->placeholder('www.example.com'),
                        TextInput::make('phone')
                            ->tel()
                            ->prefix('+91'),
                        FileUpload::make('logo')
                            ->image()
                            ->directory('uploads/Logo')
                            ->uploadingMessage('Uploading Images...'),
                        Textarea::make('address')
                            ->maxLength(255)
                            ->rows(5),
                        TagsInput::make('highlights')
                            ->label('Why customers choose this agency')
                            ->placeholder('For example: Since 2002')
                            ->helperText('Shown on their customers\' package pages. Only add what is true for this agency.'),
                        Toggle::make('is_admin')
                            ->label('Admin access')
                            ->helperText('Can see and change every agency\'s records.')
                            ->onColor('success')
                            ->offColor('danger')

                    ])->columns(2),
                Section::make('Plan')
                    ->schema([
                        DatePicker::make('plan_ends_on')
                            ->label('Plan ends on')
                            ->native(false)
                            ->helperText('The last day they can make new packages. Saved packages and customer links keep working. Leave empty for no end date.'),
                        Toggle::make('starter_set')
                            ->label('Starter set')
                            ->helperText('Gives this agency the room prices, hotel photos, templates, cabs, ferries, entry fees, add-ons and water sports saved by admin accounts. Their own prices and photos are used first.'),
                    ])->columns(2),
                Section::make('Change password')
                    ->schema([
                        TextInput::make('new_password')
                            ->nullable()
                            ->password()
                            ->rule(Password::default()),
                        TextInput::make('new_password_confirmation')
                            ->password()
                            ->same('new_password')
                            ->requiredWith('new_password'),

                    ])->visible(fn ($livewire) => $livewire instanceof EditUser),



            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('website')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('custom_packages_count')
                    ->label('Custom packages')
                    ->counts('customPackages')
                    ->sortable(),
                TextColumn::make('plan_ends_on')
                    ->label('Plan ends')
                    ->date('d M Y')
                    ->placeholder('No end date')
                    ->color(fn (User $record) => $record->planEnded() ? 'danger' : null)
                    ->sortable(),
                Tables\Columns\IconColumn::make('starter_set')
                    ->label('Starter set')
                    ->boolean()
                    ->falseIcon('heroicon-o-minus')
                    ->falseColor('gray'),
                Tables\Columns\TextColumn::make('created_at')->label('Joined')->date('d M Y')
                    ->sortable(),
                ImageColumn::make('logo')
                    ->height(36),
                Tables\Columns\IconColumn::make('is_admin')
                    ->label('Admin access')
                    ->boolean(),


            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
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
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}

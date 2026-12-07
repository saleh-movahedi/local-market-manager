<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PriceHistoryResource\Pages;
use App\Filament\Resources\PriceHistoryResource\RelationManagers;
use App\Models\PriceHistory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PriceHistoryResource extends Resource
{
    protected static ?string $model = PriceHistory::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('priceable_type')
                    ->required(),
                Forms\Components\TextInput::make('priceable_id')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('price')
                    ->required()
                    ->numeric()
                    ->prefix('$'),
                Forms\Components\TextInput::make('cost_price')
                    ->numeric(),
                Forms\Components\TextInput::make('margin_percent')
                    ->numeric(),
                Forms\Components\TextInput::make('changed_by')
                    ->required()
                    ->numeric(),
                Forms\Components\Textarea::make('reason')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('priceable_type')
                    ->searchable(),
                Tables\Columns\TextColumn::make('priceable_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('price')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state, 0, '', ',')),

                Tables\Columns\TextColumn::make('cost_price')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 0, '', ',') : '—'),
                Tables\Columns\TextColumn::make('margin_percent')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('changed_by')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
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
            'index' => Pages\ListPriceHistories::route('/'),
            'create' => Pages\CreatePriceHistory::route('/create'),
            'edit' => Pages\EditPriceHistory::route('/{record}/edit'),
        ];
    }
}

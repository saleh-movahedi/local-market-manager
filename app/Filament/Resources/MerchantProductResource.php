<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MerchantProductResource\Pages;
use App\Filament\Resources\MerchantProductResource\RelationManagers;
use App\Models\MerchantProduct;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MerchantProductResource extends Resource
{
    protected static ?string $model = MerchantProduct::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'فروشندگان';

    protected static ?string $navigationLabel = 'محصولات فروشندگان';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('merchant_id')
                    ->label('فروشنده')
                    ->relationship('merchant', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('store_product_id')
                    ->label('محصول از فروشگاه مرجع')
                    ->relationship('storeProduct', 'product.name')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->product->name} | {$record->referenceStore->name} | {$record->ok_price} تومان")
                    ->getSearchResultsUsing(function (string $search) {
                        return \App\Models\StoreProduct::query()
                            ->whereHas('product', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('referenceStore', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                            ->with(['product', 'referenceStore'])
                            ->limit(20)
                            ->get()
                            ->mapWithKeys(fn ($record) => [$record->id => "{$record->product->name} | {$record->referenceStore->name} | {$record->ok_price} تومان"])
                            ->toArray();
                    })
                    ->live()
                    ->afterStateUpdated(function (?string $state, callable $set) {
                        if ($state) {
                            $storeProduct = \App\Models\StoreProduct::with('product', 'referenceStore')->find($state);
                            if ($storeProduct) {
                                $set('custom_price', $storeProduct->price);
                                $set('custom_ok_price', $storeProduct->ok_price);
                            }
                        }
                    }),

                Forms\Components\TextInput::make('quantity')
                    ->label('موجودی')
                    ->required()
                    ->numeric()
                    ->default(0),

                Forms\Components\TextInput::make('custom_price')
                    ->label('قیمت پایه (از فروشگاه مرجع)')
                    ->numeric()
                    ->prefix(' تومان')
                    ->disabled()
                    ->dehydrated(false)
                    ->step(1)
                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 0, '', ',') : null),

                Forms\Components\TextInput::make('custom_ok_price')
                    ->label('قیمت نهایی (قابل ویرایش)')
                    ->numeric()
                    ->prefix(' تومان')
                    ->required()
                    ->step(1)
                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 0, '', ',') : null),

                Forms\Components\TextInput::make('custom_discount')
                    ->label('تخفیف (%)')
                    ->numeric()
                    ->suffix('%')
                    ->minValue(0)
                    ->maxValue(100)
                    ->step(0.1)
                    ->default(0),

                Forms\Components\TextInput::make('margin_percent')
                    ->label('حاشیه سود (%)')
                    ->numeric()
                    ->suffix('%')
                    ->minValue(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('merchant.name')
                    ->label('مرچنت')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('storeProduct.product.name')
                    ->label('محصول')
                    ->searchable()
                    ->sortable()
                    ->limit(40),
                Tables\Columns\TextColumn::make('storeProduct.referenceStore.name')
                    ->label('فروشگاه مرجع')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('quantity')
                    ->label('موجودی')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('custom_price')
                    ->label('قیمت سفارشی')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 0, '', ',') : '—'),

                Tables\Columns\TextColumn::make('custom_ok_price')
                    ->label('قیمت نهایی سفارشی')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 0, '', ',') : '—'),
                Tables\Columns\TextColumn::make('custom_discount')
                    ->label('تخفیف سفارشی')
                    ->suffix('%')
                    ->sortable(),
                Tables\Columns\TextColumn::make('margin_percent')
                    ->label('حاشیه سود')
                    ->suffix('%')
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
            'index' => Pages\ListMerchantProducts::route('/'),
            'create' => Pages\CreateMerchantProduct::route('/create'),
            'edit' => Pages\EditMerchantProduct::route('/{record}/edit'),
        ];
    }
}
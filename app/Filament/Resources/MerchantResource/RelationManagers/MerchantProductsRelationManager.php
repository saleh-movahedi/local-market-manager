<?php

namespace App\Filament\Resources\MerchantResource\RelationManagers;

use App\Models\MerchantProduct;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MerchantProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'products';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $title = 'محصولات مرچنت';

    protected static ?string $modelLabel = 'محصول';

    protected static ?string $pluralModelLabel = 'محصولات';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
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

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\ImageColumn::make('storeProduct.product.thumbnail_url')
                    ->label('عکس')
                    ->size(40)
                    ->circular()
                    ->defaultImageUrl(url('/images/placeholder.png')),

                Tables\Columns\TextColumn::make('storeProduct.product.name')
                    ->label('محصول')
                    ->searchable()
                    ->sortable()
                    ->limit(40)
                    ->wrap(),

                Tables\Columns\TextColumn::make('storeProduct.referenceStore.name')
                    ->label('فروشگاه مرجع')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('quantity')
                    ->label('موجودی')
                    ->numeric()
                    ->sortable(),

                Tables\Columns\TextColumn::make('custom_price')
                    ->label('قیمت پایه')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 0, '', ',') : '—'),

                Tables\Columns\TextColumn::make('custom_ok_price')
                    ->label('قیمت نهایی')
                    ->sortable()
                    ->weight('bold')
                    ->color('success')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, '', ',')),

                Tables\Columns\TextColumn::make('custom_discount')
                    ->label('تخفیف')
                    ->suffix('%')
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('margin_percent')
                    ->label('حاشیه سود')
                    ->suffix('%')
                    ->sortable()
                    ->alignCenter(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MerchantProductResource\Pages;
use App\Filament\Resources\MerchantProductResource\RelationManagers;
use App\Models\MerchantProduct;
use App\Models\StoreProduct;
use App\Services\ImageCacheService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Eloquent\Scope;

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
                Forms\Components\Section::make('محصول')
                    ->schema([
                        Forms\Components\Select::make('merchant_id')
                            ->label('فروشنده')
                            ->relationship('merchant', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),

                        Forms\Components\Select::make('reference_store_product_id')
                            ->label('محصول از فروشگاه مرجع')
                            ->relationship('referenceStoreProduct', 'product.name')
                            ->searchable()
                            ->preload()
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->product->name} | {$record->referenceStore->name} | {$record->ok_price} تومان")
                            ->getSearchResultsUsing(function (string $search) {
                                return \App\Models\StoreProduct::query()
                                    ->whereHas('product', fn ($q) => $q->where('name', 'LIKE', "%{$search}%"))
                                    ->orWhereHas('referenceStore', fn ($q) => $q->where('name', 'LIKE', "%{$search}%"))
                                    ->orWhere('product.name', 'LIKE', "%{$search}%")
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
                                        $set('price', $storeProduct->price);
                                        $set('cost_price', $storeProduct->cost_price);
                                        $set('custom_ok_price', $storeProduct->ok_price);
                                        $set('custom_discount', $storeProduct->discount_percent ?? 0);
                                    }
                                }
                            }),

                        Forms\Components\TextInput::make('name')
                            ->label('نام محصول')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('sku')
                            ->label('کد کالا')
                            ->maxLength(100)
                            ->unique(ignoreRecord: true),

                        Forms\Components\TextInput::make('barcode')
                            ->label('بارکد')
                            ->maxLength(100),
                    ])->columns(2),

                Forms\Components\Section::make('قیمت و موجودی')
                    ->schema([
                        Forms\Components\TextInput::make('price')
                            ->label('قیمت پایه (تومان)')
                            ->numeric()
                            ->required()
                            ->prefix(' تومان')
                            ->step(1)
                            ->formatStateUsing(fn ($state) => $state ? number_format($state, 0, '', ',') : null),

                        Forms\Components\TextInput::make('cost_price')
                            ->label('بهای تمام‌شده (تومان)')
                            ->numeric()
                            ->prefix(' تومان')
                            ->step(1)
                            ->formatStateUsing(fn ($state) => $state ? number_format($state, 0, '', ',') : null),

                        Forms\Components\TextInput::make('custom_ok_price')
                            ->label('قیمت نهایی (تومان)')
                            ->numeric()
                            ->required()
                            ->prefix(' تومان')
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

                        Forms\Components\TextInput::make('quantity')
                            ->label('موجودی')
                            ->numeric()
                            ->default(0)
                            ->step(1),

                        Forms\Components\Select::make('supply_status')
                            ->label('وضعیت موجودی')
                            ->options([
                                'available' => 'موجود',
                                'low' => 'کم موجود',
                                'unavailable' => 'ناموجود',
                            ])
                            ->default('available'),

                        Forms\Components\TextInput::make('max_order_limit')
                            ->label('حداکثر تعداد سفارش')
                            ->numeric()
                            ->step(1),
                    ])->columns(3),

                Forms\Components\Section::make('توضیحات و عکس')
                    ->schema([
                        Forms\Components\Textarea::make('description')
                            ->label('توضیحات')
                            ->columnSpanFull()
                            ->rows(3),

                        Forms\Components\FileUpload::make('image_url')
                            ->label('تصویر محصول')
                            ->image()
                            ->directory('merchant-products')
                            ->imageResizeTargetWidth('800')
                            ->imageResizeTargetHeight('800')
                            ->imageResizeMode('contain')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\ImageColumn::make('image_url')
                    ->label('عکس')
                    ->size(50)
                    ->circular()
                    ->defaultImageUrl(url('/images/placeholder.png'))
                    ->getStateUsing(fn (MerchantProduct $record): ?string => app(ImageCacheService::class)->getCachedProductImageUrl($record->id)),

                Tables\Columns\TextColumn::make('name')
                    ->label('نام محصول')
                    ->searchable()
                    ->sortable()
                    ->limit(50)
                    ->wrap(),

                Tables\Columns\TextColumn::make('sku')
                    ->label('کد کالا')
                    ->searchable()
                    ->limit(30),

                Tables\Columns\TextColumn::make('merchant.name')
                    ->label('فروشنده')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('referenceStoreProduct.product.name')
                    ->label('محصول مرجع')
                    ->searchable()
                    ->limit(40)
                    ->wrap()
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('quantity')
                    ->label('موجودی')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('supply_status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'available' => 'موجود',
                        'low' => 'کم موجود',
                        'unavailable' => 'ناموجود',
                        default => $state,
                    })
                    ->colors([
                        'success' => 'available',
                        'warning' => 'low',
                        'danger' => 'unavailable',
                    ]),

                Tables\Columns\TextColumn::make('custom_ok_price')
                    ->label('قیمت نهایی')
                    ->sortable()
                    ->weight('bold')
                    ->color('success')
                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 0, '', ',') : '—'),

                Tables\Columns\TextColumn::make('created_at')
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
                Tables\Actions\DeleteAction::make(),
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
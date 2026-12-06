<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Models\OrderItem;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $recordTitleAttribute = 'id';

    protected static ?string $title = 'آیتم‌های سفارش';

    protected static ?string $modelLabel = 'آیتم';

    protected static ?string $pluralModelLabel = 'آیتم‌ها';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('merchant_id')
                    ->label('مرچنت')
                    ->relationship('merchant', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live(),

                Forms\Components\Select::make('merchant_product_id')
                    ->label('محصول مرچنت (از فروشگاه مرجع)')
                    ->relationship('merchantProduct', 'product.name')
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->product->name} | {$record->referenceStore->name} | {$record->ok_price} تومان")
                    ->visible(fn (Forms\Get $get) => $get('merchant_product_id') !== null || $get('store_product_id') === null),

                Forms\Components\Select::make('store_product_id')
                    ->label('محصول مستقیم از فروشگاه مرجع')
                    ->relationship('storeProduct', 'product.name')
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->product->name} | {$record->referenceStore->name} | {$record->ok_price} تومان")
                    ->visible(fn (Forms\Get $get) => $get('store_product_id') !== null || $get('merchant_product_id') === null),

                Forms\Components\Select::make('local_product_id')
                    ->label('محصول محلی/اختصاصی مرچنت')
                    ->relationship('localProduct', 'name')
                    ->searchable()
                    ->preload()
                    ->nullable(),

                Forms\Components\TextInput::make('quantity')
                    ->label('مقدار')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->default(1),

                Forms\Components\TextInput::make('unit_price')
                    ->label('قیمت واحد پایه')
                    ->required()
                    ->numeric()
                    ->prefix(' تومان')
                    ->minValue(0),

                Forms\Components\TextInput::make('unit_ok_price')
                    ->label('قیمت واحد با تخفیف')
                    ->required()
                    ->numeric()
                    ->prefix(' تومان')
                    ->minValue(0),

                Forms\Components\TextInput::make('discount_percent')
                    ->label('تخفیف (%)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->step(0.1)
                    ->default(0)
                    ->suffix('%'),

                Forms\Components\TextInput::make('line_total')
                    ->label('مبلغ کل')
                    ->numeric()
                    ->prefix(' تومان')
                    ->dehydrated(false),

                Forms\Components\Select::make('status')
                    ->label('وضعیت')
                    ->options([
                        'pending' => 'در انتظار',
                        'confirmed' => 'تایید شده',
                        'packed' => 'بسته‌بندی شده',
                        'shipped' => 'ارسال شده',
                        'delivered' => 'تحویل داده شده',
                        'cancelled' => 'لغو شده',
                        'returned' => 'مرجوعی',
                    ])
                    ->default('pending')
                    ->required()
                    ->native(false),

                Forms\Components\Textarea::make('note')
                    ->label('یادداشت')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('merchant.name')
                    ->label('مرچنت')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                Tables\Columns\ImageColumn::make('storeProduct.product.thumbnail_url')
                    ->label('عکس')
                    ->size(40)
                    ->circular()
                    ->defaultImageUrl(url('/images/placeholder.png')),

                Tables\Columns\TextColumn::make('storeProduct.product.name')
                    ->label('محصول (فروشگاه مرجع)')
                    ->searchable()
                    ->sortable()
                    ->limit(50)
                    ->wrap()
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('merchantProduct.product.name')
                    ->label('محصول مرچنت')
                    ->searchable()
                    ->sortable()
                    ->limit(50)
                    ->wrap()
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('localProduct.name')
                    ->label('محصول محلی')
                    ->searchable()
                    ->sortable()
                    ->limit(50)
                    ->wrap()
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('quantity')
                    ->label('مقدار')
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('unit_price')
                    ->label('قیمت پایه')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state, 0, '', ',')),

                Tables\Columns\TextColumn::make('unit_ok_price')
                    ->label('قیمت با تخفیف')
                    ->sortable()
                    ->weight('bold')
                    ->color('success')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, '', ',')),

                Tables\Columns\TextColumn::make('discount_percent')
                    ->label('تخفیف')
                    ->suffix('%')
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('line_total')
                    ->label('مبلغ کل')
                    ->sortable()
                    ->weight('bold')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, '', ','))
                    ->color('primary'),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('وضعیت')
                    ->colors([
                        'warning' => 'pending',
                        'info' => 'confirmed',
                        'primary' => 'packed',
                        'secondary' => 'shipped',
                        'success' => 'delivered',
                        'danger' => 'cancelled',
                        'gray' => 'returned',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'در انتظار',
                        'confirmed' => 'تایید شده',
                        'packed' => 'بسته‌بندی',
                        'shipped' => 'ارسال شده',
                        'delivered' => 'تحویل داده شده',
                        'cancelled' => 'لغو شده',
                        'returned' => 'مرجوعی',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('ایجاد شده')
                    ->dateTime('Y/m/d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'در انتظار',
                        'confirmed' => 'تایید شده',
                        'packed' => 'بسته‌بندی شده',
                        'shipped' => 'ارسال شده',
                        'delivered' => 'تحویل داده شده',
                        'cancelled' => 'لغو شده',
                        'returned' => 'مرجوعی',
                    ])
                    ->label('وضعیت'),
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
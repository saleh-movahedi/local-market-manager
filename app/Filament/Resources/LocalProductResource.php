<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LocalProductResource\Pages;
use App\Filament\Resources\LocalProductResource\RelationManagers;
use App\Models\LocalProduct;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class LocalProductResource extends Resource
{
    protected static ?string $model = LocalProduct::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'کالای فروشندگان';

    protected static ?string $navigationLabel = 'کالای محلی';

    protected static ?string $pluralLabel = 'کالای محلی';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('اطلاعات پایه')
                    ->schema([
                        Forms\Components\Select::make('merchant_id')
                            ->label('فروشنده')
                            ->relationship('merchant', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),

                        Forms\Components\TextInput::make('name')
                            ->label('نام محصول')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('slug')
                            ->label('اسلک')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        Forms\Components\FileUpload::make('image_url')
                            ->label('تصویر')
                            ->image()
                            ->directory('local-products')
                            ->imageResizeTargetWidth('800')
                            ->imageResizeTargetHeight('800')
                            ->imageResizeMode('contain')
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('sku')
                            ->label('SKU (کد داخلی)')
                            ->maxLength(100)
                            ->unique(ignoreRecord: true),

                        Forms\Components\TextInput::make('barcode')
                            ->label('بارکد')
                            ->maxLength(100)
                            ->unique(ignoreRecord: true),

                        Forms\Components\FileUpload::make('attributes')
                            ->label('ویژگی‌ها (JSON)')
                            ->acceptedFileTypes(['application/json'])
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('قیمت‌گذاری')
                    ->schema([
                        Forms\Components\TextInput::make('price')
                            ->label('قیمت فروش')
                            ->required()
                            ->numeric()
                            ->prefix(' تومان')
                            ->step(100)
                            ->minValue(0),

                        Forms\Components\TextInput::make('cost_price')
                            ->label('بهای تمام‌شده')
                            ->numeric()
                            ->prefix(' تومان')
                            ->minValue(0)
                            ->placeholder('اختیاری - برای محاسبه حاشیه سود'),

                        Forms\Components\TextInput::make('margin_percent')
                            ->label('حاشیه سود (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(1000)
                            ->step(0.1)
                            ->suffix('%')
                            ->placeholder('محاسبه می‌شود اگر بهای تمام‌شده وارد شود'),

                        Forms\Components\TextInput::make('vat_rate')
                            ->label('نرخ مالیات (%)')
                            ->numeric()
                            ->default(9)
                            ->minValue(0)
                            ->maxValue(100)
                            ->step(0.1)
                            ->suffix('%'),
                    ])->columns(3),

                Forms\Components\Section::make('موجودی و وضعیت')
                    ->schema([
                        Forms\Components\TextInput::make('quantity')
                            ->label('موجودی انبار')
                            ->required()
                            ->numeric()
                            ->default(0)
                            ->minValue(0),

                        Forms\Components\Select::make('supply_status')
                            ->label('وضعیت موجودی')
                            ->options([
                                'available' => 'موجود',
                                'unavailable' => 'ناموجود',
                                'low' => 'کم موجود',
                            ])
                            ->default('available')
                            ->required()
                            ->native(false),

                        Forms\Components\TextInput::make('max_order_limit')
                            ->label('حداکثر سفارش در خرید')
                            ->numeric()
                            ->default(5)
                            ->minValue(1),

                        Forms\Components\TextInput::make('vat_rate')
                            ->label('نرخ مالیات (%)')
                            ->numeric()
                            ->default(9)
                            ->minValue(0)
                            ->maxValue(100)
                            ->step(0.1)
                            ->suffix('%'),
                    ])->columns(4),

                Forms\Components\Section::make('توضیحات و ویژگی‌ها')
                    ->schema([
                        Forms\Components\Textarea::make('description')
                            ->label('توضیحات')
                            ->columnSpanFull()
                            ->rows(3),

                        Forms\Components\KeyValue::make('attributes')
                            ->label('ویژگی‌های محصول')
                            ->keyLabel('ویژگی')
                            ->valueLabel('مقدار')
                            ->columnSpanFull(),
                    ])->columnSpanFull(),

                Forms\Components\Section::make('اطلاعات سیستمی')
                    ->schema([
                        Forms\Components\Hidden::make('created_by')
                            ->default(auth()->id()),

                        Forms\Components\Hidden::make('updated_by')
                            ->default(auth()->id()),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image_url')
                    ->label('عکس')
                    ->size(50)
                    ->circular()
                    ->defaultImageUrl(url('/images/placeholder.png')),

                Tables\Columns\TextColumn::make('name')
                    ->label('نام')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->limit(50)
                    ->wrap(),

                Tables\Columns\TextColumn::make('merchant.name')
                    ->label('فروشنده')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('price')
                    ->label('قیمت')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format($state, 0, '', ',')),

                Tables\Columns\TextColumn::make('cost_price')
                    ->label('بهای تمام‌شده')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('—')
                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 0, '', ',') : '—'),

                Tables\Columns\TextColumn::make('margin_percent')
                    ->label('حاشیه سود')
                    ->suffix('%')
                    ->sortable()
                    ->color(fn (string $state): string => match (true) {
                        (float)$state >= 30 => 'success',
                        (float)$state >= 15 => 'warning',
                        default => 'danger',
                    })
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('quantity')
                    ->label('موجودی')
                    ->sortable()
                    ->color(fn (int $state): string => match (true) {
                        $state === 0 => 'danger',
                        $state < 10 => 'warning',
                        default => 'success',
                    }),

                Tables\Columns\BadgeColumn::make('supply_status')
                    ->label('وضعیت')
                    ->colors([
                        'success' => 'available',
                        'danger' => 'unavailable',
                        'warning' => 'low',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'available' => 'موجود',
                        'unavailable' => 'ناموجود',
                        'low' => 'کم موجود',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('created_by_name')
                    ->label('ایجادکننده')
                    ->getStateUsing(fn ($record) => $record->createdBy?->name ?? '—')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('ایجاد شده')
                    ->dateTime('Y/m/d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('deleted_at')
                    ->label('حذف شده')
                    ->dateTime('Y/m/d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('merchant_id')
                    ->relationship('merchant', 'name')
                    ->label('فروشنده'),

                Tables\Filters\SelectFilter::make('supply_status')
                    ->options([
                        'available' => 'موجود',
                        'unavailable' => 'ناموجود',
                        'low' => 'کم موجود',
                    ])
                    ->label('وضعیت موجودی'),

                Tables\Filters\Filter::make('low_stock')
                    ->label('موجودی کم (زیر 10)')
                    ->query(fn (Builder $query) => $query->where('quantity', '<', 10)
                        ->where('supply_status', '!=', 'unavailable')),

                Tables\Filters\Filter::make('out_of_stock')
                    ->label('ناموجود')
                    ->query(fn (Builder $query) => $query->where('supply_status', 'unavailable')),

                Tables\Filters\Filter::make('no_cost_price')
                    ->label('بدون بهای تمام‌شده')
                    ->query(fn (Builder $query) => $query->whereNull('cost_price')),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('add_price_history')
                    ->label('ثبت تغییر قیمت')
                    ->icon('heroicon-o-plus-circle')
                    ->form([
                        Forms\Components\TextInput::make('price')
                            ->label('قیمت جدید')
                            ->required()
                            ->numeric()
                            ->prefix(' تومان'),
                        Forms\Components\TextInput::make('cost_price')
                            ->label('بهای تمام‌شده (اختیاری)')
                            ->numeric()
                            ->prefix(' تومان'),
                        Forms\Components\TextInput::make('margin_percent')
                            ->label('حاشیه سود (%)')
                            ->numeric()
                            ->step(0.1),
                        Forms\Components\Textarea::make('reason')
                            ->label('دلیل تغییر')
                            ->rows(2),
                    ])
                    ->action(function (array $data, LocalProduct $record): void {
                        $record->priceHistories()->create([
                            'price' => $data['price'],
                            'cost_price' => $data['cost_price'] ?? null,
                            'margin_percent' => $data['margin_percent'] ?? null,
                            'changed_by' => auth()->id(),
                            'reason' => $data['reason'] ?? 'تغییر قیمت دستی',
                        ]);

                        $record->update([
                            'price' => $data['price'],
                            'cost_price' => $data['cost_price'] ?? $record->cost_price,
                            'margin_percent' => $data['margin_percent'] ?? $record->margin_percent,
                        ]);
                    })
                    ->color('success')
                    ->icon('heroicon-o-plus-circle')
                    ->label('ثبت تغییر قیمت'),

                Tables\Actions\Action::make('view_history')
                    ->label('تاریخچه قیمت')
                    ->icon('heroicon-o-clock')
                    ->color('info')
                    ->modalHeading('تاریخچه قیمت')
                    ->modalWidth('lg')
                    ->modalContent(fn (LocalProduct $record) => view('filament.resources.local-product-resource.partials.price-history', ['record' => $record]))
                    ->color('info'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),

                    Tables\Actions\BulkAction::make('activate')
                        ->label('فعال‌سازی')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn (Collection $records) => $records->each->update(['supply_status' => 'available']))
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('غیرفعال‌سازی')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->action(fn (Collection $records) => $records->each->update(['supply_status' => 'unavailable']))
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\BulkAction::make('apply_margin')
                        ->label('اعمال حاشیه سود')
                        ->icon('heroicon-o-calculator')
                        ->color('success')
                        ->form([
                            Forms\Components\TextInput::make('margin_percent')
                                ->label('حاشیه سود (%)')
                                ->required()
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(1000)
                                ->step(0.1)
                                ->suffix('%')
                                ->default(20),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $margin = $data['margin_percent'] / 100;
                            foreach ($records as $record) {
                                if ($record->cost_price) {
                                    $okPrice = round($record->cost_price * (1 + $margin));
                                    $record->update([
                                        'price' => $okPrice,
                                        'margin_percent' => $data['margin_percent'],
                                    ]);
                                }
                            }
                            \Filament\Notifications\Notification::make()
                                ->title('حاشیه سود به ' . $records->count() . ' محصول اعمال شد')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion()
                        ->requiresConfirmation(),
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
            'index' => Pages\ListLocalProducts::route('/'),
            'create' => Pages\CreateLocalProduct::route('/create'),
            'edit' => Pages\EditLocalProduct::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use App\Models\Order;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $recordTitleAttribute = 'order_number';

    protected static ?string $title = 'سفارشات مشتری';

    protected static ?string $modelLabel = 'سفارش';

    protected static ?string $pluralModelLabel = 'سفارشات';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('order_number')
                    ->label('شماره سفارش')
                    ->disabled()
                    ->dehydrated(false),

                Forms\Components\Select::make('status')
                    ->label('وضعیت')
                    ->options([
                        'pending' => 'در انتظار تایید',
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

                Forms\Components\TextInput::make('subtotal')
                    ->label('مبلغ کالاها')
                    ->required()
                    ->numeric()
                    ->prefix(' تومان')
                    ->step(100)
                    ->default(0),

                Forms\Components\TextInput::make('discount_amount')
                    ->label('مبلغ تخفیف')
                    ->numeric()
                    ->prefix(' تومان')
                    ->step(100)
                    ->default(0),

                Forms\Components\TextInput::make('tax_amount')
                    ->label('مالیات')
                    ->numeric()
                    ->prefix(' تومان')
                    ->step(100)
                    ->default(0),

                Forms\Components\TextInput::make('shipping_amount')
                    ->label('هزینه ارسال')
                    ->numeric()
                    ->prefix(' تومان')
                    ->step(100)
                    ->default(0),

                Forms\Components\TextInput::make('total_amount')
                    ->label('مبلغ نهایی')
                    ->required()
                    ->numeric()
                    ->prefix(' تومان')
                    ->step(100)
                    ->default(0),

                Forms\Components\Textarea::make('shipping_address')
                    ->label('آدرس ارسال')
                    ->columnSpanFull()
                    ->rows(3),

                Forms\Components\Textarea::make('customer_note')
                    ->label('توضیح مشتری')
                    ->columnSpanFull()
                    ->rows(2),

                Forms\Components\Textarea::make('internal_note')
                    ->label('یادداشت داخلی')
                    ->columnSpanFull()
                    ->rows(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('order_number')
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('شماره سفارش')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold')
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
                        'delivered' => 'تحویل شده',
                        'cancelled' => 'لغو شده',
                        'returned' => 'مرجوعی',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('total_amount')
                    ->label('مبلغ نهایی')
                    ->sortable()
                    ->weight('bold')
                    ->color('success')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, '', ',')),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاریخ سفارش')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('confirmed_at')
                    ->label('تایید شده')
                    ->dateTime('Y/m/d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'در انتظار',
                        'confirmed' => 'تایید شده',
                        'packed' => 'بسته‌بندی',
                        'shipped' => 'ارسال شده',
                        'delivered' => 'تحویل شده',
                        'cancelled' => 'لغو شده',
                        'returned' => 'مرجوعی',
                    ])
                    ->label('وضعیت'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
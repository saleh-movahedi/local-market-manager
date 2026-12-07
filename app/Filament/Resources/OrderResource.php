<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers;
use App\Models\Order;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'ستاد';
    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'سفارشات';

    protected static ?string $pluralLabel = 'سفارشات';

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status', 'pending')->count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('اطلاعات سفارش')
                    ->schema([
                        Forms\Components\TextInput::make('order_number')
                            ->label('شماره سفارش')
                            ->disabled()
                            ->dehydrated(false),

                        Forms\Components\Select::make('customer_id')
                            ->label('مشتری')
                            ->relationship('customer', 'name')
                            ->searchable()
                            ->preload()
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->name} | {$record->mobile}")
                            ->required()
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search) => \App\Models\Customer::where('name', 'like', "%{$search}%")
                                ->orWhere('mobile', 'like', "%{$search}%")
                                ->limit(20)
                                ->pluck('name', 'id')
                                ->toArray())
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->name} | {$record->mobile} | {$record->city}")
                            ->required()
                            ->searchable()
                            ->placeholder('جستجوی مشتری با نام یا موبایل...')
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('شماره سفارش')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('شماره سفارش کپی شد')
                    ->weight('bold')
                    ->color('primary'),

                Tables\Columns\TextColumn::make('customer.name')
                    ->label('مشتری')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn ($record) => $record->customer?->name ?? '—'),

                Tables\Columns\TextColumn::make('customer.mobile')
                    ->label('موبایل مشتری')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->formatStateUsing(fn (string $state): string => substr_replace($state, ' ', 3, 0)),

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

                Tables\Filters\Filter::make('today')
                    ->label('امروز')
                    ->query(fn (Builder $query) => $query->whereDate('created_at', today())),

                Tables\Filters\Filter::make('last_week')
                    ->label('هفته گذشته')
                    ->query(fn (Builder $query) => $query->where('created_at', '>=', now()->subWeek())),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('change_status')
                    ->label('تغییر وضعیت')
                    ->icon('heroicon-o-arrow-path')
                    ->form([
                        Forms\Components\Select::make('status')
                            ->label('وضعیت جدید')
                            ->options([
                                'pending' => 'در انتظار تایید',
                                'confirmed' => 'تایید شده',
                                'packed' => 'بسته‌بندی شده',
                                'shipped' => 'ارسال شده',
                                'delivered' => 'تحویل داده شده',
                                'cancelled' => 'لغو شده',
                                'returned' => 'مرجوعی',
                            ])
                            ->required(),
                    ])
                    ->action(function (array $data, Order $record) {
                        $record->update(['status' => $data['status']]);
                        if ($data['status'] === 'confirmed') {
                            $record->confirmed_at = now();
                            $record->save();
                        }
                        if ($data['status'] === 'delivered') {
                            $record->delivered_at = now();
                            $record->save();
                        }
                    })
                    ->color('primary')
                    ->requiresConfirmation(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('confirm')
                        ->label('تایید سفارشات')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn (Collection $records) => $records->each->update([
                            'status' => 'confirmed',
                            'confirmed_at' => now(),
                        ]))
                        ->deselectRecordsAfterCompletion()
                        ->requiresConfirmation(),

                    Tables\Actions\BulkAction::make('cancel')
                        ->label('لغو سفارشات')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'cancelled']))
                        ->deselectRecordsAfterCompletion()
                        ->requiresConfirmation(),

                    Tables\Actions\BulkAction::make('print')
                        ->label('چاپ سفارشات')
                        ->icon('heroicon-o-printer')
                        ->color('info')
                        ->action(function (Collection $records) {
                            // TODO: Generate PDF
                            \Filament\Notifications\Notification::make()
                                ->title('چاپ سفارشات در توسعه است')
                                ->warning()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
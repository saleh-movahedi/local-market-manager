<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Customer;
use App\Models\Order;
use Filament\Forms;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Actions\Action as TableAction;
use Illuminate\Database\Eloquent\Builder;

class OrderQuickStartWidget extends TableWidget
{
    protected static ?string $heading = 'سفارش‌های اخیر';

    protected static ?int $sort = 1;

    protected int | string | array $columnSpan = 'full';

    public function getTableQuery(): Builder
    {
        return Order::query()->with('customer')->latest();
    }

    protected function getTableHeaderActions(): array
    {
        return [
            TableAction::make('create_order')
                ->label('سفارش جدید')
                ->icon('heroicon-o-shopping-bag')
                ->color('primary')
                ->form([
                    Section::make('جستجوی مشتری برای سفارش جدید')
                        ->schema([
                            TextInput::make('mobile')
                                ->label('شماره موبایل')
                                ->tel()
                                ->required()
                                ->maxLength(11)
                                ->placeholder('۰۹xxxxxxxxx')
                                ->prefix('۰۹')
                                ->live(debounce: 500)
                                ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                    $mobile = $state;
                                    if (strlen($mobile) === 11) {
                                        $customer = \App\Models\Customer::where('mobile', $mobile)->first();
                                        if (!$customer) {
                                            \Filament\Notifications\Notification::make()
                                                ->title('مشتری یافت نشد')
                                                ->body('این شماره در سیستم وجود ندارد. می‌توانید مشتری جدید بسازید.')
                                                ->warning()
                                                ->send();
                                            \Filament\Facades\Filament::getLivewire()->setFieldValue('show_create_button', true);
                                        } else {
                                            \Filament\Facades\Filament::getLivewire()->setFieldValue('show_create_button', false);
                                        }
                                    }
                                }),
                        ])->columns(1),
                ])
                ->action(function (array $data, callable $get) {
                    $mobile = $data['mobile'];
                    $customer = Customer::where('mobile', $data['mobile'])->first();

                    if ($customer) {
                        return redirect()->route('filament.admin.resources.customers.view', $customer);
                    }
                    return redirect()->route('filament.admin.resources.customers.create', ['mobile' => $mobile]);
                })
                ->modalHeading('ثبت سفارش جدید')
                ->modalSubmitActionLabel('جستجو و ثبت سفارش')
                ->modalWidth('md'),
        ];
    }

    public function getTableColumns(): array
    {
        return [
            TextColumn::make('order_number')
                ->label('شماره سفارش')
                ->searchable()
                ->weight('medium')
                ->copyable(),

            TextColumn::make('customer.name')
                ->label('مشتری')
                ->searchable()
                ->weight('medium')
                ->formatStateUsing(fn ($record) => $record->customer?->name ?? '—'),

            TextColumn::make('customer.mobile')
                ->label('موبایل')
                ->searchable()
                ->formatStateUsing(fn (string $state): string => substr_replace($state, ' ', 3, 0))
                ->copyable(),

            TextColumn::make('status')
                ->label('وضعیت')
                ->badge()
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

            TextColumn::make('total_amount')
                ->label('مبلغ نهایی')
                ->sortable()
                ->weight('bold')
                ->color('success')
                ->formatStateUsing(fn ($state) => number_format($state, 0, '', ',')),

            TextColumn::make('created_at')
                ->label('تاریخ سفارش')
                ->dateTime('Y/m/d H:i')
                ->sortable(),
        ];
    }

    public function getTableActions(): array
    {
        return [
            TableAction::make('view')
                ->label('مشاهده')
                ->icon('heroicon-o-eye')
                ->url(fn (Order $record) => route('filament.admin.resources.orders.edit', $record))
                ->color('primary'),
        ];
    }

    public function getTableFilters(): array
    {
        return [
            SelectFilter::make('status')
                ->label('وضعیت')
                ->options([
                    'pending' => 'در انتظار',
                    'confirmed' => 'تایید شده',
                    'packed' => 'بسته‌بندی',
                    'shipped' => 'ارسال شده',
                    'delivered' => 'تحویل شده',
                    'cancelled' => 'لغو شده',
                    'returned' => 'مرجوعی',
                ])
                ->native(false),
        ];
    }

    public function getTableHeading(): string
    {
        return 'سفارش‌های اخیر';
    }

    protected function getTableEmptyStateHeading(): ?string
    {
        return 'هیچ سفارشی یافت نشد';
    }
}
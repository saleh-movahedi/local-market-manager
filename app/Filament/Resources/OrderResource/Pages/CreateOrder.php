<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Customer;
use Filament\Actions;
use Filament\Forms\Components\Placeholder;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    public ?int $customerId = null;

    public function mount(): void
    {
        $this->customerId = request()->query('customer');
        parent::mount();
    }

    protected function getFormActions(): array
    {
        return [
            Actions\Action::make('create')
                ->label('ثبت سفارش')
                ->submit('create'),
            Actions\Action::make('cancel')
                ->label('انصراف')
                ->url(fn () => route('filament.admin.resources.customers.index'))
                ->color('gray'),
        ];
    }

    public function form(\Filament\Forms\Form $form): \Filament\Forms\Form
    {
        $schema = [
            // If customerId is provided, show customer info as placeholder
            $this->customerId
                ? Placeholder::make('customer_info')
                    ->label('مشتری')
                    ->content(function () {
                        $customer = Customer::find($this->customerId);
                        return $customer ? "{$customer->name} | {$customer->mobile}" : 'مشتری یافت نشد';
                    })
                    ->columnSpanFull()
                : \Filament\Forms\Components\Select::make('customer_id')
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
        ];

        return $form->schema($schema);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $customerId = $this->customerId ?? $data['customer_id'] ?? null;

        if (!$customerId) {
            Notification::make()
                ->title('خطا')
                ->body('مشتری انتخاب نشده است')
                ->danger()
                ->send();
            return null;
        }

        $customer = Customer::findOrFail($customerId);

        $order = \App\Models\Order::create([
            'order_number' => 'ORD-' . date('Ymd') . '-' . str_pad(random_int(1, 999999), 6, '0', STR_PAD_LEFT),
            'customer_id' => $customerId,
            'status' => 'pending',
            'subtotal' => 0,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'shipping_amount' => 0,
            'service_fee' => 0,
            'courier_fee' => 0,
            'total_amount' => 0,
            'shipping_address' => [],
        ]);

        Notification::make()
            ->title('سفارش ایجاد شد')
            ->body("اکنون می‌توانید آیتم‌ها را اضافه کنید")
            ->success()
            ->send();

        return $order;
    }

    protected function getRedirectUrl(): string
    {
        return route('filament.admin.resources.orders.edit', ['record' => $this->record]);
    }
}
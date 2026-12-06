<?php

namespace App\Filament\Resources\ReferenceStoreResource\Pages;

use App\Filament\Resources\ReferenceStoreResource;
use App\Services\OkalaStoreService;
use Filament\Actions;
use Filament\Forms\Components;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListReferenceStores extends ListRecords
{
    protected static string $resource = ReferenceStoreResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('import_from_url')
                ->label('وارد کردن از URL')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('info')
                ->form([
                    Components\TextInput::make('url')
                        ->label('لینک فروشگاه در اوکالا')
                        ->placeholder('https://www.okala.com/store/51628')
                        ->required()
                        ->url()
                        ->helperText('لینک فروشگاه در اوکالا را وارد کنید (مثال: https://www.okala.com/store/51628)'),
                ])
                ->action(function (array $data) {
                    try {
                        $service = new \App\Services\OkalaStoreService();
                        $store = $service->createOrUpdateFromUrl($data['url']);
                        if ($store) {
                            Notification::make()
                                ->title("فروشگاه {$store->name} با موفقیت ثبت/بروزرسانی شد")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('نتوانست اطلاعات فروشگاه را استخراج کند')
                                ->danger()
                                ->send();
                        }
                    } catch (\Exception $e) {
                        Notification::make()
                            ->title('خطا در پردازش: ' . $e->getMessage())
                            ->danger()
                            ->send();
                    }
                })
                ->requiresConfirmation()
                ->modalHeading('افزودن فروشگاه مرجع از URL')
                ->modalDescription('لینک فروشگاه در اوکالا را وارد کنید تا به طور خودکار اطلاعات استخراج و ذخیره شود.')
                ->modalSubmitActionLabel('افزودن/بروزرسانی'),

            Actions\CreateAction::make(),
        ];
    }
}

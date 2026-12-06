<?php

namespace App\Filament\Resources\ReferenceStoreResource\Pages;

use App\Filament\Resources\ReferenceStoreResource;
use Filament\Actions;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Resources\Pages\ViewRecord;
use App\Jobs\SyncStoreProducts;
use App\Services\OkalaStoreService;

class ViewReferenceStore extends ViewRecord
{
    protected static string $resource = ReferenceStoreResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('sync')
                ->label('سینک محصولات')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('سینک محصولات')
                ->modalDescription('محصولات این فروشگاه مرجع از API دریافت و در مخزن ذخیره می‌شوند. پیشرفت به صورت لحظه‌ای نمایش داده می‌شود.')
                ->modalSubmitActionLabel('شروع سینک')
                ->modalCancelActionLabel('انصراف')
                ->action(function () {
                    $record = $this->record;
                    \App\Jobs\SyncStoreProducts::dispatch($record->id);
                    FilamentNotification::make()
                        ->title('سینک شروع شد')
                        ->body('صفحه پیشرفت سینک باز می‌شود...')
                        ->success()
                        ->send();
                    return redirect()->route('filament.admin.resources.reference-stores.sync-progress', ['record' => $this->record->id]);
                }),
            Actions\EditAction::make(),
        ];
    }
}
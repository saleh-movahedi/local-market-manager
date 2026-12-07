<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReferenceStoreResource\Pages;
use App\Filament\Resources\ReferenceStoreResource\RelationManagers;
use App\Models\ReferenceStore;
use App\Services\OkalaStoreService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Collection;
use Filament\Forms\Components;
use Filament\Notifications\Notification;
use Filament\Tables\Actions;
use Filament\Tables\Columns;
use Filament\Tables\Filters;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\BulkAction;
use Filament\Tables\Actions\Action;
use Filament\Tables\Filters\SelectFilter;

class ReferenceStoreResource extends Resource
{
    protected static ?string $model = ReferenceStore::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationGroup = 'فروشگاه‌های مرجع (منبع داده)';

    protected static ?string $navigationLabel = 'فروشگاه‌های مرجع';

    protected static ?string $pluralLabel = 'فروشگاه‌های مرجع';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('اطلاعات پایه')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('نام فروشگاه')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('code')
                            ->label('کد در سیستم منبع')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),
                        Forms\Components\TextInput::make('url')
                            ->label('آدرس فروشگاه')
                            ->url()
                            ->maxLength(500),
                        Forms\Components\Select::make('type')
                            ->label('نوع منبع')
                            ->options([
                                'okala' => 'اوکالا',
                                'afagh_koroush' => 'افق کوروش',
                                'custom' => 'سایر',
                            ])
                            ->default('okala')
                            ->required()
                            ->native(false),
                        Forms\Components\Toggle::make('is_active')
                            ->label('فعال')
                            ->default(true),
                        Forms\Components\KeyValue::make('meta')
                            ->label('تنظیمات API / متادیتا')
                            ->keyLabel('کلید')
                            ->valueLabel('مقدار')
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('تنظیمات سینک')
                    ->schema([
                        Forms\Components\DateTimePicker::make('last_synced_at')
                            ->label('آخرین سینک')
                            ->disabled(),
                    ])->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('logo_url')
                    ->label('لوگو')
                    ->size(40)
                    ->circular()
                    ->defaultImageUrl(url('/images/placeholder.png')),
                Tables\Columns\TextColumn::make('name')
                    ->label('نام فروشگاه')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('code')
                    ->label('کد فروشگاه')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('کد کپی شد'),
                Tables\Columns\BadgeColumn::make('type')
                    ->label('نوع')
                    ->colors([
                        'primary' => 'okala',
                        'warning' => 'afagh_koroush',
                        'gray' => 'custom',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'okala' => 'اوکالا',
                        'afagh_koroush' => 'افق کوروش',
                        'custom' => 'سایر',
                        default => $state,
                    }),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('وضعیت')
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),
                Tables\Columns\TextColumn::make('last_synced_at')
                    ->label('آخرین سینک')
                    ->dateTime('Y/m/d H:i')
                    ->sortable()
                    ->placeholder('هرگز'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('ایجاد شده')
                    ->dateTime('Y/m/d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'okala' => 'اوکالا',
                        'afagh_koroush' => 'افق کوروش',
                        'custom' => 'سایر',
                    ])
                    ->label('نوع منبع'),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('وضعیت فعال')
                    ->trueLabel('فقط فعال')
                    ->falseLabel('فقط غیرفعال')
                    ->native(false),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('sync')
                    ->label('سینک')
                    ->icon('heroicon-o-arrow-path')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('سینک محصولات')
                    ->modalDescription('محصولات این فروشگاه مرجع از API دریافت و در مخزن ذخیره می‌شوند.')
                    ->action(function (ReferenceStore $record) {
                        \App\Jobs\SyncAllStoresProducts::dispatch();
                        \Filament\Notifications\Notification::make()
                            ->title('سینک به صف اضافه شد')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('sync_selected')
                        ->label('سینک انتخاب‌ها')
                        ->icon('heroicon-o-arrow-path')
                        ->color('primary')
                        ->action(function (Collection $records) {
                            foreach ($records as $record) {
                                \App\Jobs\SyncAllStoresProducts::dispatch()->onQueue('sync');
                            }
                            \Filament\Notifications\Notification::make()
                                ->title('سینک برای ' . $records->count() . ' فروشگاه ارسال شد')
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
            'index' => Pages\ListReferenceStores::route('/'),
            'create' => Pages\CreateReferenceStore::route('/create'),
            'edit' => Pages\EditReferenceStore::route('/{record}/edit'),
            'view' => Pages\ViewReferenceStore::route('/{record}'),
        ];
    }
}

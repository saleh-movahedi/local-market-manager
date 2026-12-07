<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogResource\Pages;
use App\Filament\Resources\AuditLogResource\RelationManagers;
use App\Models\AuditLog;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'سیستم و لاگ‌ها';

    protected static ?string $navigationLabel = 'لاگ‌های تغییرات';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->label('کاربر')
                    ->relationship('user', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),

                Forms\Components\Select::make('action')
                    ->label('عملیات')
                    ->options([
                        'create' => 'ایجاد',
                        'update' => 'ویرایش',
                        'delete' => 'حذف',
                        'sync' => 'سینک',
                        'price_change' => 'تغییر قیمت',
                        'status_change' => 'تغییر وضعیت',
                    ])
                    ->required()
                    ->native(false),

                Forms\Components\Select::make('model_type')
                    ->label('نوع مدل')
                    ->options([
                        'App\Models\LocalProduct' => 'کالای محلی',
                        'App\Models\StoreProduct' => 'محصول فروشگاه مرجع',
                        'App\Models\Merchant' => 'فروشنده',
                        'App\Models\Store' => 'فروشگاه مرجع',
                        'App\Models\Category' => 'دسته‌بندی',
                        'App\Models\MerchantProduct' => 'محصول فروشنده',
                    ])
                    ->required()
                    ->searchable()
                    ->preload()
                    ->native(false),

                Forms\Components\TextInput::make('model_id')
                    ->label('شناسه رکورد')
                    ->numeric(),

                Forms\Components\Textarea::make('old_values')
                    ->label('مقادیر قبلی')
                    ->columnSpanFull()
                    ->rows(5)
                    ->placeholder('مقادیر قبل از تغییر (JSON)'),

                Forms\Components\Textarea::make('new_values')
                    ->label('مقادیر جدید')
                    ->columnSpanFull()
                    ->rows(5)
                    ->placeholder('مقادیر بعد از تغییر (JSON)'),

                Forms\Components\Textarea::make('description')
                    ->label('توضیح')
                    ->columnSpanFull()
                    ->rows(2),

                Forms\Components\TextInput::make('ip_address')
                    ->label('آدرس IP')
                    ->placeholder('آدرس IP'),

                Forms\Components\Textarea::make('user_agent')
                    ->label('User Agent')
                    ->columnSpanFull()
                    ->rows(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('کاربر')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),

                Tables\Columns\BadgeColumn::make('action')
                    ->label('عملیات')
                    ->colors([
                        'success' => 'create',
                        'warning' => 'update',
                        'danger' => 'delete',
                        'info' => 'sync',
                        'primary' => 'price_change',
                        'warning' => 'status_change',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'create' => 'ایجاد',
                        'update' => 'ویرایش',
                        'delete' => 'حذف',
                        'sync' => 'سینک',
                        'price_change' => 'تغییر قیمت',
                        'status_change' => 'تغییر وضعیت',
                        default => $state,
                    }),

                Tables\Columns\BadgeColumn::make('model_type')
                    ->label('نوع مدل')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'App\Models\LocalProduct' => 'کالای محلی',
                        'App\Models\StoreProduct' => 'محصول فروشگاه مرجع',
                        'App\Models\Merchant' => 'فروشنده',
                        'App\Models\Store' => 'فروشگاه مرجع',
                        'App\Models\Category' => 'دسته‌بندی',
                        'App\Models\MerchantProduct' => 'محصول فروشنده',
                        default => class_basename($state),
                    })
                    ->colors([
                        'primary' => 'App\Models\LocalProduct',
                        'success' => 'App\Models\StoreProduct',
                        'warning' => 'App\Models\Merchant',
                        'danger' => 'App\Models\Store',
                        'info' => 'App\Models\Category',
                        'gray' => 'App\Models\MerchantProduct',
                    ]),

                Tables\Columns\TextColumn::make('model_id')
                    ->label('شناسه')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('ip_address')
                    ->label('آدرس IP')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('زمان')
                    ->dateTime('Y/m/d H:i:s')
                    ->sortable()
                    ->since(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('action')
                    ->options([
                        'create' => 'ایجاد',
                        'update' => 'ویرایش',
                        'delete' => 'حذف',
                        'sync' => 'سینک',
                        'price_change' => 'تغییر قیمت',
                        'status_change' => 'تغییر وضعیت',
                    ])
                    ->label('عملیات'),

                Tables\Filters\SelectFilter::make('model_type')
                    ->options([
                        'App\Models\LocalProduct' => 'کالای محلی',
                        'App\Models\StoreProduct' => 'محصول فروشگاه مرجع',
                        'App\Models\Merchant' => 'فروشنده',
                        'App\Models\Store' => 'فروشگاه مرجع',
                        'App\Models\Category' => 'دسته‌بندی',
                        'App\Models\MerchantProduct' => 'محصول فروشنده',
                    ])
                    ->label('نوع مدل'),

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
            'index' => Pages\ListAuditLogs::route('/'),
            'create' => Pages\CreateAuditLog::route('/create'),
            'edit' => Pages\EditAuditLog::route('/{record}/edit'),
        ];
    }
}
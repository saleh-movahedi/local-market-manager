<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Filament\Resources\CustomerResource\RelationManagers;
use App\Models\Customer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'ستاد';
    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'فروشندگان';

    protected static ?string $pluralLabel = 'مشتریان';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('اطلاعات پایه')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('نام کامل')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('mobile')
                            ->label('موبایل')
                            ->tel()
                            ->required()
                            ->maxLength(20)
                            ->unique(ignoreRecord: true)
                            ->placeholder('۰۹xxxxxxxxx'),

                        Forms\Components\TextInput::make('email')
                            ->label('ایمیل')
                            ->email()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        Forms\Components\TextInput::make('first_name')
                            ->label('نام')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('last_name')
                            ->label('نام خانوادگی')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('national_code')
                            ->label('کد ملی')
                            ->maxLength(10)
                            ->unique(ignoreRecord: true)
                            ->placeholder('کد ۱۰ رقمی'),

                        Forms\Components\Select::make('gender')
                            ->label('جنسیت')
                            ->options([
                                'male' => 'مرد',
                                'female' => 'زن',
                            ])
                            ->native(false),

                        Forms\Components\DatePicker::make('birth_date')
                            ->label('تاریخ تولد')
                            ->maxDate(now()),

                        Forms\Components\Select::make('status')
                            ->label('وضعیت')
                            ->options([
                                'active' => 'فعال',
                                'inactive' => 'غیرفعال',
                                'blocked' => 'مسدود',
                            ])
                            ->default('active')
                            ->required()
                            ->native(false),
                    ])->columns(2),

                Forms\Components\Section::make('آدرس')
                    ->schema([
                        Forms\Components\Textarea::make('address')
                            ->label('آدرس کامل')
                            ->columnSpanFull()
                            ->rows(3),

                        Forms\Components\TextInput::make('city')
                            ->label('شهر')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('province')
                            ->label('استان')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('postal_code')
                            ->label('کد پستی')
                            ->maxLength(10)
                            ->placeholder('۱۰ رقمی'),
                    ])->columns(3),

                Forms\Components\Section::make('یادداشت‌ها')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('یادداشت‌های داخلی')
                            ->columnSpanFull()
                            ->rows(3),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('نام')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->limit(40),

                Tables\Columns\TextColumn::make('mobile')
                    ->label('موبایل')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn (string $state): string => substr_replace($state, ' ', 3, 0))
                    ->copyable(),

                Tables\Columns\TextColumn::make('email')
                    ->label('ایمیل')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('وضعیت')
                    ->colors([
                        'success' => 'active',
                        'warning' => 'inactive',
                        'danger' => 'blocked',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'فعال',
                        'inactive' => 'غیرفعال',
                        'blocked' => 'مسدود',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('city')
                    ->label('شهر')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('orders_count')
                    ->label('تعداد سفارشات')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color('primary')
                    ->getStateUsing(fn (Customer $record) => $record->orders()->count()),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاریخ ثبت')
                    ->dateTime('Y/m/d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('وضعیت')
                    ->options([
                        'active' => 'فعال',
                        'inactive' => 'غیرفعال',
                        'blocked' => 'مسدود',
                    ])
                    ->native(false),

                Tables\Filters\SelectFilter::make('city')
                    ->label('شهر')
                    ->options(function () {
                        return \App\Models\Customer::query()
                            ->whereNotNull('city')
                            ->distinct()
                            ->pluck('city', 'city')
                            ->toArray();
                    })
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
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
            RelationManagers\OrdersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
            'view' => Pages\ViewCustomer::route('/{record}'),
        ];
    }
}
<?php

namespace App\Filament\Resources\CustomerResource\Pages;

use App\Filament\Resources\CustomerResource;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCustomer extends CreateRecord
{
    protected static string $resource = CustomerResource::class;

    public ?string $prefillMobile = null;

    public function mount(): void
    {
        $this->prefillMobile = request()->query('mobile');
        parent::mount();
    }

    public function form(\Filament\Forms\Form $form): \Filament\Forms\Form
    {
        $mobileField = TextInput::make('mobile')
            ->label('موبایل *')
            ->tel()
            ->required()
            ->maxLength(11)
            ->placeholder('۰۹xxxxxxxxx')
            ->prefix('۰۹');

        if ($this->prefillMobile) {
            $mobileField->default($this->prefillMobile)
                ->dehydrated(false)
                ->disabled();
        } else {
            $mobileField->unique(ignoreRecord: true);
        }

        return $form
            ->schema([
                \Filament\Forms\Components\Section::make('اطلاعات پایه')
                    ->schema([
                        \Filament\Forms\Components\TextInput::make('name')
                            ->label('نام کامل')
                            ->required()
                            ->maxLength(255),

                        $mobileField,

                        \Filament\Forms\Components\TextInput::make('email')
                            ->label('ایمیل')
                            ->email()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        \Filament\Forms\Components\TextInput::make('first_name')
                            ->label('نام')
                            ->maxLength(255),

                        \Filament\Forms\Components\TextInput::make('last_name')
                            ->label('نام خانوادگی')
                            ->maxLength(255),

                        \Filament\Forms\Components\TextInput::make('national_code')
                            ->label('کد ملی')
                            ->maxLength(10)
                            ->unique(ignoreRecord: true)
                            ->placeholder('کد ۱۰ رقمی'),

                        Select::make('gender')
                            ->label('جنسیت')
                            ->options([
                                'male' => 'مرد',
                                'female' => 'زن',
                            ])
                            ->native(false),

                        DatePicker::make('birth_date')
                            ->label('تاریخ تولد')
                            ->maxDate(now()),

                        Select::make('status')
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

                \Filament\Forms\Components\Section::make('آدرس')
                    ->schema([
                        Textarea::make('address')
                            ->label('آدرس کامل')
                            ->columnSpanFull()
                            ->rows(3),

                        TextInput::make('city')
                            ->label('شهر')
                            ->maxLength(255),

                        TextInput::make('province')
                            ->label('استان')
                            ->maxLength(255),

                        TextInput::make('postal_code')
                            ->label('کد پستی')
                            ->maxLength(10)
                            ->placeholder('۱۰ رقمی'),
                    ])->columns(3),

                \Filament\Forms\Components\Section::make('یادداشت‌ها')
                    ->schema([
                        Textarea::make('notes')
                            ->label('یادداشت‌های داخلی')
                            ->columnSpanFull()
                            ->rows(3),
                    ]),
            ]);
    }

    protected function getRedirectUrl(): string
    {
        return route('filament.admin.resources.customers.view', ['record' => $this->record]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if ($this->prefillMobile) {
            $data['mobile'] = $this->prefillMobile;
        }
        return $data;
    }
}
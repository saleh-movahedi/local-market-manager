<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'Local Market Manager') }}</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Vazirmatn', sans-serif; }
        </style>
    </head>
    <body class="bg-gray-50 dark:bg-gray-900 min-h-screen flex flex-col items-center justify-center p-8 rtl">
        <div class="max-w-2xl w-full text-center">
            <!-- Logo/Title Section -->
            <div class="mb-12">
                <div class="inline-flex items-center justify-center w-24 h-24 rounded-2xl bg-amber-500 text-white mb-8">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                </div>
                <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-4">
                    Local Market Manager
                </h1>
                <p class="text-xl text-gray-600 dark:text-gray-300 mb-8 max-w-lg mx-auto">
                    سیستم مدیریت فروشگاه‌های محلی با سینک محصولات از فروشگاه‌های مرجع (اوکالا، افق کوروش) و مدیریت مرچنت‌ها، سفارشات، و تسویه‌حساب.
                </p>
            </div>

            <!-- Features Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12 max-w-5xl mx-auto">
                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-lg hover:shadow-xl transition-shadow duration-300">
                    <div class="w-12 h-12 bg-amber-100 dark:bg-amber-900 rounded-xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-6 h-6 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">سينک محصولات</h3>
                    <p class="text-gray-600 dark:text-gray-300">سینک خودکار محصولات از API فروشگاه‌های مرجع (اوکالا، افق کوروش) با صف‌بندی و زمان‌بندی</p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-lg hover:shadow-xl transition-shadow duration-300">
                    <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900 rounded-xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">مدیریت مرچنت‌ها</h3>
                    <p class="text-gray-600 dark:text-gray-300">مدیریت فروشگاه‌های خودمان، محصولات اختصاصی، قیمت‌گذاری و موجودی</p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-6 rounded-2xl shadow-lg hover:shadow-xl transition-shadow duration-300">
                    <div class="w-12 h-12 bg-green-100 dark:bg-green-900 rounded-xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.105 0 2 .9 2 2s-.9 2-2 2-2 .9-2-2-.9-2-2-2z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5a2 2 0 00-2 2v6a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2h-2m-4 0a2 2 0 01-2-2V4a2 2 0 012-2h4a2 2 0 012 2v2" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">تسویه‌حساب روزانه</h3>
                    <p class="text-gray-600 dark:text-gray-300">محاسبه خودکار سود، کمیسیون و تسویه‌حساب روزانه با لجر حسابداری</p>
                </div>
            </div>

            <!-- CTA Button -->
            <div class="mt-12">
                <a href="{{ route('filament.admin.resources.customers.index') }}"
                   class="inline-flex items-center gap-3 px-8 py-4 bg-amber-500 hover:bg-amber-600 text-white font-semibold rounded-xl text-lg shadow-lg hover:shadow-xl transition-all duration-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                    </svg>
                    ورود به داشبورد مدیریت
                </a>
            </div>

            <!-- Footer -->
            <div class="mt-16 text-gray-500 dark:text-gray-400 text-sm">
                <p>Local Market Manager v{{ app()->version() }}</p>
            </div>
        </div>
    </body>
</html>
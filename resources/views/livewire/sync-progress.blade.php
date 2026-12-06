<div wire:ignore.self class="fixed inset-0 z-50 flex items-center justify-center p-4" wire:loading.remove style="transform: none; contain: none;">
    <div class="absolute inset-0 bg-black/50"></div>

    <div class="relative bg-white dark:bg-gray-900 rounded-xl shadow-xl max-w-3xl w-full max-h-[90vh] flex flex-col">
        <!-- Header -->
        <div class="flex items-center justify-between p-4 border-b border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">پیشرفت سینک محصولات</h3>
            <button
                wire:click="$dispatch('close-modal')"
                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 p-1"
            >
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Content -->
        <div class="flex-1 overflow-auto p-4" style="max-height: calc(100vh - 120px);">
            @if($showModal)
                <!-- Store Info -->
                <div class="mb-4 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div>
                            <span class="text-gray-500 dark:text-gray-400">فروشگاه:</span>
                            <span class="font-medium text-gray-900 dark:text-white ml-2">{{ $store->name }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400">کد:</span>
                            <span class="font-medium text-gray-900 dark:text-white ml-2">{{ $store->code }}</span>
                        </div>
                    </div>
                </div>

                <!-- Category Selection -->
                <div class="mb-4">
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            دسته‌بندی‌ها برای سینک
                        </label>
                        <div class="flex gap-2">
                            <button
                                wire:click="selectAll"
                                type="button"
                                class="px-3 py-1 text-xs bg-primary-100 text-primary-700 rounded hover:bg-primary-200 dark:bg-primary-900 dark:text-primary-200"
                            >
                                انتخاب همه
                            </button>
                            <button
                                wire:click="deselectAll"
                                type="button"
                                class="px-3 py-1 text-xs bg-gray-100 text-gray-700 rounded hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300"
                            >
                                لغو همه
                            </button>
                        </div>
                    </div>
                    <div class="relative max-h-60 overflow-y-auto border border-gray-200 dark:border-gray-700 rounded-lg p-3">
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-2 p-2 pb-8">
                            @foreach($categories as $index => $category)
                                <label class="flex items-center gap-2 cursor-pointer group" data-index="{{ $index }}" data-id="{{ $category['id'] }}">
                                    <input
                                        type="checkbox"
                                        wire:model="selectedCategories.{{ $category['id'] }}"
                                        class="h-4 w-4 text-primary-600 border-gray-300 rounded focus:ring-primary-500 category-checkbox"
                                        data-index="{{ $index }}"
                                    >
                                    <span class="text-sm text-gray-700 dark:text-gray-300 truncate">{{ $category['name'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <!-- Gradient mask at bottom to indicate scroll -->
                        <div class="absolute bottom-0 left-0 right-0 h-8 bg-gradient-to-t from-white dark:from-gray-900 to-transparent pointer-events-none"></div>
                    </div>
                </div>

                <!-- Progress Section -->
                <div class="mb-4 space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-700 dark:text-gray-300">پیشرفت کلی</span>
                        <span class="font-medium text-primary-600 dark:text-primary-400">{{ $progressPercent }}%</span>
                    </div>
                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3 overflow-hidden">
                        <div
                            class="bg-primary-600 h-3 rounded-full transition-all duration-300"
                            style="width: {{ $progressPercent }}%"
                        ></div>
                    </div>
                    <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400">
                        <span>تکمیل: {{ $syncedCount }}</span>
                        <span>خطا: {{ $failedCount }}</span>
                        <span>کل: {{ $totalCategories }}</span>
                    </div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">
                        دسته‌بندی در حال پردازش: <span class="font-medium">{{ $currentCategory }}</span>
                    </div>
                </div>

                <!-- Logs -->
                <div class="max-h-64 overflow-y-auto bg-gray-50 dark:bg-gray-800 p-3 rounded-lg font-mono text-sm">
                    @if(empty($logs))
                        <div class="text-gray-500 dark:text-gray-400 italic text-center py-4">هنوز لاگی ثبت نشده</div>
                    @else
                        @foreach($logs as $log)
                            <div class="text-{{ str_starts_with($log, '✅') ? 'green' : (str_starts_with($log, '❌') ? 'red' : (str_starts_with($log, '⏹️') ? 'yellow' : 'gray')) }}-600 dark:text-{{ str_starts_with($log, '✅') ? 'green' : (str_starts_with($log, '❌') ? 'red' : (str_starts_with($log, '⏹️') ? 'yellow' : 'gray')) }}-400 mb-1">
                                {{ $log }}
                            </div>
                        @endforeach
                    @endif
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <button
                        wire:click="closeModal"
                        class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800"
                        wire:loading.attr="disabled"
                    >
                        بستن
                    </button>
                    <button
                        wire:click="startSync"
                        class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700"
                        :disabled="$isSyncing"
                        wire:loading.attr="disabled"
                    >
                        @if($isSyncing)
                            <svg class="animate-spin -ml-1 mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            در حال اجرا...
                        @else
                            شروع سینک
                        @endif
                    </button>
                </div>
            @else
                <div class="text-center py-8">
                    <button
                        wire:click="openModal"
                        class="px-6 py-3 bg-primary-600 text-white rounded-lg hover:bg-primary-700 flex items-center gap-2 mx-auto"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        سینک محصولات
                    </button>
                </div>
            @endif
        </div>
    </div>

    <!-- Modal Script -->
    @push('scripts')
        <script>
            document.addEventListener('livewire:load', () => {
                window.addEventListener('modal-opened', () => {
                    document.body.style.overflow = 'hidden';
                });
                document.addEventListener('close-modal', () => {
                    document.body.style.overflow = '';
                });

                // Shift+click range selection for category checkboxes
                let lastCheckedIndex = null;
                const checkboxes = document.querySelectorAll('input.lw-checkbox');

                document.addEventListener('click', (e) => {
                    const checkbox = e.target.closest('input[type="checkbox"]');
                    if (!checkbox || !checkbox.classList.contains('category-checkbox')) return;

                    const index = parseInt(checkbox.dataset.index);
                    if (isNaN(index)) return;

                    if (e.shiftKey && lastCheckedIndex !== null) {
                        const start = Math.min(lastCheckedIndex, index);
                        const end = Math.max(lastCheckedIndex, index);
                        checkboxes.forEach((cb, idx) => {
                            if (idx >= start && idx <= end) {
                                cb.checked = checkbox.checked;
                                cb.dispatchEvent(new Event('change'));
                            }
                        });
                    } else {
                        lastCheckedIndex = index;
                    }
                });

                document.querySelectorAll('input[type="checkbox"].category-checkbox').forEach(cb => {
                    cb.classList.add('category-checkbox');
                    cb.dataset.index = cb.getAttribute('data-index');
                });
            });
        </script>
    @endpush
</div>
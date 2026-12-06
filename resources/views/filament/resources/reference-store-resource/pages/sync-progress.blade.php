<x-filament::page>
    <x-slot name="heading">
        <div class="flex items-center gap-2">
            <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
            پیشرفت سینک محصولات - {{ $store->name }}
        </div>
    </x-slot>

    <div class="p-4">
        <!-- Store Info -->
        <x-filament::section>
            <x-filament::grid :columns="2">
                <x-filament::placeholder label="فروشگاه" :content="$store->name" />
                <x-filament::placeholder label="کد" :content="$store->code" />
            </x-filament::grid>
        </x-filament::section>

        <!-- Progress Section -->
        <x-filament::section label="پیشرفت سینک">
            <div class="space-y-3">
                <div>
                    <div class="flex justify-between text-sm mb-1">
                        <span class="text-gray-700 dark:text-gray-300">پیشرفت کلی</span>
                        <span class="font-medium text-primary-600 dark:text-primary-400" id="progressPercent">{{ progressPercent }}%</span>
                    </div>
                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3 overflow-hidden">
                        <div
                            class="bg-primary-600 h-3 rounded-full transition-all duration-300"
                            :style="{ width: progressPercent + '%' }"
                            id="progressBar"
                        ></div>
                    </div>
                    <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400">
                        <span>تکمیل: <span id="syncedCount">{{ syncedCount }}</span></span>
                        <span>خطا: <span id="failedCount">{{ failedCount }}</span></span>
                        <span>کل: <span id="totalCategories">{{ totalCategories }}</span></span>
                    </div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">
                        دسته‌بندی در حال پردازش: <span class="font-medium" id="currentCategory">{{ currentCategory }}</span>
                    </div>
                </div>
            </div>
        </x-filament::section>

        <!-- Logs Section -->
        <x-filament::section label="لاگ پردازش">
            <div class="max-h-96 overflow-y-auto bg-gray-50 dark:bg-gray-800 p-3 rounded-lg font-mono text-sm">
                <div id="logsContainer">
                    @if(empty($logs))
                        <div class="text-gray-500 dark:text-gray-400 italic text-center py-4">هنوز لاگی ثبت نشده</div>
                    @else
                        <div id="logsContainer" class="font-mono text-sm">
                            <!-- Logs will be appended here via SSE -->
                        </div>
                    @endif
                </div>
            </div>
        </x-filament::section>

        <!-- Actions -->
        <div class="flex justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
            <x-filament::button
                wire:click="closeModal"
                label="بستن"
                color="gray"
            />
        </x-filament::actions>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const storeId = {{ $store->id }};
            const eventSource = new EventSource(`/api/sync-progress/{{ $store->id }}`);

            eventSource.onmessage = function(event) {
                try {
                    const data = JSON.parse(event.data);
                    updateUI(data);
                } catch (e) {
                    console.error('Error parsing SSE data:', e);
                }
            };

            eventSource.onerror = function(err) {
                console.error('SSE error:', err);
            };

            function updateUI(data) {
                // Update progress bar
                const progressBar = document.getElementById('progressBar');
                const progressPercent = document.getElementById('progressPercent');
                if (progressBar && progressPercent) {
                    progressBar.style.width = data.percent + '%';
                    progressPercent.textContent = data.percent + '%';
                }

                // Update stats
                const syncedCount = document.getElementById('syncedCount');
                const failedCount = document.getElementById('failedCount');
                const totalCategories = document.getElementById('totalCategories');
                const currentCategory = document.getElementById('currentCategory');

                if (syncedCount) syncedCount.textContent = data.synced_count || 0;
                if (failedCount) failedCount.textContent = data.failed_count || 0;
                if (totalCategories) totalCategories.textContent = data.total_categories || 0;
                if (currentCategory) currentCategory.textContent = data.current_category || 'منتظر شروع...';

                // Update logs
                const logsContainer = document.getElementById('logsContainer');
                if (logsContainer && Array.isArray(data.logs)) {
                    // Clear and rebuild logs (or append new ones)
                    if (window.lastLogIndex === undefined) window.lastLogIndex = 0;

                    const newLogs = data.logs.slice(window.lastLogIndex);
                    if (newLogs.length > 0) {
                        newLogs.forEach(log => {
                            const div = document.createElement('div');
                            let colorClass = 'text-gray-600 dark:text-gray-400';
                            if (log.startsWith('✅')) colorClass = 'text-green-600 dark:text-green-400';
                            else if (log.startsWith('❌')) colorClass = 'text-red-600 dark:text-red-400';
                            else if (log.startsWith('⏹️')) colorClass = 'text-yellow-600 dark:text-yellow-400';

                            div.className = colorClass + ' mb-1';
                            div.textContent = log;
                            document.getElementById('logsContainer').appendChild(div);
                        });
                        window.lastLogIndex = data.logs.length;
                    }

                    // Auto-scroll to bottom
                    const logsContainer = document.getElementById('logsContainer');
                    if (logsContainer) {
                        logsContainer.scrollTop = logsContainer.scrollHeight;
                    }

                    // Check if completed
                    if (data.is_syncing === false && data.synced_count >= data.total_categories && data.total_categories > 0) {
                        console.log('Sync completed!');
                    }
                }

                window.lastLogIndex = 0;
            });
        </script>
    </div>
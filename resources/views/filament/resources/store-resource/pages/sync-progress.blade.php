<x-filament::page>
    <x-slot name="heading">
        <div class="flex items-center gap-2">
            <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
            پیشرفت سینک محصولات
        </div>
    </x-slot>

    <div class="p-4">
        @livewire('sync-progress', ['store' => $record], "sync-progress-{$record->id}")
    </div>
</x-filament::page>
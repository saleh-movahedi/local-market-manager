<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\ReferenceStore;
use App\Models\Category;
use App\Jobs\SyncCategoryProducts;
use Filament\Notifications\Notification;

class SyncProgress extends Component
{
    public ReferenceStore $store;
    public string $title = 'پیشرفت سینک محصولات';
    public bool $showModal = true;
    public bool $isSyncing = false;
    public array $categories = [];
    public array $selectedCategories = [];
    public int $totalCategories = 0;
    public int $syncedCount = 0;
    public int $failedCount = 0;
    public int $progressPercent = 0;
    public string $currentCategory = 'منتظر شروع...';
    public array $logs = [];

    public function mount(): void
    {
        $this->loadCategories();
        $this->openModal();
    }

    public function loadCategories(): void
    {
        $categories = Category::where('level', 2)->get();
        $this->categories = $categories->map(fn($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'slug' => $c->slug,
            'status' => 'pending',
            'synced_count' => 0,
        ])->toArray();
        $this->selectedCategories = array_column($this->categories, 'id');
    }

    public function selectAll(): void
    {
        $this->selectedCategories = array_column($this->categories, 'id');
    }

    public function deselectAll(): void
    {
        $this->selectedCategories = [];
    }

    public function updatedSelectedCategories($value): void
    {
        // Handle shift+click range selection via JavaScript
    }

    public function openModal(): void
    {
        $this->showModal = true;
        $this->dispatch('modal-opened');
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetProgress();
    }

    public function resetProgress(): void
    {
        $this->isSyncing = false;
        $this->syncedCount = 0;
        $this->failedCount = 0;
        $this->progressPercent = 0;
        $this->logs = [];
        $this->currentCategory = 'منتظر شروع...';
    }

    public function startSync(): void
    {
        $this->isSyncing = true;
        $this->syncedCount = 0;
        $this->failedCount = 0;
        $this->progressPercent = 0;
        $this->logs = [];

        $selectedIds = $this->selectedCategories;
        $categoriesToSync = collect($this->categories)
            ->whereIn('id', $selectedIds)
            ->values();

        $total = $categoriesToSync->count();
        $synced = 0;

        foreach ($categoriesToSync as $category) {
            if (!$this->isSyncing) break;

            $this->currentCategory = $category['name'];
            $this->logs[] = "شروع سینک: {$category['name']}";

            try {
                \App\Jobs\SyncCategoryProducts::dispatch($this->store->id, $category['id'])
                    ->onQueue('sync')
                    ->delay(now()->addSeconds(rand(1, 10)));
                $synced++;
                $this->syncedCount++;
                $this->logs[] = "✅ {$category['name']}: در صف قرار گرفت";
            } catch (\Exception $e) {
                $this->failedCount++;
                $this->logs[] = "❌ {$category['name']}: {$e->getMessage()}";
            }

            $this->progressPercent = $total > 0 ? round(($synced / $total) * 100) : 0;
        }

        $this->isSyncing = false;

        Notification::make()
            ->title('سینک تمام شد')
            ->body("موفق: {$synced} | خطا: {$this->failedCount}")
            ->success()
            ->send();
    }

    public function stopSync(): void
    {
        $this->isSyncing = false;
        $this->logs[] = '⏹️ متوقف شد توسط کاربر';
    }

    public function render()
    {
        return view('livewire.sync-progress', ['title' => $this->title]);
    }
}
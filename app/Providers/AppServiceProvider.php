<?php

namespace App\Providers;

use App\Filament\Admin\Pages\Dashboard;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Register Filament page routes after all providers are registered.
        // FilamentServiceProvider loads routes/web.php during boot(), but at that
        // time PanelProvider hasn't registered the panel yet (it uses resolving()
        // on PanelRegistry). Resource routes work because they are discovered
        // via discoverResources(), but page routes need the panel to be registered
        // before web.php loads. We register page routes here as a fallback.
        $this->app->booted(function () {
            foreach (Filament::getPanels() as $panel) {
                $panelId = $panel->getId();
                $path = $panel->getPath();

                Route::name('filament.' . $panelId . '.')
                    ->prefix($path)
                    ->middleware($panel->getMiddleware())
                    ->group(function () use ($panel, $panelId) {
                        Route::middleware($panel->getAuthMiddleware())
                            ->group(function () use ($panel, $panelId) {
                                foreach ($panel->getPages() as $page) {
                                    $page::registerRoutes($panel);
                                }
                            });
                    });
            }
        });

        // Schedule jobs
        $this->app->booted(function () {
            $schedule = app(Schedule::class);

            // Sync all stores products daily at 03:00
            $schedule->job(\App\Jobs\SyncAllStoresProducts::class)
                ->dailyAt('03:00');

            // Calculate weekly settlements every Monday at 04:00
            $schedule->job(\App\Jobs\CalculateSettlements::class)
                ->weeklyOn(1, '04:00');

            // Horizon snapshot every 5 minutes
            $schedule->command('horizon:snapshot')->everyFiveMinutes();
        });
    }
}
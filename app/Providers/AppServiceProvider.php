<?php

namespace App\Providers;

use App\Models\ElectionSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
            config(['session.secure' => true]);
        }

        View::composer('*', function ($view): void {
            $view->with('uiTheme', $this->resolveUiTheme());
        });
    }

    private function resolveUiTheme(): string
    {
        try {
            if (! Schema::hasTable('election_settings')) {
                return 'default';
            }

            $theme = ElectionSetting::current()->theme ?? 'default';
            $options = array_keys(config('themes.options', []));

            return in_array($theme, $options, true) ? $theme : 'default';
        } catch (Throwable) {
            return 'default';
        }
    }
}

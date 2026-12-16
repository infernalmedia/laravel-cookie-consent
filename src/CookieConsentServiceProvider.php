<?php

namespace Infernalmedia\CookieConsent;

use Filament\Support\Facades\FilamentView;
use Illuminate\Contracts\View\View;
use Illuminate\Support\ServiceProvider;

class CookieConsentServiceProvider extends ServiceProvider
{
    public const string COOKIE_CONSENT_MODAL_ID = 'cookie-consent-modal';

    public const string COOKIE_CONSENT_SETTINGS_MODAL_ID = 'cookie-consent-settings-modal';

    public const string FILAMENT_THEME = 'filament';

    public const string DEFAULT_THEME = 'default';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/cookie-consent.php', 'cookie-consent');
    }

    public function boot(): void
    {
        $useFilament = config('cookie-consent.theme', self::DEFAULT_THEME) === self::FILAMENT_THEME;

        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'cookie-consent');

        if ($useFilament) {
            $this->loadViewsFrom(__DIR__ . '/../resources/views-filament', 'cookie-consent');
        } else {
            $this->loadViewsFrom(__DIR__ . '/../resources/views', 'cookie-consent');
        }

        $this->app['view']->composer('cookie-consent::index', function (View $view) {
        });
        $this->app['view']->composer('cookie-consent::head', function (View $view) {
        });

        // Publishing is only necessary when using the CLI.
        if ($this->app->runningInConsole()) {
            $this->bootForConsole();
        }

        if (
            $useFilament
            && config('cookie-consent.filament-nav-item-render-hook') !== null
            && class_exists(FilamentView::class)
        ) {
            FilamentView::registerRenderHook(
                config('cookie-consent.filament-nav-item-render-hook'),
                fn () => view('cookie-consent::filament-nav-item'),
            );
        }
    }

    /**
     * Console-specific booting.
     *
     * @return void
     */
    protected function bootForConsole(): void
    {
        $this->publishes([
            __DIR__ . '/../config/cookie-consent.php' => config_path('cookie-consent.php'),
        ], 'cookie-config');
        $this->publishes([
            __DIR__ . '/../config/cookie-consent.php' => config_path('cookie-consent.php'),
        ], 'config');

        $this->publishes([
            __DIR__ . '/../public/' => public_path('vendor/cookie-consent'),
        ], 'cookie-public');
        $this->publishes([
            __DIR__ . '/../public/' => public_path('vendor/cookie-consent'),
        ], 'public');

        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/cookie-consent'),
        ], 'cookie-views');
        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/cookie-consent'),
        ], 'views');

        $langPath = 'vendor/cookie-consent';
        $langPath = (function_exists('lang_path'))
            ? lang_path($langPath)
            : resource_path('lang/' . $langPath);
        $this->publishes([
            __DIR__ . '/../resources/lang' => $langPath,
        ], 'cookie-lang');
        $this->publishes([
            __DIR__ . '/../resources/lang' => $langPath,
        ], 'lang');
    }
}

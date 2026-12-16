# Laravel cookie consent bottom window

[![Latest Version on Packagist](https://img.shields.io/packagist/v/infernalmedia/laravel-cookie-consent.svg?style=flat-square)](https://packagist.org/packages/infernalmedia/laravel-cookie-consent)
[![Total Downloads](https://img.shields.io/packagist/dt/infernalmedia/laravel-cookie-consent.svg?style=flat-square)](https://packagist.org/packages/infernalmedia/laravel-cookie-consent)


The package includes a script & styling for a cookie banner and a modal where the visitor can select his/her cookie preferences.

This package is a fork of [statikbe/laravel-cookie-consent](https://github.com/statikbe/laravel-cookie-consent) (itself based on [spatie/laravel-cookie-consent](https://github.com/spatie/laravel-cookie-consent)), adapted for Québec's Law 25.

With the only exception that you can choose which cookies you enable.
This only works when Google Tag Manager is correctly configured (some regex config based on the value set in the cookie).

* [Upgrading](upgrading.md)
* [Installation](#installation)
* [Usage](#usage)
* [Customizing the dialog texts](#customizing-the-dialog-texts)
  * [Customizing the dialog contents](#customizing-the-dialog-contents)
    + [Publishing](#publishing)
      - [Config](#config)
      - [Translations](#translations)
      - [Views](#views)
* [Configure Google Tag Manager](#configure-google-tag-manager)
* [Security](#security)
* [License](#license)
   

## Requirements

- PHP 8.4 or higher
- Laravel 12 or 13

## Installation

You can install the package via composer:

``` bash
composer require infernalmedia/laravel-cookie-consent
```

The package will automatically register itself.

### Cheat sheet

```bash
php artisan vendor:publish --provider="Infernalmedia\CookieConsent\CookieConsentServiceProvider" --tag="cookie-public" --tag="cookie-config"
```

The legacy tag names (`public`, `config`, `views`, `lang`) still work; the `cookie-*` names avoid collisions with other packages.

Edit `app/Http/Kernel.php`

```php

class Kernel extends HttpKernel
{
    protected $middleware = [
        // ...
        \Infernalmedia\CookieConsent\CookieConsentMiddleware::class,
    ];

    // ...
}
```

## Usage



First of all **you need to** publish the javascript and css files:
```bash
php artisan vendor:publish --provider="Infernalmedia\CookieConsent\CookieConsentServiceProvider" --tag="cookie-public"
```

Instead of including a snippet in your view, we will automatically add it. This is done using middleware using two methods:

1. The first option: include it in your entire project using the kernel:

```php
// app/Http/Kernel.php

class Kernel extends HttpKernel
{
    protected $middleware = [
        // ...
        \Infernalmedia\CookieConsent\CookieConsentMiddleware::class,
    ];

    // ...
}
```

2. The second option: include it as a route middleware and add this to any route you want.

```php
// app/Http/Kernel.php

class Kernel extends HttpKernel
{
    // ...
    
    protected $routeMiddleware = [
        // ...
        'cookie-consent' => \Infernalmedia\CookieConsent\CookieConsentMiddleware::class,
    ];
}


// routes/web.php
Route::group([
    'middleware' => ['cookie-consent']
], function(){
    // ...
});
```

This will add `cookie-consent::head` to the content of your response right before the closing head tag.
This will add `cookie-consent::index` to the content of your response right before the closing body tag.

## Customizing the dialog texts

If you want to modify the text shown in the dialog you can publish the lang-files with this command:

```bash
php artisan vendor:publish --provider="Infernalmedia\CookieConsent\CookieConsentServiceProvider" --tag="cookie-lang"
```

This will publish this file to `lang/vendor/cookie-consent/en/texts.php`.
 ```php
 
 return [
     'alert_title' => 'Deze website gebruikt cookies',
     'setting_analytics' => 'Analytische cookies',
 ];
 ```
 
 If you want to translate the values to, for example, French, just copy that file over to `lang/vendor/cookie-consent/fr/texts.php` and fill in the French translations.
 
### Customizing the dialog contents

If you need full control over the contents of the dialog. You can publish the views of the package:

```bash
php artisan vendor:publish --provider="Infernalmedia\CookieConsent\CookieConsentServiceProvider" --tag="cookie-views"
```

This will copy the `index`  view file over to `resources/views/vendor/cookie-consent`.

The `cookie-settings` view file is just a snippet you need to place somewhere onto your page. Most preferably in the footer next to the url of your cookie policy.

```html 
<button type="button" class="js-lcc-settings-toggle">@lang('cookie-consent::texts.alert_settings')</button>
```

This gives your visitor the opportunity to change the settings again.

### Publishing

#### Config

```bash
php artisan vendor:publish --provider="Infernalmedia\CookieConsent\CookieConsentServiceProvider" --tag="cookie-config"
```
This is the contents of the published config-file:
This will read the policy urls from your env. 
```php
return [
    'theme' => 'default',
    'filament-nav-item-render-hook' => 'panels::user-menu.profile.after',
    'cookie_key' => '__cookie_consent',
    'cookie_value_analytics' => '2',
    'cookie_value_marketing' => '3',
    'cookie_value_both' => 'true',
    'cookie_value_none' => 'false',
    'cookie_expiration_days' => '365',
    'gtm_event' => 'cookie_refresh',
    'ignored_paths' => ['/renseignements-personnels-et-confidentialite', '/personal-information-and-privacy'],
    'skip_on_error_responses' => false,
    'cookie_secure' => env('COOKIE_CONSENT_SECURE', false),
    'policy_url_en' => env('COOKIE_POLICY_URL_EN', '/personal-information-and-privacy'),
    'policy_url_fr' =>  env('COOKIE_POLICY_URL_FR', '/renseignements-personnels-et-confidentialite'),
    'policy_url_nl' => env('COOKIE_POLICY_URL_NL', null),
    'facebook_pixel_code' => env('FACEBOOK_PIXEL_CODE', null),
];
```

You can customize some settings that work with your GTM and Facebook Pixel.

- `skip_on_error_responses`: when `true`, the banner is not injected into 4xx/5xx responses.
- `cookie_secure`: when `true` (or `COOKIE_CONSENT_SECURE=true` in `.env`), the consent cookie is written with the `Secure` flag. The cookie is also scoped to `session.domain` when your app sets one.
- `theme`: `'default'` renders the package's own markup; `'filament'` renders Filament-native modals (see [Filament theme](#filament-theme)).

#### Don't show modal on cookie policy page or other pages

If you don't want the modal to be shown on certain pages you can add the relative url to the ignored paths setting. This also accepts wildcards (see the Laravel `Str::is()` [helper](https://laravel.com/docs/9.x/helpers#method-str-is)).

```php
'ignored_paths => ['/en/cookie-policy', '/api/documentation*'];
```

#### Translations

```bash
php artisan vendor:publish --provider="Infernalmedia\CookieConsent\CookieConsentServiceProvider" --tag="cookie-lang"
```

#### Views

```bash
php artisan vendor:publish --provider="Infernalmedia\CookieConsent\CookieConsentServiceProvider" --tag="cookie-views"
```

## Filament theme

Set `'theme' => 'filament'` in `config/cookie-consent.php` to render the banner and settings modal with Filament components (Alpine-driven) instead of the built-in markup — useful on pages already styled by a Filament panel.

- Skip the published stylesheet for this theme; include Filament's CSS and JS on pages outside a panel.
- A "Cookie settings" entry is added to the Filament user menu. Its position is controlled by `filament-nav-item-render-hook` (a `Filament\View\PanelsRenderHook` value); set it to `null` to disable the nav item.

## Reacting to consent changes

After the bundled script loads you can register a callback that fires whenever the visitor's choice is saved:

```js
window.cookieBannerConsentChange = (value) => {
    // value is 'true', '2' (analytics), '3' (marketing) or 'false'
};
```

## Configure Google Tag Manager

All the steps to configure your Google Tag Manager can be found [here](docs/google-tag-manager.md).

## Laravel Boost

The package ships a [Laravel Boost](https://github.com/laravel/boost) guideline and skill. When you run `php artisan boost:install` in an application that has this package installed, Boost offers `infernalmedia/laravel-cookie-consent` under third-party AI guidelines/skills — selecting it gives your agent the consent-cookie contract, publish tags and JS API. An [llms.txt](llms.txt) is also included at the repo root.

## Changelog

Please see [CHANGELOG](changelog.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

* [Guillaume Ernst](https://github.com/infernalmedia)
* [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](license.md) for more information.

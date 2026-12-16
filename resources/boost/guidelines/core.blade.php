## infernalmedia/laravel-cookie-consent

- This application uses `infernalmedia/laravel-cookie-consent` for its Law 25 cookie consent banner. The banner is injected into HTML GET responses by `Infernalmedia\CookieConsent\CookieConsentMiddleware`; there is no route or controller to edit.
- Configuration lives in `config/cookie-consent.php` (published via the `cookie-config` tag). Compiled assets must be published with the `cookie-public` tag after installing or upgrading the package.
- The consent cookie values (`true`, `2`, `3`, `false`) are consumed by Google Tag Manager triggers — do not change `cookie_value_*` keys without coordinating with the GTM container.
- To let users reopen preferences, render an element with the `js-lcc-settings-toggle` class; to react to consent changes in JS, register `window.cookieBannerConsentChange(callback)`.

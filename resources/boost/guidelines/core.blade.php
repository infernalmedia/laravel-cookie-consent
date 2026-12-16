## infernalmedia/laravel-cookie-consent

- This application uses `infernalmedia/laravel-cookie-consent` for its Law 25 cookie consent banner. The banner is injected into HTML GET responses by `Infernalmedia\CookieConsent\CookieConsentMiddleware`; there is no route or controller to edit.
- Configuration lives in `config/cookie-consent.php` (published via the `cookie-config` tag). Compiled assets must be published with the `cookie-public` tag on install and re-published with `--force` on every upgrade (`vendor:publish` never overwrites).
- `cookie-consent.ignored_paths` entries are `Str::is()` patterns matched against `$request->getPathInfo()` — they need a leading `/` (`/romeo-test`) or wildcards (`/demo/romeo/*`); a bare segment never matches.
- The consent cookie values (`true`, `2`, `3`, `false`) are consumed by Google Tag Manager triggers — do not change `cookie_value_*` keys without coordinating with the GTM container.
- Law 25 requires a consent-withdrawal path: render at least one element with the `js-lcc-settings-toggle` class so users can reopen preferences. To react to consent changes in JS, register `window.cookieBannerConsentChange(callback)`.

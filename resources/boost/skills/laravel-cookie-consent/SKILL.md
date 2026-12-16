---
name: laravel-cookie-consent
description: "Use when working with infernalmedia/laravel-cookie-consent the Laravel cookie consent banner for Québec Law 25. Trigger whenever the query mentions cookie consent cookie banner Law 25 loi 25 or this package by name. Tasks include publishing config views lang or public assets configuring the banner theme upgrading between major versions wiring the consent change callback in JavaScript reopening the settings modal integrating with Google Tag Manager and customizing the default or Filament themes. Do not trigger for generic Laravel middleware session or cookie handling unrelated to the consent banner."
metadata:
  author: infernalmedia
---
# Laravel cookie consent

`infernalmedia/laravel-cookie-consent` displays a cookie consent banner (analytics / marketing) for Québec Law 25 compliance. A middleware injects the banner view into HTML responses; pre-built JS/Sass assets ship inside the package.

## Setup in a host application

Publish pieces individually (legacy tag names `config`, `public`, `views`, `lang` remain aliases):

```bash
php artisan vendor:publish --provider="Infernalmedia\CookieConsent\CookieConsentServiceProvider" --tag="cookie-config"
php artisan vendor:publish --provider="Infernalmedia\CookieConsent\CookieConsentServiceProvider" --tag="cookie-public"
php artisan vendor:publish --provider="Infernalmedia\CookieConsent\CookieConsentServiceProvider" --tag="cookie-views"
php artisan vendor:publish --provider="Infernalmedia\CookieConsent\CookieConsentServiceProvider" --tag="cookie-lang"
```

- `cookie-public` is **required**: it copies the compiled banner assets to `public/vendor/cookie-consent/`.
- The middleware appends the banner to every non-JSON GET response that contains `</body>`. Paths in `config('cookie-consent.ignored_paths')` are skipped, and 4xx/5xx responses are skipped when `skip_on_error_responses` is true.
- `ignored_paths` entries are `Str::is()` patterns matched against `$request->getPathInfo()`, which always starts with `/` — write `/romeo-test`, `/demo/romeo/*`, not `romeo-test`. Entries without a leading slash never match anything.

## Upgrading the package

`vendor:publish` never overwrites existing files — after a version bump, re-publish with `--force` and re-sync the published config by hand:

```bash
php artisan vendor:publish --provider="Infernalmedia\CookieConsent\CookieConsentServiceProvider" --tag="cookie-public" --force
```

1. **Assets**: a stale `public/vendor/cookie-consent/` leaves the banner on the old build. Since v2, `cookie-consent.js` is an ES module importing `assets/cookies-*.js` — a folder published under v1 lacks that chunk.
2. **Config**: `mergeConfigFrom` supplies defaults for keys missing from the published `config/cookie-consent.php`, so nothing breaks — but new keys stay invisible. Diff the published file against `vendor/infernalmedia/laravel-cookie-consent/config/cookie-consent.php` and merge manually; do not republish `cookie-config` (it would discard the app's customizations).
3. **Overrides**: published `cookie-views`/`cookie-lang` files replace the package's wholesale (no key-level merge) — diff them for new keys/markup after every upgrade.
4. **Version-specific steps** live in `upgrading.md` at the package repository root (it is export-ignored and absent from `vendor/` — read it on GitHub).
5. **Verify**: request a page and assert the HTML contains `js-lcc-modal` and `vendor/cookie-consent/js/cookie-consent.js`; assert both are absent on `ignored_paths` and, when `skip_on_error_responses` is true, on 4xx/5xx pages.

## Configuration keys (`config/cookie-consent.php`)

| Key | Purpose |
| --- | --- |
| `theme` | `default` or `filament` |
| `cookie_key` | Consent cookie name (default `__cookie_consent`) |
| `cookie_value_*` | Values for analytics / marketing / both / none |
| `cookie_expiration_days` | Cookie lifetime |
| `gtm_event` | dataLayer event name fired on consent change |
| `ignored_paths` | Request paths where no banner is injected |
| `skip_on_error_responses` | Skip injection on 4xx/5xx |
| `cookie_secure` | Add `Secure` to the consent cookie (`COOKIE_CONSENT_SECURE`) |
| `policy_url_*` | Per-locale privacy policy links (env `COOKIE_POLICY_URL_*`) |
| `facebook_pixel_code` | Emits the Facebook Pixel bootstrap when set |
| `filament-nav-item-render-hook` | Render hook for the Filament settings nav item |

## Frontend integration

### Reopening the settings modal

Law 25 requires users to be able to withdraw consent — make sure at least one element (typically in the footer) carries the `js-lcc-settings-toggle` class to reopen preferences:

```blade
<button class="js-lcc-settings-toggle">
    {{ __('Cookie settings') }}
</button>
```

### Reacting to consent changes

```js
window.cookieBannerConsentChange((value) => {
    // value: 'true' (all) | '2' (analytics) | '3' (marketing) | 'false' (none)
});
```

### Google Tag Manager

On every consent change the banner pushes `{event: <gtm_event>}` (default `cookie_refresh`) to `window.dataLayer` and stores the consent in the cookie. GTM tags should fire on that custom event and gate on the cookie value.

## Filament theme

Set `'theme' => 'filament'` to render the banner with `<x-filament::*>` components and Alpine.js logic. A user-menu nav item is registered through the `filament-nav-item-render-hook` config key (default `panels::user-menu.profile.after`); set it to `null` to disable.

## Critical contract

- The consent cookie values (`true`, `2`, `3`, `false`) are an **external contract**: production GTM container regexes match on them. Never change the defaults in a consumer app without updating the GTM triggers.
- Consent state lives only in the cookie — there is no server-side API. Check `$_COOKIE[config('cookie-consent.cookie_key')]` server-side or `document.cookie` client-side.

## Common pitfalls

- Forgetting `cookie-public` publish → banner has no styling/behaviour.
- Re-running `vendor:publish` without `--force` on an existing install → files are silently skipped; stale assets/config survive the upgrade.
- Setting `COOKIE_CONSENT_SECURE=true` on a plain-HTTP environment → the browser refuses the `Secure` cookie and the banner reappears on every page. Enable it for HTTPS production only.
- `ignored_paths` entries without a leading `/` (e.g. `romeo-test`) never match — see the `Str::is()` note above.
- Publishing `cookie-views` then upgrading the package → stale overrides; keep overrides minimal.
- Expecting injection on POST/JSON routes — the middleware only touches HTML GET responses.

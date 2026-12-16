# Architecture

How `infernalmedia/laravel-cookie-consent` works end to end. Read this before changing `src/`, `config/`, or `resources/`.

## Overview

A Laravel package (one service provider + one middleware) that injects a cookie-consent banner and a preferences modal into HTML responses. Consent state lives in a single first-party cookie that Google Tag Manager reads to gate tags. Adapted for Québec's Law 25; forked from `statikbe/laravel-cookie-consent`, itself derived from `spatie/laravel-cookie-consent`.

## Request flow

`CookieConsentMiddleware::handle` (`src/CookieConsentMiddleware.php`):

1. Runs the request through the rest of the stack, then inspects the response.
2. Returns the response untouched unless it is an `Illuminate\Http\Response` containing `</body>` and `</head>` — redirects, JSON, binary and streamed responses pass through unmodified.
3. Skips paths matching `cookie-consent.ignored_paths` (`Str::is` wildcards, matched against `$request->getPathInfo()`, e.g. `/api/documentation*`).
4. Renders `cookie-consent::head` and splices it before the **last** `</head>`, then `cookie-consent::index` before the **last** `</body>` — so translations resolve against the current request locale.

The middleware is registered by the consumer app — globally in `app/Http/Kernel.php`, or per-route as `cookie-consent`. The package does not register it itself.

## What gets injected

### `cookie-consent::head` — `resources/views/head.blade.php`

- `<link>` to `vendor/cookie-consent/css/cookie-consent.css` (the published asset).
- Facebook Pixel, when `cookie-consent.facebook_pixel_code` is set:
  - Consent cookie already `'true'` → pixel bootstrap is rendered inline.
  - Otherwise → a MutationObserver + 1s poller is emitted that injects the pixel only once the cookie becomes `'true'`.
- Reads the consent cookie via the `$_COOKIE` superglobal at render time — not via Laravel's request object.

### `cookie-consent::index` — `resources/views/index.blade.php`

- Three elements, all `display:none` until JS shows them: the alert banner (`.js-lcc-modal-alert`), the settings modal (`.js-lcc-modal-settings`), and the backdrop.
- `<script src="vendor/cookie-consent/js/cookie-consent.js">`.
- **The config bridge**: every `cookie-consent.*` value the JS needs is emitted as a `data-*` attribute on `.js-lcc-modal-alert`. `cookie-consent.js` reads them via `dataset` with hardcoded fallbacks. There is no other PHP→JS channel.

## Consent state machine

One cookie (default key `__cookie_consent`) holds the entire state:

| Value   | Meaning                          |
|---------|----------------------------------|
| `true`  | analytics + marketing accepted   |
| `2`     | analytics only                   |
| `3`     | marketing only                   |
| `false` | essentials only                  |
| absent  | no choice yet → banner shows     |

`resources/js/cookie-consent.js`:

- Bails for bots (user-agent regex) or missing modals.
- No cookie + path not in `ignored_paths` → shows the alert modal.
- "Accept all" writes `true`; "essentials only" writes `false`; "save settings" maps the analytics/marketing checkboxes to the table above.
- Every write pushes `{event: <gtm_event>}` (default `cookie_refresh`) onto `window.dataLayer` — that event is what tells GTM to re-evaluate its triggers without a page reload.
- The consumer's "cookie settings" link opens the modal via the delegated `.js-lcc-settings-toggle` click handler.

### GTM is the enforcement layer

The package only records consent; it blocks nothing itself. Each consumer's GTM container holds regexes on the cookie values (e.g. `^(undefined|null|0|false|NaN|)$` as a tag exception) — see `docs/google-tag-manager.md`. **Changing a cookie value or the `gtm_event` name silently breaks every deployed consumer's tag gating.** Treat those values as a public API.

## Build pipeline

`webpack.mix.js` (laravel-mix 6 / webpack) compiles:

- `resources/js/cookie-consent.js` → `public/js/cookie-consent.js`
- `resources/sass/cookie-consent.scss` → `public/css/cookie-consent.css`

`public/` is **committed**. Consumer apps receive these pre-built files through `vendor:publish --tag=public` into `public/vendor/cookie-consent`; there is no build step on their side. Any change to `resources/js` or `resources/sass` is incomplete until `yarn prod` has been run and the rebuilt `public/` files committed alongside it.

## Publish groups

Declared in `CookieConsentServiceProvider::bootForConsole`:

| Tag      | Source                | Destination                                        |
|----------|-----------------------|----------------------------------------------------|
| `config` | `config/cookie-consent.php` | `config/cookie-consent.php`                   |
| `public` | `public/`             | `public/vendor/cookie-consent`                     |
| `views`  | `resources/views`     | `resources/views/vendor/cookie-consent`            |
| `lang`   | `resources/lang`      | `lang/vendor/cookie-consent` (Laravel 9+ `lang_path`) |

View namespace: `cookie-consent::`. Translation namespace: `cookie-consent::`. Locales shipped: `en`, `fr`, `nl`, `es`.

## Change map — where things connect

- **New config key** → `config/cookie-consent.php` + a `data-*` attribute in `index.blade.php` + a `dataset` read with fallback in `cookie-consent.js`.
- **New locale** → `resources/lang/<locale>/texts.php` + a `policy_url_<locale>` key in config (the views resolve `policy_url_$locale` dynamically).
- **New consent dimension** (e.g. a third checkbox) → new cookie value in the state table + checkbox in `index.blade.php` + mapping in `saveSettings()`/`initSettings()` + every consumer's GTM regexes + readme.

## Known quirks

- `CookieConsentMiddleware::containsHeadTag()` checks `getLastClosingBodyTagPosition` instead of the head position — a copy-paste bug that is harmless on real pages (a document with `</body>` has `</head>`) but wrong in principle. Fix deliberately, not as a drive-by.
- Injection uses `strripos` — content is spliced before the **last** closing tag, so stray `</body>` strings inside the page content would misplace the output.
- `composer.lock` and `package-lock.json` are gitignored (library convention); `yarn.lock` is committed — use yarn for JS dependencies.
- `_styleci.yml` is a leftover disabled StyleCI config; there is no active linter, test suite, or CI in the repo.

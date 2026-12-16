# Architecture

How `infernalmedia/laravel-cookie-consent` works end to end. Read this before changing `src/`, `config/`, or `resources/`.

## Overview

A Laravel package (one service provider + one middleware) that injects a cookie-consent banner and a preferences modal into HTML responses. Consent state lives in a single first-party cookie that Google Tag Manager reads to gate tags. Adapted for Québec's Law 25; forked from `statikbe/laravel-cookie-consent`, itself derived from `spatie/laravel-cookie-consent`.

## Request flow

`CookieConsentMiddleware::handle` (`src/CookieConsentMiddleware.php`):

1. Runs the request through the rest of the stack, then inspects the response.
2. Returns the response untouched unless it is an `Illuminate\Http\Response` containing `</body>` — redirects, JSON, binary and streamed responses pass through unmodified. When `skip_on_error_responses` is enabled, 4xx/5xx responses are also skipped.
3. Skips paths matching `cookie-consent.ignored_paths` (`Str::is` wildcards, matched against `$request->getPathInfo()`, e.g. `/api/documentation*`).
4. If the response contains `</head>`, renders `cookie-consent::head` and splices it before the **last** `</head>`; then `cookie-consent::index` before the **last** `</body>` (position recomputed after the head splice) — so translations resolve against the current request locale.

The middleware is registered by the consumer app — globally in `app/Http/Kernel.php`, or per-route as `cookie-consent`. The package does not register it itself.

## What gets injected

### `cookie-consent::head` — `resources/views/head.blade.php`

- `<link>` to `vendor/cookie-consent/css/cookie-consent.css` (the published asset), emitted only under the `default` theme.
- Facebook Pixel, only when `cookie-consent.facebook_pixel_code` is set:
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
- `setCookie` also honours `data-session-domain` (`config('session.domain')`) and `data-cookie-secure` (`cookie_secure` config) for `domain=`/`Secure` attributes.
- The consumer's "cookie settings" button opens the modal via the delegated `.js-lcc-settings-toggle` click handler; on close, focus returns to that trigger.
- `window.cookieBannerConsentChange = cb` registers a consumer callback fired on every consent write.

### GTM is the enforcement layer

The package only records consent; it blocks nothing itself. Each consumer's GTM container holds regexes on the cookie values (e.g. `^(undefined|null|0|false|NaN|)$` as a tag exception) — see `docs/google-tag-manager.md`. **Changing a cookie value or the `gtm_event` name silently breaks every deployed consumer's tag gating.** Treat those values as a public API.

## Build pipeline

`vite.config.js` (Vite 8, Node ≥ 24 — `.nvmrc` pins `lts/lithium`) compiles three Rollup inputs in one `npm run build`:

- `resources/js/cookie-consent.js` → `public/js/cookie-consent.js`
- `resources/js/cookie-consent-filament.js` → `public/js/cookie-consent-filament.js`
- `resources/sass/cookie-consent.scss` → `public/css/cookie-consent.css`

The two JS entries are ES modules (`<script type="module">`) and share util code through a hashed chunk in `public/assets/` — the relative `../assets/` import still resolves inside the published `vendor/cookie-consent/` tree. `publicDir`/`copyPublicDir` are disabled and `emptyOutDir` wipes `public/` on each build, which is why `demo.html` lives under `docs/` instead.

`public/` is **committed**. Consumer apps receive these pre-built files through `vendor:publish --tag=cookie-public` into `public/vendor/cookie-consent`; there is no build step on their side. Any change to `resources/js` or `resources/sass` is incomplete until `npm run build` has been run and the rebuilt `public/` files committed alongside it.

## Filament theme

`theme = 'filament'` (set in `config/cookie-consent.php` or the published copy) swaps the injected views for `resources/views-filament/`: Filament `<x-filament::modal>` components driven by an Alpine `cookieConsentModal` data component (`cookie-consent-filament.js`), with the same cookie contract and the same `cookieBannerConsentChange` hook. `filament-nav-item-render-hook` controls where the "Cookie settings" item is registered via `FilamentView::registerRenderHook`; the config ships the literal hook string (`panels::user-menu.profile.after`) so the package never hard-requires Filament — the render hook is only registered when `Filament\Support\Facades\FilamentView` exists. The `filament.settings_text` lang keys use `<x-filament::link>` and are rendered through `Blade::render`.

## Publish groups

Declared in `CookieConsentServiceProvider::bootForConsole`. Each group answers to a collision-free `cookie-*` tag and a legacy alias:

| Tags                     | Source                      | Destination                                     |
|--------------------------|-----------------------------|-------------------------------------------------|
| `cookie-config`, `config` | `config/cookie-consent.php` | `config/cookie-consent.php`                     |
| `cookie-public`, `public` | `public/`                   | `public/vendor/cookie-consent`                  |
| `cookie-views`, `views`   | `resources/views`           | `resources/views/vendor/cookie-consent`         |
| `cookie-lang`, `lang`     | `resources/lang`            | `lang/vendor/cookie-consent` (`lang_path`)      |

`mergeConfigFrom` in `register()` makes `config/cookie-consent.php` the default even when it was never published — publishing it is only needed to override values. View namespace: `cookie-consent::`. Translation namespace: `cookie-consent::`. Locales shipped: `en`, `fr`, `nl`, `es`.

## Change map — where things connect

- **New config key** → `config/cookie-consent.php` + a `data-*` attribute in `index.blade.php` + a `dataset` read with fallback in `cookie-consent.js`.
- **New locale** → `resources/lang/<locale>/texts.php` + a `policy_url_<locale>` key in config (the views resolve `policy_url_$locale` dynamically).
- **New consent dimension** (e.g. a third checkbox) → new cookie value in the state table + checkbox in `index.blade.php` + mapping in `saveSettings()`/`initSettings()` + every consumer's GTM regexes + readme.

## Known quirks

- Injection uses `strripos` — content is spliced before the **last** closing tag, so stray `</body>` strings inside page content would misplace the output.
- `head.blade.php` reads the consent cookie via the `$_COOKIE` superglobal, not the request object — consent state is evaluated at render time, not from Laravel's request.
- `composer.lock` is gitignored (library convention); `package-lock.json` is committed — use npm for JS dependencies.
- The Filament render-hook config is a literal string on purpose — referencing `PanelsRenderHook::…` in the config file would fatal on installs without Filament.
- `.gitattributes` export-ignore strips tests, docs and build tooling from the Packagist dist archive; `public/` is intentionally NOT ignored — it is the shipped asset payload.

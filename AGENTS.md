# AGENTS.md

Guidance for coding agents working on `infernalmedia/laravel-cookie-consent` — a Laravel package that injects a cookie-consent banner and preferences modal (Québec Law 25) into HTML responses via middleware. Forked from `statikbe/laravel-cookie-consent`.

## Read first

- [ARCHITECTURE.md](ARCHITECTURE.md) — request flow, the config → `data-*` → cookie → GTM contract, and the committed-assets build pipeline. Read before touching `src/`, `config/`, or `resources/`.
- [docs/google-tag-manager.md](docs/google-tag-manager.md) — read before touching cookie values or `gtm_event`; GTM regexes on the consumer side match them.
- [readme.md](readme.md) — consumer-facing install/usage docs; keep it in sync with behavior changes.
- [CONTRIBUTING.md](CONTRIBUTING.md) — PR process and commit conventions.

## Commands

- PHP tests: `composer install` then `composer test` (orchestra/testbench + PHPUnit; see `phpunit.xml.dist`).
- JS/CSS build: `npm ci` then `npm run build` (Vite 8; Node pinned in `.nvmrc` — `lts/lithium`, use nvm). `npm run dev` watches.
- Verification = green phpunit + clean `npm run build` + review of the compiled diff in `public/`. CI (`.github/workflows/tests.yml`) does the same and fails on stale `public/`.

## Hard-won rules

- **`public/` is committed build output.** The package ships pre-compiled assets; consumer apps get them via `vendor:publish --tag=cookie-public`. After editing `resources/js` or `resources/sass`, run `npm run build` and commit the rebuilt `public/` files in the same change — stale compiled assets are the most common silent failure here.
- **Cookie values are an external contract.** `true`/`2`/`3`/`false` are matched by regexes inside every consumer's Google Tag Manager container. Renaming them breaks deployed sites, not just this repo.
- **Config reaches the browser through `data-*` attributes** on `.js-lcc-modal-alert` in `resources/views/index.blade.php`. A new config key needs all three: config entry, `data-*` attribute, `dataset` read in `cookie-consent.js`.
- User-facing strings ship in `resources/lang/{en,fr,nl,es}/texts.php` — a new string goes in all four.
- French copy targets Québec French (e.g. *courriel*, not *e-mail*).

## Conventions

- PHP: PSR-12 / Laravel style, 4-space indent, constructor property promotion where possible.
- JS: the existing `resources/js` style (blank line after opening braces is used throughout — match it).
- Commits: conventional format (`feat(scope):`, `fix(scope):`, `chore:`), English, subject starts with a verb. Match `git log` style.
- Branch names use dashes, no slashes (`chore-foo`, not `chore/foo`).

## Repo layout

- `src/` — the only PHP: `CookieConsentServiceProvider` (views/translations/publishing, Filament theme wiring) and `CookieConsentMiddleware` (HTML injection).
- `config/cookie-consent.php` — publishable config, merged as defaults via `mergeConfigFrom`.
- `resources/` — `views/` (two Blade partials injected into responses), `views-filament/` (Filament theme), `js/`, `sass/`, `lang/` (en, fr, nl, es), `boost/` (Laravel Boost guideline + skill shipped to consumers — keep in sync with the public API).
- `tests/` — PHPUnit suite on orchestra/testbench; the tested seam is `CookieConsentMiddleware::handle` via HTTP.
- `public/` — compiled assets, committed (see above).
- `docs/` — GTM setup guide + screenshots + `demo.html` for manual JS checks.

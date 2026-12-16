# Contributing

Contributions are welcome via pull request on [GitHub](https://github.com/infernalmedia/laravel-cookie-consent).

## Before you start

Read [ARCHITECTURE.md](ARCHITECTURE.md) — in particular the consent state machine and the GTM contract, which constrain what can safely change.

## Requirements for a PR

- **Rebuilt assets.** If you touched `resources/js` or `resources/sass`, run `npm run build` and include the rebuilt `public/` files in the same PR. CI fails when they drift.
- **Conventional commits** in English, subject starting with a verb: `feat(scope):`, `fix(scope):`, `chore:` (see `git log` for examples).
- **All four locales updated** for any new or changed user-facing string (`en`, `fr`, `nl`, `es` under `resources/lang/`).
- **Docs updated** — `readme.md` for consumer-facing changes, `docs/google-tag-manager.md` if the consent contract or GTM setup changes.
- **A changelog entry** in `changelog.md` under an "Unreleased" heading if the change is user-visible.

## Notes

- Run `composer test` (PHPUnit on orchestra/testbench) and `npm run build` before opening the PR.
- `docs/demo.html` exercises the banner and settings modal in a plain browser against the built assets.
- Branch names use dashes, no slashes (e.g. `feat-consent-mode`).

# Contributing

Contributions are welcome via pull request on [GitHub](https://github.com/infernalmedia/laravel-cookie-consent).

## Before you start

Read [ARCHITECTURE.md](ARCHITECTURE.md) — in particular the consent state machine and the GTM contract, which constrain what can safely change.

## Requirements for a PR

- **Rebuilt assets.** If you touched `resources/js` or `resources/sass`, run `yarn prod` and include the rebuilt `public/` files in the same PR.
- **Conventional commits** in English, subject starting with a verb: `feat(scope):`, `fix(scope):`, `chore:` (see `git log` for examples).
- **All four locales updated** for any new or changed user-facing string (`en`, `fr`, `nl`, `es` under `resources/lang/`).
- **Docs updated** — `readme.md` for consumer-facing changes, `docs/google-tag-manager.md` if the consent contract or GTM setup changes.
- **A changelog entry** in `changelog.md` under an "Unreleased" heading if the change is user-visible.

## Notes

- There is no test suite or CI yet — reviewers verify with a clean `yarn prod` and by exercising the banner/modal in a host Laravel app.
- Branch names use dashes, no slashes (e.g. `feat-consent-mode`).

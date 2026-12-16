# Upgrading

## 1.x to 2.0

- PHP 8.4+ and Laravel 12/13 are now required.
- Republish the assets — the JS bundle is now an ES module and its markup changed:
  ```bash
  php artisan vendor:publish --provider="Infernalmedia\CookieConsent\CookieConsentServiceProvider" --tag="cookie-public" --force
  ```
- If you published `index.blade.php` or `head.blade.php` under `resources/views/vendor/cookie-consent`, republish (`--tag="cookie-views"`) and re-apply your changes: new `data-session-domain`/`data-cookie-secure` attributes feed the JS, and the script tag must be `type="module"`.
- If you added a custom settings link with an `<a>` tag, switch it to `<button type="button" class="js-lcc-settings-toggle">` so focus returns correctly.
- The `wicg-inert` polyfill is gone; the `inert` attribute is used natively.

## 1.3 to 1.4
This is an **optional** upgrade. There are only some styling changes.

To get all the latest changes you will have to upgrade the published files under your `public/vendor/cookie-consent` folder.

The simplest way (if you have not made any changes yourself) is to delete this folder and run:
```php
php artisan vendor:publish --provider="Infernalmedia\CookieConsent\CookieConsentServiceProvider" --tag="cookie-public"
```

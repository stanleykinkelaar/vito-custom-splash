# Changelog

## 1.0.1 - 2026-12-06

- Custom HTML is now written byte for byte: the page no longer gets an extra newline at the end.

## 1.0.0 - 2026-12-06

First release.

- Replaces the Vito splash page that servers show for hostnames no site serves.
- **Splash page** server feature with **Customize** (texts, links, colors, dark mode, or your own HTML) and **Deploy**.
- `php artisan custom-splash:deploy [server ids]` to update existing servers.
- Tested with Vito 4.3.0.

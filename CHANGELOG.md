# Changelog

## 1.1.0 - 2026-12-31

- New **Splash page** screen with a live preview, a list of servers that shows which page each one has, and a choice
  between your text and colors, your own HTML and Vito's page. In Vito's menu from Vito 4.4.0 on. It replaces the
  **Customize** dialog.
- **Fixed:** deploying to all servers could write the previous page, because Vito's queue workers remembered the settings
  they had read before.
- **Changed:** only Vito administrators can change the page, because every project shares it. Before, anyone who could
  update one server could change the page of all servers and deploy it to servers of other projects.
- Your own HTML is kept when you choose another page.

## 1.0.1 - 2026-12-06

- Custom HTML is now written byte for byte: the page no longer gets an extra newline at the end.

## 1.0.0 - 2026-12-06

First release.

- Replaces the Vito splash page that servers show for hostnames no site serves.
- **Splash page** server feature with **Customize** (texts, links, colors, dark mode, or your own HTML) and **Deploy**.
- `php artisan custom-splash:deploy [server ids]` to update existing servers.
- Tested with Vito 4.3.0.

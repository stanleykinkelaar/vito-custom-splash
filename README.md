# Custom Splash for VitoDeploy

[![tests](https://github.com/stanleykinkelaar/vito-custom-splash/actions/workflows/tests.yml/badge.svg)](https://github.com/stanleykinkelaar/vito-custom-splash/actions/workflows/tests.yml)

A [VitoDeploy](https://vitodeploy.com) 4.x plugin that replaces the page your servers show for hostnames that
no site serves. Out of the box, Vito answers those requests with its own VitoDeploy page. With this plugin it is
your page instead: your name, your words, your colors and links, or a complete HTML page of your own.

![The splash page in light mode](docs/screenshot-light.png)

<details>
<summary>Dark mode</summary>

![The splash page in dark mode](docs/screenshot-dark.png)

</details>

## How it works

When Vito installs nginx or Caddy on a server, it adds a default site (`000-default`) that serves
`/var/www/vito-splash/index.html` for every request that no other site claims. That covers a domain that still
points at the server after its site was removed, a typo in a subdomain, or a request for the bare IP address.

The plugin overrides the view Vito writes that file from. Every server Vito sets up from now on gets your page,
and the **Splash page** screen or the `custom-splash:deploy` command updates the servers you already have. Vito's
default vhost itself is left as it is.

## Installation

From the Vito interface:

1. Go to **Admin > Plugins**, click **Install** and enter
   `https://github.com/stanleykinkelaar/vito-custom-splash` as the GitHub URL.
2. Enable **Custom Splash** in the **Installed** tab.
3. Open **Splash page** in the menu and click **Save and deploy** to replace the page on the servers you already have.

Or by hand, as the `vito` user in the Vito directory:

```bash
git clone https://github.com/stanleykinkelaar/vito-custom-splash app/Vito/Plugins/Stanleykinkelaar/VitoCustomSplash
composer dump-autoload -o && php artisan optimize:clear && php artisan optimize
```

Then install it from the **Discovered** tab under **Admin > Plugins** and enable it in the **Installed** tab.

## Usage

Open **Splash page** in Vito's menu, or `/splash-page` on Vito 4.3.

![The Splash page screen in Vito, with the settings on the left and a live preview on the right](docs/settings.png)

- **Your text and colors** builds a page from a name, heading, message, up to two buttons, a footer and three colors.
  It can show the address the visitor asked for, and has a dark version for visitors in dark mode.
- **Your own HTML** is a complete page of your own, pasted or loaded from a file. It is written exactly as it is, so it
  can hold inline styles, scripts and embedded fonts. It is kept when you choose another page.
- **Vito's page** puts back the page Vito ships with, without uninstalling the plugin.

The preview follows what you type. **Save only** changes nothing on your servers; **Save and deploy** also writes the
page to every server in the project. The list of servers shows which ones have the current page, an older one, or a
deploy that failed.

From Vito 4.4.0 on the page is in Vito's menu. The release after 4.4.0 can also show plugin pages between its own menus;
until then the menu item opens the page by itself, with a link back. Vito 4.3 has no menu items for plugins, so
bookmark the address there.

The settings are shared by all servers. They live in `storage/app/vito-custom-splash/` (`settings.json` and,
when used, `custom.html`), so updating or reinstalling the plugin keeps them.

To update servers from the command line:

```bash
php artisan custom-splash:deploy        # every server with a webserver
php artisan custom-splash:deploy 3 5    # only these server ids
```

## Details

- The generated page is a single self-contained HTML file: no external fonts, scripts or images. It has
  `noindex, nofollow`, follows the visitor's light or dark mode, and respects reduced motion.
- All texts are escaped. Links must be `http` or `https` URLs and colors must be hex colors (`#0F766E`).
- The button text is black or white, whichever has more contrast with the accent color.
- Deploying writes the page and Vito's default vhost the same way Vito does when it installs the webserver, then
  reloads the webserver. Deploying to all servers runs in the background on Vito's `ssh` queue.
- Only Vito administrators can change the page, because every project shares it. Others can see it, and deploy it to
  the servers they can update.
- The preview runs in a sandbox, so scripts in your own HTML can't reach Vito.

## Uninstalling

Disable and uninstall **Custom Splash** under **Admin > Plugins**. Servers keep the page they have until Vito
writes its own page again; to do that straight away, choose **Vito's page** and click **Save and deploy** in each
project before you uninstall. The settings folder `storage/app/vito-custom-splash/` can be removed afterwards.

## Development

The tests run inside a Vito checkout, the same way the [workflow](.github/workflows/tests.yml) does:

```bash
git clone --branch 4.4.0 https://github.com/vitodeploy/vito && cd vito
composer install
git clone https://github.com/stanleykinkelaar/vito-custom-splash app/Vito/Plugins/Stanleykinkelaar/VitoCustomSplash
touch storage/database-test.sqlite .env && php artisan key:generate
vendor/bin/pest app/Vito/Plugins/Stanleykinkelaar/VitoCustomSplash/tests
```

## License

MIT, see [LICENSE](LICENSE).

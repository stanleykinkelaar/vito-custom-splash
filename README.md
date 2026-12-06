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
and the **Deploy** action or the `custom-splash:deploy` command updates the servers you already have. Vito's
default vhost itself is left as it is.

## Installation

From the Vito interface:

1. Go to **Admin > Plugins**, click **Install** and enter
   `https://github.com/stanleykinkelaar/vito-custom-splash` as the GitHub URL.
2. Enable **Custom Splash** in the **Installed** tab.
3. Open any server, go to **Features > Splash page > Deploy** and turn on **Deploy to all servers** to replace
   the page on the servers you already have.

Or by hand, as the `vito` user in the Vito directory:

```bash
git clone https://github.com/stanleykinkelaar/vito-custom-splash app/Vito/Plugins/Stanleykinkelaar/VitoCustomSplash
composer dump-autoload -o && php artisan optimize:clear && php artisan optimize
```

Then install it from the **Discovered** tab under **Admin > Plugins** and enable it in the **Installed** tab.

## Usage

Open a server and go to **Features > Splash page**.

- **Customize** sets the page: a name, the browser tab title, heading, message, up to two buttons, the footer,
  three colors, whether the requested hostname is shown, and whether visitors in dark mode get a dark version.
  Saving writes the page to this server; turn on **Deploy to all servers** to update every server.
- **Custom HTML** (in the same dialog) replaces the generated page with a complete HTML page of your own. It is
  written exactly as you paste it, so it can hold inline styles, scripts and embedded fonts. Leave it empty to
  keep the current one, or turn on **Remove the custom HTML** to go back to the generated page.
- **Page: Vito default page** puts back the page Vito ships with, without uninstalling the plugin.
- **Deploy** writes the current page to this server, or to all servers.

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
- Anyone who can update a server in Vito can change the page, which is shared by all servers.

## Uninstalling

Disable and uninstall **Custom Splash** under **Admin > Plugins**. Servers keep the page they have until Vito
writes its own page again; to do that straight away, choose **Page: Vito default page** and deploy to all servers
before you uninstall. The settings folder `storage/app/vito-custom-splash/` can be removed afterwards.

## Development

The tests run inside a Vito checkout, the same way the [workflow](.github/workflows/tests.yml) does:

```bash
git clone --branch 4.3.0 https://github.com/vitodeploy/vito && cd vito
composer install
git clone https://github.com/stanleykinkelaar/vito-custom-splash app/Vito/Plugins/Stanleykinkelaar/VitoCustomSplash
touch storage/database-test.sqlite .env && php artisan key:generate
vendor/bin/pest app/Vito/Plugins/Stanleykinkelaar/VitoCustomSplash/tests
```

## License

MIT, see [LICENSE](LICENSE).

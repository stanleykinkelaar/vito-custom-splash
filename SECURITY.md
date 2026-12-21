# Security

The plugin runs inside Vito, which holds SSH access to your servers, and it writes a page that every server serves to the public. Please report a weakness privately.

## Reporting a vulnerability

Use [Report a vulnerability](https://github.com/stanleykinkelaar/vito-custom-splash/security/advisories/new) on GitHub. Please do not open a public issue.

Include what you found, how to reproduce it, and which plugin and Vito versions you used. You will get an answer within a week. Once a fix is released, the advisory is published with credit to you, unless you prefer otherwise.

## What counts

* The splash page: text that ends up in it unescaped, or a link or color that gets past the checks (links must be `http` or `https`, colors hex). The **Custom HTML** option is meant to be raw HTML from a Vito admin, so that alone does not count.
* How the page is written to `/var/www/vito-splash` on your servers, and any command the plugin runs there.
* Anything that lets a Vito user see or change servers, projects or data they have no access to in Vito itself.

## Supported versions

Only the latest release gets fixes, on the Vito versions the tests run against: the current release, the newest beta and the 4.x branch.

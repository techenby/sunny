# SunnyHome website

The public website at [sunnyhome.app](https://sunnyhome.app): the landing page, comparison pages, costs and the legal pages. It's a [Statamic](https://statamic.dev) site with Blade templates and [Flux](https://fluxui.dev) components, so the pages look the same as the app at my.sunnyhome.app (the [`web/`](../web) folder).

## Running it locally

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
```

Flux Pro needs a license, the same as `web/`. Copy `web/auth.json` here, or run `composer config http-basic.composer.fluxui.dev <username> <license-key>`.

Set `SUNNY_APP_URL` to your local copy of the app (for example `https://sunny.test`), so the Log in and Register buttons go there.

Run the tests with `vendor/bin/pest`.

## Where things live

| What | Where |
| --- | --- |
| Page content | `content/collections/pages/*.md` |
| Comparison pages | `content/collections/alternatives/*.md` |
| Fields for each kind of page | `resources/blueprints/collections/` |
| Templates | `resources/views/` (Blade, not Antlers) |
| Hosting costs | `resources/data/cloud-costs.json`, copied from `web/` each month by the Web Sync Costs workflow |

Content is flat files in git. Edit it in the control panel at `/cp` on your own machine, or straight in the files, and commit the changes. The production server's files are replaced on every deploy, so changes made in its control panel don't last.

Create a control panel user with `php please make:user`. Users are kept out of git.

## Links to the app

Anything that belongs to the app goes to `SUNNY_APP_URL` (my.sunnyhome.app):

- `/i/*` (printed QR labels) and `/recipes/shared/*` (shared recipe links) redirect permanently.
- Sign-in, registration, settings, docs, OAuth, MCP and API paths redirect temporarily. Requests other than GET keep their method.
- Any other path the site doesn't have, like a household's own pages, redirects to the same path in the app.

In a comparison page's moving steps, a link that starts with `/` opens in the app.

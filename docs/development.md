# Development and packaging

## Layout

```
mailinsights/            extension package (what the marketplace installs)
  install/            installer.php, file.list, schema.sql, drop.sql
  server/             log parser, cron job, plugin
  interface/          panel pages, lists, form, templates, menu, languages, DNS checks
  tables.php          tables announced to the server through the datalog
  version
bin/build.sh          builds dist/mailinsights-<version>.pkg
bin/install-local.php installs or updates from a checkout
tests/run.php         unit checks for the log parser and DNS helpers
tests/fixtures/       anonymised mail.log and rspamd.log lines
tests/render-page.php renders a panel page from the CLI with a fake session (CSRF=1 adds a test token)
```

## Tests

```sh
php tests/run.php
docker run --rm -v "$PWD":/app -w /app php:7.4-cli php tests/run.php
```

Render a page on a test server as admin or as a client group:

```sh
cd /usr/local/ispconfig/interface/web/mail
php /root/ispconfig-mail-insights/tests/render-page.php mailinsights_mailbox.php admin 'id=1&range=7d'
```

## Release

1. Bump `mailinsights/version` (no trailing newline) and `CHANGELOG.md`.
2. `./bin/build.sh` → `dist/mailinsights-<version>.pkg` and `dist/mailinsights.pkg`.
3. Attach both to a GitHub release.

The package is a zip with a top-level `mailinsights/` directory, as expected by ISPConfig's extension installer.
Marketplace listing is handled by ISPConfig UG; send them the package, the name **Mail Insights**, the description from the
README, the license (BSD-3-Clause) and the repository URL.

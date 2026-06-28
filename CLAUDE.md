# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

A demo repository for spinning up a **Drupal 11** site inside Docker, targeted at CodeSandbox / devcontainer environments. It is a `drupal/recommended-project` Composer template plus the Docker, MySQL, and Claude Code tooling needed to bring a working site up from a single command.

## Bootstrapping

The entire environment is built by one script — run it from the repo root in a shell:

```sh
./setup.sh
```

`setup.sh` does, in order:
1. Seeds `web/themes`, `web/modules`, `web/sites` and `composer.json`/`composer.lock` on the host by extracting them from the stock `drupal` image (these are gitignored-by-convention scaffold files, not hand-authored).
2. `docker compose up -d` (builds the `drupal` image from `Dockerfile`, starts `mysql`).
3. Runs `claude-cli-install.sh` (installs uv, Node/npx, Claude Code CLI, spec-kit).
4. Installs `default-mysql-client`, `drush/drush`, and dev deps (`phpunit/phpunit`, `drupal/core-dev`) **inside the drupal container** at `/opt/drupal`.
5. `drush site:install standard` against the DB to create a working site (admin/admin, site name "Drupal App").

After it completes, the site is at **http://localhost:8080** and MySQL/MariaDB at **localhost:3306**.

## Container layout (important)

There are two distinct paths inside the `drupal` container and conflating them is the most common mistake here:

- **`/opt/drupal`** — the Composer project root. `composer.json`, `composer.lock`, `vendor/` (drush, phpunit), and the real `web/` docroot live here. **All `composer` and `drush` commands target this directory.**
- **`/var/www/html`** — Apache docroot. Only `themes/`, `modules/`, `sites/` are bind-mounted here from the host (`./web/*`).

The host only mounts a subset of the project (`web/themes`, `web/modules`, `web/sites`, `config`, `composer.json`, `composer.lock`) into the container — Drupal core and `vendor/` are **not** on the host. To inspect or change core/vendor code you must `exec` into the container.

## Common commands

All Drupal tooling runs inside the container via `docker compose exec drupal`:

```sh
# Drush (site admin, cache, config, etc.)
docker compose exec drupal drush <command>
docker compose exec drupal drush cr                 # rebuild cache
docker compose exec drupal drush cim / cex          # config import / export (./config)
docker compose exec drupal drush uli                # one-time admin login link

# Composer — ALWAYS pass the working dir
docker compose exec drupal composer require drupal/<module> --working-dir=/opt/drupal

# Reinstall the site from scratch
docker compose exec drupal /opt/drupal/vendor/bin/drush site:install standard \
  --db-url="mysql://root:password@mysql/drupal" --yes
```

### Tests (PHPUnit)

`drupal/core-dev` + `phpunit/phpunit` are installed under `/opt/drupal`. Run from there:

```sh
# All tests for a module
docker compose exec --workdir /opt/drupal drupal vendor/bin/phpunit web/modules/custom/<module>

# A single test class or method
docker compose exec --workdir /opt/drupal drupal vendor/bin/phpunit \
  web/modules/custom/<module>/tests/src/Unit/SomeTest.php
docker compose exec --workdir /opt/drupal drupal vendor/bin/phpunit --filter testMethodName <path>
```

Custom modules belong in `web/modules/custom/` and custom themes in `web/themes/custom/` (see `installer-paths` in `composer.json`); contrib goes in the `contrib/` siblings and is managed by Composer.

## Config

- DB credentials are set in `docker-compose.yml` (`root` / `password`, database `drupal`). Drush connects via host `mysql` (the compose service name), not `localhost`, from inside the container.
- Drupal config sync directory is `./config` on the host, mounted at `/opt/drupal/config`.

## Security note

`.env` currently contains a live `ANTHROPIC_API_KEY` and is **not** gitignored (there is no `.gitignore`). Do not commit it; rotate the key if it has been pushed. `claude-cli-install.sh` also enables `dangerouslySkipPermissions` globally — expected for the sandboxed devcontainer, but be aware it is on.

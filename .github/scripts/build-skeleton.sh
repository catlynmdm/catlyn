#!/usr/bin/env bash
# Builds the catlyn/skeleton project (what `composer create-project catlyn/skeleton` installs)
# from the application in this monorepo.
#
# Usage: .github/scripts/build-skeleton.sh <output-dir> [tag]
#
# The skeleton gets the tracked app files, and a composer.json that installs the Catlyn
# packages from Packagist instead of from packages/*. With a pre-release tag such as
# v1.0.0-beta.2, minimum-stability is lowered so that the skeleton can install it.
#
# Like Pimcore's skeleton it stays lean: the workspace UI (catlyn/workspace-bundle) is a separate
# package that a project adds with composer require, and docker compose pulls the published
# catlynmdm/php image instead of building it.
set -euo pipefail

out=${1:?usage: build-skeleton.sh <output-dir> [tag]}
tag=${2:-}
root=$(git rev-parse --show-toplevel)

# The tracked files the app needs. Monorepo tooling (tests, phpstan, rector, CI, docs, branding) stays out.
paths=(
  .docker .editorconfig .env .gitattributes .gitignore
  bin config docker-compose.yaml public src templates translations var
  LICENSE.md NOTICE.md gpl-3.0.txt
)

rm -rf "$out"
mkdir -p "$out"
git -C "$root" archive --format=tar HEAD -- "${paths[@]}" | tar -x -C "$out"

# no data model: the monorepo's classes are its test and demo fixtures. Like Pimcore's skeleton,
# a project starts without classes.
rm -rf "$out/var/classes"
mkdir -p "$out/var/classes"
touch "$out/var/classes/.gitkeep"
# the demo store's workflow is imported from demo/ in the monorepo; the demo build ships it itself
rm -f "$out/config/packages/dev/product_workflow.yaml"

stability=""
case "$tag" in
  *-alpha*|*-ALPHA*) stability=alpha ;;
  *-beta*|*-BETA*)   stability=beta ;;
  *-rc*|*-RC*)       stability=RC ;;
esac

jq --arg stability "$stability" '
  .name = "catlyn/skeleton"
  | .description = "Catlyn project skeleton: an empty Catlyn PIM / MDM application to start a project from"
  | .homepage = "https://catlyn.io"
  | .keywords = ["catlyn", "pim", "mdm", "dam", "skeleton"]
  | del(.repositories)
  | .require |= del(."catlyn/workspace-bundle")
  | del(."autoload-dev")
  | ."require-dev" |= del(
      ."codeception/codeception", ."codeception/module-symfony",
      ."phpstan/phpstan", ."phpstan/phpstan-symfony", ."rector/rector"
    )
  | if $stability != "" then ."minimum-stability" = $stability else . end
' "$root/composer.json" > "$out/composer.json"

# The workspace UI comes with its own package
grep -v 'CatlynWorkspaceBundle' "$out/config/bundles.php" > "$out/config/bundles.php.tmp"
mv "$out/config/bundles.php.tmp" "$out/config/bundles.php"
# its firewall line goes into security.yaml together with the bundle (see the README)
awk '/^ *# Product workspace:/ { next } /catlyn_workspace.firewall_settings/ { next } { print }' \
  "$out/config/packages/security.yaml" > "$out/config/packages/security.yaml.tmp"
mv "$out/config/packages/security.yaml.tmp" "$out/config/packages/security.yaml"

# pull the published image instead of building it: drop the build: blocks of the services
awk '
  /^        build:$/ { skip = 1; next }
  skip && /^          / { next }
  { skip = 0; print }
' "$out/docker-compose.yaml" > "$out/docker-compose.yaml.tmp"
mv "$out/docker-compose.yaml.tmp" "$out/docker-compose.yaml"
# a project opens at http://localhost; CATLYN_HTTP_PORT picks another port (the monorepo uses 8090)
grep -qF '"127.0.0.1:${CATLYN_HTTP_PORT:-8090}:80"' "$out/docker-compose.yaml"
sed -i.bak 's#"127.0.0.1:${CATLYN_HTTP_PORT:-8090}:80"#"127.0.0.1:${CATLYN_HTTP_PORT:-80}:80"#' "$out/docker-compose.yaml"
rm "$out/docker-compose.yaml.bak"

cat > "$out/README.md" <<'EOF'
# Catlyn project skeleton

An empty [Catlyn](https://github.com/catlynmdm/catlyn) application to start a project from.
You need Docker, nothing else.

```bash
docker run -u "$(id -u):$(id -g)" --rm -v "$PWD":/var/www/html catlynmdm/php:8.5 \
    composer create-project catlyn/skeleton my-project
cd my-project
docker compose up -d
docker compose exec php vendor/bin/catlyn-install
```

Then open the admin UI at <http://localhost/admin>.

Port 80 already in use? Start with `CATLYN_HTTP_PORT=8080 docker compose up -d` and open <http://localhost:8080> instead.

On Linux, if your user id is not 1000, run `export CATLYN_UID=$(id -u) CATLYN_GID=$(id -g)` before
`docker compose up`.

## Add the Catlyn workspace UI

The workspace, the product data UI at `/app`, is a bundle of its own. It works with whatever classes
your project has: every class gets a list, filters and a detail page without extra configuration.

```bash
docker compose exec php composer require catlyn/workspace-bundle
```

Enable it in `config/bundles.php`:

```php
Vezo\CatlynWorkspaceBundle\CatlynWorkspaceBundle::class => ['all' => true],
```

add its firewall to `config/packages/security.yaml`, under `firewalls`, after `catlyn_admin`:

```yaml
        catlyn_workspace: '%catlyn_workspace.firewall_settings%'
```

and install it:

```bash
docker compose exec php bin/console catlyn:bundle:install CatlynWorkspaceBundle
```

Then open <http://localhost/app>.

This repository is generated from the [catlynmdm/catlyn](https://github.com/catlynmdm/catlyn)
monorepo. Do not send pull requests here: open them in the monorepo.

Licensed under the GNU General Public License v3.0 (GPLv3). See [LICENSE.md](LICENSE.md).
EOF

echo "Skeleton written to $out"

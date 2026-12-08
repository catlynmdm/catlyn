#!/usr/bin/env bash
# Builds the catlyn/skeleton project (what `composer create-project catlyn/skeleton` installs)
# from the application in this monorepo.
#
# Usage: .github/scripts/build-skeleton.sh <output-dir> [tag]
#
# The skeleton gets the tracked app files, and a composer.json that installs the Catlyn
# packages from Packagist instead of from packages/*. With a pre-release tag such as
# v1.0.0-beta.2, minimum-stability is lowered so that the skeleton can install it.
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
  | del(."autoload-dev")
  | ."require-dev" |= del(
      ."codeception/codeception", ."codeception/module-symfony",
      ."phpstan/phpstan", ."phpstan/phpstan-symfony", ."rector/rector"
    )
  | if $stability != "" then ."minimum-stability" = $stability else . end
' "$root/composer.json" > "$out/composer.json"

cat > "$out/README.md" <<'EOF'
# Catlyn project skeleton

An empty [Catlyn](https://github.com/catlynmdm/catlyn) application to start a project from.

```bash
COMPOSER_MEMORY_LIMIT=-1 composer create-project catlyn/skeleton my-project
cd my-project
docker compose up -d --build
docker compose exec php vendor/bin/catlyn-install
```

Then open the admin UI at <http://localhost:8090/admin>.

This repository is generated from the [catlynmdm/catlyn](https://github.com/catlynmdm/catlyn)
monorepo. Do not send pull requests here: open them in the monorepo.

Licensed under the GNU General Public License v3.0 (GPLv3). See [LICENSE.md](LICENSE.md).
EOF

echo "Skeleton written to $out"

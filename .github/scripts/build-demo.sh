#!/usr/bin/env bash
# Builds the catlyn/demo project (what `composer create-project catlyn/demo` installs):
# the skeleton plus the demo computer store from demo/.
#
# Usage: .github/scripts/build-demo.sh <output-dir> [tag]
#
# Like the skeleton, it is built from the committed files (HEAD), not the working tree.
set -euo pipefail

out=${1:?usage: build-demo.sh <output-dir> [tag]}
tag=${2:-}
root=$(git rev-parse --show-toplevel)

"$root/.github/scripts/build-skeleton.sh" "$out" "$tag" > /dev/null

# demo/src holds App\ classes and goes into the app's src/; the command reads its data from demo/data.
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
git -C "$root" archive --format=tar HEAD -- demo | tar -x -C "$tmp"
cp -R "$tmp/demo/src/." "$out/src/"
mkdir -p "$out/demo"
cp -R "$tmp/demo/data" "$out/demo/data"

# the demo shows the workspace UI, so it brings the bundle the skeleton leaves out
workspace=$(jq -r '.require."catlyn/workspace-bundle"' "$root/composer.json")
jq --arg workspace "$workspace" '
  .name = "catlyn/demo"
  | .description = "Catlyn demo: a computer store with products, variants, categories and photos, to try Catlyn"
  | .keywords = ["catlyn", "pim", "mdm", "dam", "demo"]
  | .require["catlyn/workspace-bundle"] = $workspace
' "$out/composer.json" > "$tmp/composer.json"
mv "$tmp/composer.json" "$out/composer.json"
git -C "$root" show HEAD:config/bundles.php > "$out/config/bundles.php"
git -C "$root" show HEAD:config/packages/security.yaml > "$out/config/packages/security.yaml"
# German, French and Italian names for the demo data model, in the admin translations
mkdir -p "$out/translations"
cp "$tmp/demo/translations/"admin.*.yaml "$out/translations/"
# the review workflow the demo products go through
cp "$tmp/demo/config/product_workflow.yaml" "$out/config/packages/product_workflow.yaml"
# the demo store's data model; catlyn-install creates the classes from these
for class in Product Category; do
  git -C "$root" show "HEAD:var/classes/definition_$class.php" > "$out/var/classes/definition_$class.php"
done

# catlyn-install loads the demo store when it is done
[ -n "$(tail -c1 "$out/config/installer.yaml")" ] && echo >> "$out/config/installer.yaml"
printf '    App\\EventSubscriber\\DemoDataSubscriber: ~\n' >> "$out/config/installer.yaml"

cat > "$out/README.md" <<'EOF'
# Catlyn demo

A [Catlyn](https://github.com/catlynmdm/catlyn) application with a demo computer store: 99 products in
13 categories, 44 variants and real product photos.

```bash
docker run -u "$(id -u):$(id -g)" --rm -v "$PWD":/var/www/html catlynmdm/php:8.5 \
    composer create-project catlyn/demo my-project
cd my-project
docker compose up -d
docker compose exec php vendor/bin/catlyn-install
```

Then open the workspace at <http://localhost/app> or the admin UI at <http://localhost/admin>.

Port 80 already in use? Start with `CATLYN_HTTP_PORT=8080 docker compose up -d` and open <http://localhost:8080> instead.

The demo also has one user per team, all with the password `Catlyn-Demo-2026!`, to show what each
role sees: `pm.mueller` (product manager), `content.schmidt` (marketing), `pricing.weber`
(pricing), `translator.dubois` (translations), `logistics.fischer` (logistics) and `sales.meier`
(sales, read only).

On Linux, if your user id is not 1000, run `export CATLYN_UID=$(id -u) CATLYN_GID=$(id -g)` before
`docker compose up`.

Brands, products, descriptions and EANs are fictional. The photos are public domain (CC0 or Public
Domain Mark), see [demo/data/CREDITS.md](demo/data/CREDITS.md). Run `app:demo:install` again to
reset the demo data.

This repository is generated from the [catlynmdm/catlyn](https://github.com/catlynmdm/catlyn)
monorepo. Do not send pull requests here: open them in the monorepo.

Licensed under the GNU General Public License v3.0 (GPLv3). See [LICENSE.md](LICENSE.md).
EOF

echo "Demo written to $out"

#!/usr/bin/env bash
# Creates or updates the issue labels for a Catlyn repo.
# Usage: ./scripts/setup-labels.sh owner/repo [--delete-defaults]
set -euo pipefail

# name | color | description
LABELS='
type: bug                 | 0b4f8a | Something is broken or behaves differently than documented
type: feature             | 1565c0 | A new capability that does not exist yet
type: enhancement         | 1e88e5 | Improvement to something that already works
type: refactor            | 42a5f5 | Code cleanup with no change in behaviour
type: docs                | 64b5f6 | Documentation, guides or code comments
type: test                | 90caf9 | Adding or fixing tests
type: chore               | bbdefb | Tooling, dependencies, CI and other upkeep
type: question            | 5c6bc0 | A question about usage or how something works
type: security            | 0d2b5e | Security issue or hardening work

priority: critical        | b60205 | Production down, data loss or security risk: fix now
priority: high            | e4572e | Important, should go into the next release
priority: medium          | f29e8e | Normal priority, planned when there is capacity
priority: low             | cfcfcf | Nice to have, no fixed timeline

status: needs triage      | fbca04 | New issue, not yet reviewed by a maintainer
status: needs info        | fef2c0 | Waiting for more details from the reporter
status: confirmed         | f9d0c4 | Reproduced and accepted as valid
status: in progress       | 7057ff | Someone is actively working on this
status: blocked           | d93f0b | Cannot move forward until something else is resolved
status: needs review      | a371f7 | Pull request is ready for code review
status: ready to merge    | 5319e7 | Approved and passing checks, can be merged
status: wontfix           | e6e6e6 | Valid, but we decided not to change it
status: duplicate         | d4c5f9 | Already reported in another issue or PR
status: stale             | bfbfbf | No activity for a while, may be closed soon

area: core                | 004d40 | Kernel, bundles and shared framework code
area: data objects        | 00695c | Classes, fields, object editor and versioning
area: classification store| 00796b | Classification store groups, keys and collections
area: dam                 | 00897b | Digital asset management: assets, folders, metadata
area: assets storage      | 009688 | Storage adapters, thumbnails and file handling
area: new ui              | 26a69a | The new workspace UI bundle
area: classic admin       | 4db6ac | The classic ExtJS admin interface
area: api                 | 80cbc4 | REST and GraphQL endpoints
area: datahub             | 006064 | Data Hub configs, imports and exports
area: workflows           | 00838f | Workflow definitions, places and transitions
area: permissions         | 0097a7 | Users, roles and workspace permissions
area: sso                 | 00acc1 | Single sign-on: OIDC, SAML and identity providers
area: data quality        | 26c6da | Completeness rules, validation and scoring
area: search              | 4dd0e1 | Search index, filters and grid queries
area: installer           | 80deea | Install, skeleton, demo and first-run setup
area: docker              | 0e7c86 | Docker images, compose files and deployment
area: migration           | 2b9e8f | Upgrading from Pimcore or between Catlyn versions
area: performance         | 48b1a5 | Speed, memory use and query efficiency
area: i18n                | 6cc4bc | Localization of the UI and data
area: docs site           | 99d8d2 | The documentation website

integration: shopify      | 0e8a16 | Shopify connector
integration: magento      | 2ea44f | Magento / Adobe Commerce connector
integration: odoo         | 3fb950 | Odoo connector
integration: sap          | 56d364 | SAP connector
integration: s3           | 7ee787 | Amazon S3 and S3-compatible storage
integration: azure blob   | a6e7b0 | Azure Blob Storage

compat: pimcore 11        | b54708 | Compatibility with Pimcore 11 CE
compat: php 8.4           | d4710b | PHP 8.4 support
compat: mysql 8           | e8821d | MySQL 8 support
compat: mariadb           | f0883e | MariaDB support
compat: symfony           | f6a35c | Symfony version support
breaking change           | bc4c00 | Changes behaviour or APIs in a way that needs action on upgrade

good first issue          | 7057ff | Small, well scoped task for new contributors
help wanted               | 008672 | Maintainers would welcome a pull request
hacktoberfest             | ff7518 | Eligible for Hacktoberfest contributions
first-timers-only         | e99695 | Reserved for someone making their first open-source contribution
mentor available          | f78fb5 | A maintainer can guide you through this one
translation               | c2e0c6 | New or updated translations
community contribution    | 2da44e | Submitted by a community member

size: xs                  | f6f8fa | Under an hour
size: s                   | e1e4e8 | A few hours
size: m                   | c6cbd1 | About a day
size: l                   | 959da5 | Several days
size: xl                  | 6a737d | A week or more, consider splitting

release: next             | 1d76db | Planned for the next release
release: backport         | 5ab0d9 | Should be backported to a maintained branch
release: changelog        | 8fc9e8 | Worth a mention in the changelog
release: lts              | 0052cc | Relevant to the long-term support branch
'

# GitHub's defaults. "good first issue" and "help wanted" stay because we reuse them.
DEFAULTS=(bug documentation duplicate enhancement invalid question wontfix)

usage() { echo "Usage: $0 owner/repo [--delete-defaults]" >&2; exit 1; }

repo=""
delete_defaults=false
for arg in "$@"; do
  case "$arg" in
    --delete-defaults) delete_defaults=true ;;
    -h|--help) usage ;;
    -*) echo "Unknown option: $arg" >&2; usage ;;
    *) [[ -z "$repo" ]] && repo="$arg" || usage ;;
  esac
done
[[ "$repo" =~ ^[^/]+/[^/]+$ ]] || usage

command -v gh >/dev/null || { echo "gh CLI not found: https://cli.github.com" >&2; exit 1; }
gh auth status >/dev/null 2>&1 || { echo "Run 'gh auth login' first." >&2; exit 1; }

trim() { local s="$1"; s="${s#"${s%%[![:space:]]*}"}"; echo "${s%"${s##*[![:space:]]}"}"; }

count=0
while IFS='|' read -r name color desc; do
  name=$(trim "$name")
  [[ -z "$name" ]] && continue
  color=$(trim "$color")
  desc=$(trim "$desc")
  gh label create "$name" --repo "$repo" --color "$color" --description "$desc" --force >/dev/null
  echo "  ok  $name"
  count=$((count + 1))
done <<< "$LABELS"
echo "$count labels created or updated in $repo"

if $delete_defaults; then
  for name in "${DEFAULTS[@]}"; do
    if gh label delete "$name" --repo "$repo" --yes >/dev/null 2>&1; then
      echo "  del $name"
    fi
  done
fi

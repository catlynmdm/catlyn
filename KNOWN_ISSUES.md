# Known issues

Problems we know about that are not fixed yet. Each entry says why it is still open.

## Security advisories inherited from upstream

Catlyn 1.0 is based on Pimcore 11.5.14.1. Advisories published against that version have not been fixed in Catlyn yet. They are listed in the "Security Status" section of [README.md](README.md).

**Why open:** the fixes were not released as open source for the 11.x line. They will be fixed in a separate security track, before the LTS promise is published (see [docs/upgrade-plan.md](docs/upgrade-plan.md), section 3).

## Workflow transitions without `options` break the container build

A workflow transition configured without an `options` key stops the container from compiling, with `Undefined array key "options"` in `CoreBundle/src/DependencyInjection/Compiler/WorkflowPass.php`. As a workaround, give every transition an `options` block, for example `options: { label: 'Submit' }`.

**Why open:** this is an upstream bug, found while writing the workflow tests in Step 1 of the upgrade. It needs a fix in the config tree (a default for `options`), which is a behaviour change. It will get its own commit, not one mixed into the upgrade steps.

---
title: Users and permissions
---

# Users and permissions

Users and roles are managed in the admin UI under *Settings → Users / Roles*. A user gets the rights of their roles plus their own. Users marked as **admin** may do everything.

## Workspace permissions

| Permission | Allows |
| --- | --- |
| *Product Workspace* (`catlyn_workspace_access`) | Signing in to the workspace at all |
| `catlyn_workspace_configure_classes` | Class settings, completeness rules and channels |
| `catlyn_workspace_manage_shared_views` | Sharing saved views with roles, and setting class default views |
| `catlyn_workspace_bulk_edit` | Bulk edit, publishing and workflow jobs |
| `catlyn_workspace_export` | CSV and Excel exports |
| *Classic admin (/admin)* (`catlyn_classic_admin_access`) | Opening the admin UI |

## Folder rights

On top of these, the usual object rights apply in the workspace exactly as in the admin UI. Under a user's or role's **Workspaces** tab, you grant rights per folder of the object tree: list, view, save, publish, create, delete, see versions, and more.

- The most specific folder entry wins. A user with rights on `/Products` but none on `/Products/Archive` doesn't see the archive.
- A user's own entry wins over their roles' entries for the same folder.
- Lists, counts in the sidebar, quick search and exports only include objects the user may view.

**Language rights** in the same entry limit which languages of localized fields a user may see and edit. **Custom layouts** decide which fields a user sees and which are read-only.

## The classic admin

Only admins and users with *Classic admin (/admin)* can open `/admin`. Everyone else gets a page that points them to the workspace. This keeps day-to-day users in the workspace while modellers and administrators keep the admin UI.

When the workspace was installed, every user and role that existed at that moment got this permission, so nobody lost access. Users and roles created later don't have it: tick it for those who need it.

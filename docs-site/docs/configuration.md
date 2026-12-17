---
title: Configuration
description: "Configure the Catlyn workspace: base path, firewall, branding, jobs transport, export directory and the other catlyn_workspace options."
---

# Configuration

## Where the workspace lives

The workspace runs at the path in the parameter `catlyn_workspace.base_path`. A standard install uses `/app`, set in `config/config.yaml`:

```yaml
parameters:
    catlyn_workspace.base_path: '/app'   # default '/'; the API is at {base}/api/v1
```

Keep a path of its own when you use the CMS, so the workspace never clashes with website pages. A PIM-only install can use `/`.

The workspace needs its firewall in `config/packages/security.yaml`, after the admin one:

```yaml
security:
    firewalls:
        catlyn_admin: '%catlyn_admin_bundle.firewall_settings%'
        catlyn_workspace: '%catlyn_workspace.firewall_settings%'
```

## Workspace options

All keys are optional. Put them in `config/packages/catlyn_workspace.yaml`:

```yaml
catlyn_workspace:
    title: 'Catlyn PIM'                       # header and browser tab
    default_page_size: 50                     # 10 to 500
    grid_thumbnail: catlyn_workspace_grid     # thumbnail config for grid images
    upload_folder: '/Workspace uploads'       # where uploads from the workspace go
    max_upload_mb: 20
    jobs_transport: catlyn_core               # null runs jobs during the request
    export_dir: '%kernel.project_dir%/var/catlyn-workspace-exports'
    frontend_extensions: []                   # ES modules to load, see Extending
    session_timeout: 60                       # idle minutes before signing in again; 0 = off
    reset_token_ttl: 60                       # minutes a password reset link works
    password_policy:                          # for password reset in the workspace
        min_length: 10
        uppercase: true
        lowercase: true
        digit: true
        symbol: false
    global_search:                            # Ctrl+K
        assets: true                          # search asset file names
        documents: true                       # search document names and page titles
        per_group: 5                          # results per class or kind
    theme:                                    # colours and logos; admins can change them under Settings → Appearance
        action: '#1d4ed8'                     # buttons, links, open menu item; needs 4.5:1 on white
        accent: '#00d4ff'                     # highlights such as the active-item stripe
        logo: null                            # URL; null uses the built-in logo
        logo_inverse: null                    # logo on the dark sign-in panel
        logo_mark: null                       # square mark for the collapsed sidebar
        favicon: null
    demo_login:                               # public demo installs only
        username: demo
        password: demo
    menu_sections:                            # group the sidebar, e.g. by area
        - { id: pim, label: PIM, items: ['class:Product', 'class:Category'] }
        - { id: dam, label: DAM, items: [assets] }
    sso_buttons:                              # extra buttons on the sign-in page
        - { label: 'Sign in with Microsoft', url: '/sso/entra/start', icon: '/bundles/mysso/entra.svg' }
    firewall_context: catlyn_admin           # one sign-in for the workspace and the classic admin
    object_actions:                           # "Send to …" buttons on the object page
        - id: shopify
          target: Shopify                     # the button reads "Send to Shopify" in the user's language
          icon: 'brand:shopify'               # brand:<name>, iconoir:<name> or an image URL
          classes: [Product]                  # leave empty for every class
          url: '/my-connector/shopify/send'   # receives POST {"className", "id"}, answers {"message"}
    demo:                                     # public demo installs only
        restricted_apps: [sso, ai-assistant]  # shown, with "Request a demo", but not usable
        restricted_actions: [shopify]         # object_actions that only say they are off in the demo
        lock_language: true                   # no language switcher; the browser's language is used
        contact_url: 'https://example.com/contact'
        login_buttons:                        # example buttons while single sign-on is restricted
            - { label: 'Continue with Google', icon: 'brand:google-g' }
            - { label: 'Continue with Microsoft', icon: 'brand:microsoft' }
    dam:                                      # asset library
        required_metadata: [title, alt]       # metadata keys every asset should have
        expiry_field: rights_expire           # date field that ends the usage rights
    dashboard:                                # default for users who haven't arranged their own
        widgets:
            - { type: totals, class: Product, size: 3 }
            - { type: quality, class: Product, range: 30d, size: 1, options: { threshold: 80 } }
```

| Key | Notes |
| --- | --- |
| `jobs_transport` | Bulk edits and exports are sent to this Messenger transport. Make sure a worker consumes it. `null` runs them during the request, which is fine for small installs. |
| `session_timeout` | Applies to the workspace only. "Remember me" sessions last two weeks. |
| `reset_token_ttl` | Reset mails need the main domain set in the admin UI under *Settings → System settings*. The link is built from it, never from the request. |
| `theme` | The defaults. A change under *Settings → Appearance* is stored over them, and *Use default* goes back. Logos are URLs, for example files in your `public/` folder. |
| `demo_login` | Shows the account on the sign-in page with a one-click sign-in button. Use it only on public demo installs, never on a real one. |
| `menu_sections` | Sidebar sections shown after *Overview*, in this order. `items` lists menu entries by id: `class:<ClassName>` for a class, `assets`, `reports`, `users`, `settings` and so on. An entry not listed stays in its usual section; a section with no entries the user may open is not shown. Hide a class from the menu in its class settings instead. |
| `sso_buttons` | Only adds buttons. The SSO flow itself comes from another bundle. The single sign-on app adds its own buttons, one per provider, without this key. |
| `firewall_context` | A parameter, not a key under `catlyn_workspace`: set `catlyn_workspace.firewall_context` under `parameters`. With the default, signing in to the workspace also signs you in to the classic admin, so pages of apps open inside the workspace. Give it another name to keep the two sign-ins apart. |
| `dam` | See [Asset library](#asset-library) below. |
| `demo` | For a public demo. An app listed in `restricted_apps` stays visible in the marketplace and the sidebar with a **Demo** label; its page explains that it is not switched on and offers **Request a demo**, which opens `contact_url` (a page or a `mailto:` address). It cannot be switched on from the marketplace. While `sso` is restricted, `login_buttons` are shown on the sign-in page; selecting one shows the same note and starts no sign-in. An action in `restricted_actions` keeps its button, which only explains that sending is off in the demo. `lock_language` hides the language switcher everywhere in the workspace; everyone sees the workspace in their browser's language. Leave `demo` out on a real install. |
| `object_actions` | Buttons on the object page that send the object to another system, such as a shop. The workspace posts `{"className": …, "id": …}` to `url` and shows the `message` of the answer. `classes` limits the button to some classes. An action without `url` only appears when the demo lists it in `restricted_actions`. |

## Asset library

`dam.required_metadata` lists the metadata keys every asset is expected to have. They are marked *Required* on the asset page, count toward its completeness and come first under the *Missing metadata* filter. It is a starting point: once someone changes the *Required* switch under **Assets → Metadata fields**, the list stored there applies instead.

`dam.expiry_field` names a date field. Once that date has passed, the asset counts as *Expired*: it gets a badge on its card and falls under the *Expired* status filter. Leave it out to hide the status filter.

The fields themselves are Catlyn's predefined asset metadata. Add them under **Assets → Metadata fields** in the workspace, or under *Settings → Predefined asset metadata* in the classic admin.

Public links to assets are served at `<workspace path>/s/<token>`, for example `/app/s/…`. They need no extra configuration. If a proxy or CDN sits in front of the workspace, let that path through without a sign-in.

## Classic admin demo account

On a public demo, the classic admin's sign-in page (`/admin/login`) can fill in a demo account and show it above the form. Put it in `config/packages/catlyn_admin.yaml`, and only on demo installs:

```yaml
catlyn_admin:
    demo_login:
        username: demo
        password: demo
```

## Per-class settings

Columns, filters, search fields, detail sections and completeness rules are set in the workspace under **Settings**, not in YAML. See [Class settings](./workspace/class-settings.mdx). They are stored in the database; move them between environments with `catlyn:workspace:config:export` and `catlyn:workspace:config:import`.

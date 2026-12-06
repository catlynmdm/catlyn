# Catlyn brand kit

Tagline: **One Platform. Every Product.**

## Logo files (`dist/`)

| File | Use |
| --- | --- |
| `catlyn-logo-light-bg.svg` / `.png` | Horizontal logo for light backgrounds |
| `catlyn-logo-dark-bg.svg` / `.png` | Horizontal logo for dark backgrounds |
| `catlyn-logo-tagline-light-bg.svg` / `-dark-bg.svg` | Horizontal logo with tagline |
| `catlyn-logo-stacked-light-bg.svg` / `-dark-bg.svg` | Mark above wordmark |
| `catlyn-logo-white.svg` | Single-colour white version |
| `catlyn-mark.svg` | Mark only (gradient) |
| `catlyn-mark-white.svg` / `catlyn-mark-navy.svg` | Mark only, single colour |
| `catlyn-app-icon.svg` / `catlyn-app-icon-512.png` | App icon: gradient tile with white mark |
| `catlyn-icon-dark.svg`, `favicon-*.png`, `favicon.ico` | Favicons: navy tile with gradient mark |
| `apple-touch-icon-180.png` | iOS home-screen icon |
| `catlyn-login-background.jpg` | Admin login background |

Run `python3 branding/build.py` to regenerate the kit and copy it into the admin UI. It needs `fontTools`, `Pillow` and `rsvg-convert`.

## Colours

| Token | Hex | Use |
| --- | --- | --- |
| `--color-primary` | `#00D4FF` | Cyan: primary actions, highlights |
| `--color-primary-hover` | `#00B8E6` | Primary hover state |
| `--color-secondary` | `#3B82F6` | Blue: selection, links |
| `--color-accent` | `#8B5CF6` | Violet: accents |
| `--color-background` | `#0B1F44` | Dark navy base: sidebar, toolbars, login |
| `--color-surface` | `#111827` | Panels, input fields on dark backgrounds |
| `--color-border` | `#2D3748` | Lines and borders on dark backgrounds |
| `--color-text` | `#F8FAFC` | Headings and text on dark backgrounds |
| `--color-text-muted` | `#94A3B8` | Secondary text |
| Success / Warning / Error / Neutral | `#10B981` / `#F59E0B` / `#EF4444` / `#64748B` | Status colours |

Brand gradient: `#00D4FF → #3B82F6 → #8B5CF6`.

## How the admin UI theme maps

These colour replacements were applied to the admin UI stylesheets (`packages/admin-ui-classic-bundle/public/css`, `public/extjs/css`):

| Upstream | Catlyn | Role |
| --- | --- | --- |
| `#3c3f41` | `#0B1F44` | Dark chrome: sidebar, toolbars, dark buttons |
| `#393c3f` / `#2a2d30` / `#0c0f12` | `#16305E` / `#081733` / `#071631` | Navy shades |
| `#5795cb` / `#477aa6` / `#77b0e2` / `#89bae6` | `#3B82F6` / `#2563EB` / `#60A5FA` / `#93C5FD` | Selection and focus |
| `#d3e0ec` … `#dee3e8` | `#D6E8FB` … `#DDE9F7` | Light selection tints |
| `#6428b4` (Pimcore purple) | `#3B82F6`, or the cyan → blue gradient | Buttons, accents |

## Typeface

The wordmark is set in [Outfit](https://github.com/Outfitio/Outfit-Fonts) (SIL Open Font License 1.1, see `fonts/OFL.txt`) and converted to outlines.

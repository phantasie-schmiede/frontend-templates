# PSBits Frontend Templates

Basic templates for TYPO3 providing page layouts, content elements, Fluid ViewHelpers, and TypoScript setup — built on [Bootstrap](https://getbootstrap.com/) with [Content Blocks](https://github.com/FriendsOfTYPO3/content-blocks).

## Requirements

| Dependency                                                                        | Version     |
|-----------------------------------------------------------------------------------|-------------|
| TYPO3 CMS                                                                         | 13.4 / 14.3 |
| PHP                                                                               | 8.3 – 8.5   |
| [psbits/foundation](https://github.com/phantasie-schmiede/foundation)             | 4.2.2       |
| [psbits/view-helpers](https://github.com/phantasie-schmiede/view-helpers)         | 4.0         |
| [friendsoftypo3/content-blocks](https://github.com/FriendsOfTYPO3/content-blocks) | 1.5 / 2.4   |
| [wapplersystems/ws-scss](https://github.com/wapplersystems/ws-scss)               | 13 / 14     |

## Installation

```bash
composer require psbits/frontend-templates
```

Activate the site set in your site configuration, or add it as a dependency of your own site set:

```yaml
# config/sites/your-site/config.yaml
dependencies:
  - psbits/frontend-templates
```

## Content Elements

Eleven content elements are provided via Content Blocks:

| Element          | Description                                                                                                                                                         |
|------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| **Hero**         | Full-width hero section with background image, text overlay, optional CTA link, and configurable text alignment.                                                    |
| **Slider**       | Image carousel (Swiper) with configurable pagination, navigation arrows, loop, and eager loading.                                                                   |
| **Logo Slider**  | Auto-playing logo carousel with grayscale option; ideal for partner/client showcases.                                                                               |
| **CTA**          | Call-to-action button with selectable Bootstrap color type (primary/secondary/etc.), size, and full-width option.                                                   |
| **Contact Lead** | Introductory section above a contact form with configurable success/error messages and emphasis style.                                                              |
| **FAQ**          | Collapsible FAQ section with an optional intro text and a collection of question/answer pairs.                                                                      |
| **Feature**      | Content section with image and bodytext; layout variants (image left/right/stacked) and background variants (default/light/dark). Optionally links to CTA elements. |
| **Teaser Grid**  | Grid of teaser cards with optional category-based filtering, rendered from child content elements.                                                                  |
| **Accordion**    | Expandable sections in flush or card style, built from child content elements.                                                                                      |
| **Info box**     | Key facts as label/value pairs, optional introduction and link; information or important-notice appearance. |
| **Quotation**    | Highlighted plain-text quotation with optional author and role/source attribution. |

All content elements include German and English labels (`language/de.labels.xlf`, `language/labels.xlf`).

### Editorial news articles

Enable `contentElementRelation` in the News extension settings to compose articles from ordered content elements.
The detail template renders the teaser first, then the content elements, then the optional News bodytext. For an
article with images, quotations and info boxes between paragraphs, put the entire article body in the ordered
content elements and leave the News bodytext empty. Existing bodytext-only articles remain supported.

The News renderer wraps each element in `.news-detail-element` for consistent spacing and compact Feature layouts
within the readable text column. Responsive images display the file reference's description as a caption, with
file metadata as fallback; alternative text and copyright remain separate.

Info boxes accept up to twelve sortable facts and an optional link with a separate link label. They do not copy
dates or locations from Calendarize: when using them for announcements, keep event details in the calendar and
link there, or check manually entered facts before publication. Quotations are plain text; identify the author
and source, and never attribute editorial sample statements to real people.

After installing new blocks, update the TYPO3 database schema to add their generated fields and the facts table.

## Link Wizard

All wizard tabs use a fixed CSS class selector: **Default** (no class), **Button (primary)**
(`btn btn-primary`) and **Button (secondary)** (`btn btn-secondary`). Unsupported classes on existing links
are reset to Default in the wizard and replaced when saving; arbitrary classes cannot be entered.

The link wizard provides two additional types for link fields and rich text:

- **SEPA payment** collects a recipient name and IBAN, with optional BIC, EUR amount and payment reference.
  Clicking always opens a Bootstrap dialog with an EPC/SEPA QR code and individually copyable payment details,
  on desktop and mobile alike. QR codes are generated locally using TYPO3's bundled QR library; no payment
  data is sent to an external service. The wizard checks the IBAN checksum, field formats and EPC size limits.
- **Copy to clipboard** stores plain text independently of the visible link label. Clicking copies the exact
  text, including whitespace and line breaks, without navigating.

Both types show a localized “Copied” confirmation beside the clicked control for two seconds. If clipboard
access fails, they show a persistent error and selectable text for manual copying. Clipboard access requires
HTTPS (or localhost) and browser permission. Payment dialogs require the Bootstrap JavaScript supplied by
the template set. Sites with a restrictive Content Security Policy must allow `data:` images for the QR code.

The types are enabled by Page TSconfig. If a field-specific RTE configuration overrides `allowedTypes`, include
`psbitsClipboard` and `psbitsPayment` there as well. Link fields with a restricted `allowedTypes` list also need
these identifiers. After updating, flush the TYPO3 caches and publish extension assets as usual.

## Page Templates (Backend Layouts)

Sixteen backend layouts are registered in `Configuration/TSconfig/Page/Includes/BackendLayouts/`, each mapping to a Fluid template in `Resources/Private/Templates/Page/` and a layout in `Resources/Private/Layouts/Page/`:

| Layout                                 | Description                                                    |
|----------------------------------------|----------------------------------------------------------------|
| Blank                                  | Minimal page without header/footer — useful for landing pages. |
| OneColumn                              | Single full-width column.                                      |
| TwoColumns-1-1 / 1-2 / 2-1 / 1-3 / 3-1 | Two-column layouts with various width ratios.                  |
| OneColumnTwoColumns-1-1 / 1-2 / 2-1    | Full-width top row followed by two columns.                    |
| ThreeColumns-1-1-1 / 1-2-1             | Three equal or varied-width columns.                           |
| OneColumnThreeColumns-1-1-1 / 1-1-1    | Full-width top row followed by three columns.                  |
| OneColumnThreeColumns-1-2-1            | Full-width top row, centered middle column, two side columns.  |
| Grid-2x2                               | Four equal cells in a 2x2 grid.                                |

Content is delivered via `colPos` positions: `0` (content1), `1` (content2), and `100` (stage content, used by hero/slider).

## TypoScript Settings

Settings are configured in the TypoScript constants module under `plugin.tx_frontendtemplates.settings`:

| Setting                          | Type   | Description                                    |
|----------------------------------|--------|------------------------------------------------|
| `alternativeWebsiteTitle`        | string | Alternate website title used in Fluid layouts. |
| `logos.default.file`             | string | Default logo image reference.                  |
| `logos.default.height`           | int    | Default logo height.                           |
| `logos.default.width`            | int    | Default logo width.                            |
| `logos.default.showWebsiteTitle` | bool   | Show the website title alongside the logo.     |
| `logos.favicon`                  | string | Favicon image reference.                       |
| `navigation.footer`              | int    | Page ID for the footer navigation.             |
| `socialMedia.*`                  | string | Social media profile URLs or IDs displayed in the footer when set. |

Supported social media keys: `bluesky`, `discord`, `facebook`, `github`, `instagram`,
`linkedin`, `mastodon`, `pinterest`, `reddit`, `signal`, `snapchat`, `telegram`,
`threads`, `tiktok`, `twitch`, `whatsapp`, `x`, and `youtube`.
For sites using the `psbits/frontend-templates` site set (directly or as a dependency),
configure the profiles under **Site Management → Settings → Social media**.
The fields accept complete HTTP(S) URLs or profile IDs. If the new fields are not
visible after updating the extension, flush the TYPO3 caches and reload the module.

For sites using classic TypoScript templates instead of site sets, use the **Social media**
category of the TypoScript constants module, for example:

```typoscript
plugin.tx_frontendtemplates.settings.socialMedia {
  facebook = https://www.facebook.com/example
  instagram = @example
}
```

Complete URLs are preserved. Profile IDs are expanded to the platform's profile URL;
an optional leading `@` is accepted for usernames.

| Platform | Profile ID format / destination |
|----------|---------------------------------|
| Bluesky | Full handle, e.g. `example.bsky.social` → `https://bsky.app/profile/example.bsky.social` |
| Discord | Invitation code → `https://discord.gg/code`; use a complete URL for user profiles. |
| Facebook, GitHub, Instagram, Pinterest, Twitch, X | Username → profile on the respective platform. |
| LinkedIn | Personal profile ID → `https://www.linkedin.com/in/id`; use a complete URL for company pages. |
| Mastodon | `@user@instance.example` → `https://instance.example/@user`; the instance is required. |
| Reddit | Username → `https://www.reddit.com/user/name` |
| Signal | Complete sharing URL required; a username alone cannot be expanded reliably. |
| Snapchat | Username → `https://www.snapchat.com/add/name` |
| Telegram | Username → `https://t.me/name` |
| Threads, TikTok | Username → the platform's `/@name` profile URL. |
| WhatsApp | International phone number with country code, e.g. `+49 123 456789` → `https://wa.me/49123456789`; use complete URLs for channels. |
| YouTube | Handle (with or without `@`) → `https://www.youtube.com/@name`; channel IDs starting with `UC` → `https://www.youtube.com/channel/UC…`. |

Incomplete Mastodon addresses and Signal usernames are not rendered. Use complete URLs
for alternative link types such as groups, company pages, or channels.

Only configured profiles are rendered, with platform names and available icons.
If no profiles are configured, no social media list is rendered. These are plain links;
no third-party widgets or tracking scripts are loaded.

The site set also provides crop variant configuration for `desktop`, `tablet`, and `mobile` (via `Configuration/Sets/Template/page.tsconfig`).

### SCSS Color Variables

Eight Bootstrap color variables are configurable via [ws-scss](https://github.com/wapplersystems/ws-scss) constants (`plugin.tx_wsscss.variables`): `primary`, `secondary`, `success`, `danger`, `warning`, `info`, `dark`, `light`.

## Configurable Footer

The Default page layout renders the footer; Blank and Grid layouts are footer-free.
Without additional configuration, the transparent footer shows a navigation,
social media links and copyright line.

Administrators configure **Site Management → Settings → Footer**:

| Setting | Default | Purpose |
|---------|---------|---------|
| `footer.contentPid` | `0` | Page containing additional footer blocks; `0` disables the additional content. |
| `footer.variant` | `transparent` | `transparent`, `primary` or `secondary`. |
| `footer.showCopyright` | `true` | Display the automatic current year and copyright name. |
| `footer.copyrightName` | Empty | Language-neutral rights holder; falls back to the website title. |
| `navigation.footer` | `0` | Parent page of the footer menu items. |

All keys are below `plugin.tx_frontendtemplates.settings`. Classic TypoScript installations
can configure the same footer options in the constants module.

To provide additional content:

1. Create a central, non-menu page **Footer content** within the site and select the
   **Footer content** backend layout. Keep the page accessible to frontend requests;
   hide it in navigation rather than disabling it.
2. Enter its page ID in `footer.contentPid`.
3. Editors add and sort **Footer block** elements in the dedicated column (`colPos = 200`).
   Each block has an optional heading, rich text with a minimal RTE preset that additionally
   supports links, and an optional link with a label. Combine related information such as
   contact details and opening hours.
4. Record visibility, scheduling and frontend language overlays
   follow TYPO3's regular content rendering and the site's language fallback configuration.

Only footer blocks in the dedicated column are rendered. Two to four blocks are recommended,
but there is no hard limit or truncation. Empty rendered blocks do not create grid cells.
On small screens all blocks stack in editorial order; from `md` there are up to two columns,
and from `xl` up to four (three when there are exactly three blocks). Additional blocks wrap
to new rows. One block has a limited reading width. No mobile-only hiding or accordions are used.

Primary and secondary variants cover the full footer width while keeping content in the
page layout's container. Their text color is calculated from the actual SCSS theme color
using Bootstrap's `color-contrast()`. Links, icons, copyright, borders and focus indicators
use the matching foreground color; donation buttons never rely on primary-on-primary.
Rebuild the ws-scss stylesheets after changing theme colors and verify text contrast
(at least 4.5:1), hover/focus states and long e-mail addresses or IBANs. Runtime CSS-variable
color overrides do not recalculate the compiled contrast color.

After updating the extension, update the TYPO3 database schema if requested, flush TYPO3
caches and regenerate the ws-scss assets. Grant editors access to the footer content page;
site settings remain administrator-managed.

## Global Template Variables

Global variables are available in Fluid via the `templates` namespace:

- `templates:globalVariables.currentPage()` — the full current page record.
- `templates:globalVariables.settings()` — extension settings, including `headerButtons` (a collection of header button records resolved from the page rootline).

## ViewHelpers

### `templates:svgIcon`

Renders inline SVG from the TYPO3 icon registry, with optional custom dimensions and additional CSS classes.

```html
<templates:svgIcon identifier="content-info" width="24" height="24" />
```

### `templates:component.button`

Renders a `<button>` or `<a>` element with optional icon (via `svgIcon`), spinner text, and external-link handling. Supports Bootstrap button styling via CSS classes.

```html
<templates:component.button
    href="/contact"
    iconIdentifier="content-contact"
    label="Get in touch" />
```

### `templates:component.progressBar`

Renders a Bootstrap progress bar with automatic color coding (green/yellow/red) based on percentage. Accepts `minValue`, `maxValue`, and `value`.

### `templates:format.reduceWhitespace`

Trims and collapses whitespace in its child content — useful for minifying inline header HTML.

### `templates:data.countryNames`

Returns a country name by ISO 3166-1 alpha-2 code, or all country names when called without arguments.

### `templates:event.additionalContent`

Dispatches a PSR-14 event implementing `AdditionalContentEventInterface` and returns the resulting content string. Used to inject dynamic content into templates.

### `templates:page.header`

Adds arbitrary HTML to the TYPO3 page header, deduplicated by `identifier`. Supports inline content (`html` attribute) or child content.

### `templates:page.rowHighlightClass`

Returns a CSS class name based on the row highlight setting of the current page (for use in backend layout row styling).

### `templates:image.aiStatus`

Returns the `AiStatus` enum value (Created, Modified, or None) from a file reference's `tx_frontendtemplates_ai_status` property.

### `templates:image.aspectRatio`

Computes and returns the aspect ratio (width / height) of a file reference, respecting crop variant settings.

## Extensibility

The extension provides a PSR-14 event system for additional content. Create a class implementing
`PSBits\FrontendTemplates\Event\AdditionalContentEventInterface` (extend `AbstractAdditionalContentEvent` for convenience), register it in `Configuration/Services.yaml`, and dispatch it via the `templates:event.additionalContent` ViewHelper.

## Third-Party Extension Overrides

Fluid templates and partials for **News** (`georgringer/news`) and **Calendarize** (`lochmueller/calendarize`) are overridden in `Resources/Private/Extensions/` to apply consistent styling. Layout and partial paths are configured in `Configuration/TypoScript/Includes/Setup/extensions.typoscript`.

## Upgrade to 0.2.0

The extension field prefix changes from `tx_templates_` to `tx_frontendtemplates_`.
Back up the database, then add the new fields using the database analyzer without
removing the old fields. Run the **PSBits Frontend Templates: migrate extension field
prefixes** upgrade wizard in the Install Tool, or use:

```bash
vendor/bin/typo3 upgrade:run frontendTemplatesExtensionFieldPrefix
```

The wizard migrates values in `pages`, `sys_file_metadata` and `tt_content`, including
Content Block collection counters and the Feature link relation's `fieldname`.
All collections continue to use `tt_content`; no collection tables are renamed.
Standard fields such as `header`, `bodytext` and `image`, and the `CType` values stay unchanged.
The wizard preserves old columns and refuses to overwrite conflicting non-default
destination values. Resolve reported conflicts and run it again. Remove obsolete
columns only after verifying the migrated contents. Update custom templates and
integrations that reference the old prefix, clear caches and rebuild the reference index.

## Quality

All quality checks are defined in `composer.json` and run in the shared `CI` GitHub Actions
workflow (`.github/workflows/ci.yml`), which calls the shared extension CI of psbits/qa and runs
the test matrix on the supported core and PHP versions in addition to the checks below.
Configuration is centralized in `Build/Quality/`.

```bash
# Read-only verification (all linters)
composer lint:all

# Auto-fix formatting issues
composer fix:all

# Individual checks
composer analyze:php
composer audit:composer
composer lint:classes
composer lint:htmlxml
composer lint:js
composer lint:php
composer lint:scss
composer lint:typoscript
composer lint:yaml
composer validate:composer
```

A pre-commit hook (from the psbits/qa package) is installed automatically via `.Build/bin/qa sync` in
`composer post-install-cmd` and runs `composer lint:all`.

The workflow publishes the extension to TER when a release tag is pushed. Publishing requires the
`TYPO3_API_TOKEN` repository secret.

## License

GPL-3.0-or-later. See [LICENSE.txt](LICENSE.txt).

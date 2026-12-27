# Universal CMS design system

Status: **v1 working system**, captured 2026-12-26. This system describes the neutral CMS product. Theme/demo configuration may provide brand values and content, but generic screens must not depend on an industry demo.

## Product direction

Universal CMS supports two related but separate experiences:

- **Storefront — persuade and read.** Make the site identity, public content, catalog, and next useful action clear. Content and site settings provide the words and media. Empty states explain the current result and offer a real next step.
- **Admin — operate.** Help editors and operators complete common work without learning the internal module map. Show actions only when server-side permissions allow them. Use Filament 4 components and established table, form, confirmation, notification, and responsive navigation patterns.

Visual identity stays with the existing deep teal, forest, and warm neutral palette. Use a calm editorial storefront and a precise, task-oriented admin. Avoid glass effects, decorative dashboard charts, emoji icons, and repeated identical feature-card grids. Keep the native Filament light/dark mode behavior.

## Shared tokens

The storefront values are implemented as `--cms-*` custom properties in `resources/css/tokens.css`, imported by both `resources/css/app.css` and the Filament theme. The Filament primary color is configured with `Color::Teal` in `AdminPanelProvider`.

| Token | Value | Use |
|---|---|---|
| `--cms-ink` | `#10231c` | Body copy and primary text |
| `--cms-ink-strong` | `#102a22` | Page and section headings |
| `--cms-muted` | `#586c64` | Secondary copy, metadata |
| `--cms-primary` | `#0f766e` | Primary links and actions |
| `--cms-primary-hover` | `#115e59` | Hover state |
| `--cms-primary-soft` | `#e6f5f1` | Low emphasis selection |
| `--cms-accent` | `#b45309` | Warning and attention only |
| `--cms-accent-soft` | `#fffbeb` | Warning surface |
| `--cms-canvas` | `#f7faf8` | Storefront background |
| `--cms-surface` | `#ffffff` | Content surfaces |
| `--cms-surface-subtle` | `#f1f7f4` | Quiet grouped areas |
| `--cms-border` | `#dbe7e1` | Default separation |
| `--cms-border-strong` | `#bfd0c8` | Focused or emphasized separation |
| `--cms-danger` | `#b42318` | Error text and invalid controls |
| `--cms-success` | `#067647` | Success text and state |

Typography uses self-hosted Source Sans 3 for headings and body text, with system fallbacks. Latin and Latin-ext WOFF2 subsets are stored in `public/fonts`; the app makes no Google Fonts runtime request. Body text is 16px or larger on mobile with a 1.5–1.6 line height. Use a compact scale around 12 / 14 / 16 / 18 / 24 / 32 / 48px. Keep long-form text near 65–75 characters per line and use tabular numerals for prices and measurements.

Spacing follows a 4px base and an 8px working rhythm: 4, 8, 12, 16, 24, 32, 48, 64px. Component radii use 8, 12, 16, and 24px. Storefront content is capped at 1240px. Use one border or one shadow to define elevation, not both heavily.

## Storefront guidelines

### Hierarchy and layout

1. Sticky header: site name, primary navigation, then search. On small screens the menu button stays at least 44×44px and the search field spans the available width.
2. Page lead: one H1, one short explanation when supplied, and one primary action. Avoid a demo eyebrow or other filler when no site setting supplies it.
3. Main content: clear section headings, responsive grids, readable metadata, and stable image aspect ratios.
4. Footer: site identity and assigned footer navigation, with optional configured contact or CTA information.

Use the existing 980px and 760px breakpoints. At phone widths use one card column, stack sidebars, wrap section headings, avoid horizontal page scroll, and keep forms at a 16px input font size. Tablet uses two-column card grids where space allows. Desktop uses up to four cards per row with the shared max width.

### Components and behavior

- **Navigation:** real links only. Mobile opens with a button exposing `aria-expanded` and `aria-controls`; Escape closes the menu. Invalid-link diagnostics are admin-only and grouped in a disclosure so they do not displace public navigation.
- **Buttons and links:** one primary action per view. Use filled teal for the primary action, text links for secondary navigation, and a visible focus ring. Label actions with the result, such as “Gửi thông tin” or “Xem sản phẩm”.
- **Cards:** image, content type, title, short excerpt, and the shared product price presenter. Sale prices retain the original amount as secondary information. Quote-only products say “Liên hệ báo giá”.
- **Forms:** visible labels, correct input types and autocomplete, required state, inline field error linked by `aria-describedby`, retained non-sensitive values after validation, and a polite submit status. Do not expose sensitive form values in logs or diagnostics.
- **Empty states:** say what is empty and include an actual recovery link or control. Do not insert sample content to make a page look populated.
- **Warnings and success:** pair state color with text and semantics. Keep messages near the affected control or in a compact, named disclosure.

### Accessibility

Target WCAG 2.2 AA. Body text contrast is at least 4.5:1; large text and essential non-text controls meet 3:1. Preserve browser zoom, skip links, sequential headings, keyboard operation, visible focus, meaningful image alternatives, reduced motion, and 44px touch targets where practical. Never use color alone to communicate status.

## Admin guidelines

### Navigation and task flow

Keep Filament's five current groups: **Nội dung**, **Thư viện**, **Giao diện**, **Marketing**, and **Hệ thống**. Keep groups ordered by common editorial tasks. Use resource icons from the Filament Heroicons set, with visible Vietnamese names. Do not expose navigation or quick actions without the same server-side capability required by their destination.

The dashboard begins with task shortcuts grouped into four work areas: **Biên tập**, **Thư viện**, **Khách hàng**, and **Cấu hình**. System health and security indicators remain secondary information. The links point to existing Filament resource routes; they do not create content or demo records.

### Editor and resource screens

- Keep list, create, edit, and destructive confirmation behavior in native Filament components.
- Content editor tabs are: **Thông tin**, **Nội dung**, **Trường tùy chỉnh**, **Trình dựng trang**, **Thư viện**, **Bố cục**, and **SEO & URL**. Tabs remain horizontally scrollable on narrow screens with a visible scrollbar and 44px minimum target height.
- Product fields stay grouped with title, taxonomy, SKU, price, sale price, and currency. Validation remains next to its field.
- Media library uses the existing thumbnail column, search, folder filters, and popup picker. Reserve image dimensions and preserve privacy scopes. Desktop table density and horizontal reach are recorded as UX-08.
- Form builder and lead management use explicit status, validation, and permission feedback. Lead data stays behind current authorization and must not appear on the dashboard.
- SEO and canonical URL editing stays in the content editor's SEO & URL section; do not create a duplicate SEO engine or independent URL field workflow.
- Settings remain grouped by their existing resources and typed controls. Secret values remain write-only.

Use Filament's native light/dark themes. Teal is the primary action color; status colors retain their meaning in both modes. Preserve framework focus states and do not globally hide focus outlines. On mobile, use native panels, stacks, and horizontally scrollable tables/tabs instead of forcing desktop-width columns.

### State checklist

Every interactive screen must cover loading, empty, validation error, permission denied, success, disabled, and destructive confirmation where applicable. Loading text uses an ellipsis and announces only meaningful async changes. Errors state the problem and the next step. Long labels wrap instead of being silently truncated.

## Current UX issue register

Severity reflects user impact, not visual preference. Items marked **fixed, pending verification** have code/test evidence but still need the browser checklist below.

| ID | Severity | Surface | Finding | Status |
|---|---|---|---|---|
| UX-01 | P1 | Storefront navigation | Invalid menu targets expanded into separate warning blocks in the admin header and pushed navigation out of its normal layout. | Diagnostics use a wrapped, viewport-bounded disclosure and remain permission-gated. Regression test covers guest/admin output. Admin menu was safely updated; public primary/footer links now resolve to active routes. |
| UX-02 | P1 | Admin dashboard | Dashboard showed health/security counts but no direct task links for content, media, forms, leads, SEO, and settings. | Permission-filtered task groups remain; descriptions are shorter and grouped settings opens directly. In-app dashboard review confirmed the updated links. |
| UX-03 | P1 | Public forms | Validation was summarized above the form without a field association; submit had no announced pending state. | Fixed in markup/JS and feature test; live browser submission not performed |
| UX-04 | P2 | Content editor on mobile | Seven tabs compete for a narrow strip; language included English labels and users had to discover horizontal scrolling. | Product identity/pricing fields are grouped; SEO tab now renders a live, escaped search preview. In-app narrow viewport confirmed preview; full tab-keyboard pass remains open. |
| UX-05 | P2 | Public catalog | The empty state explains the absence but does not expose a direct reset or home action. | Fixed: type-specific sorting, compact responsive filter layout, reset action and real home link in empty state; regression tests pass. |
| UX-06 | P2 | Create-page selects | Initial browser snapshot showed several select fields in “Đang tải…” state; duration and recovery were not measured. | Still open; later editor snapshot showed loaded values but error/recovery states were not tested |
| UX-07 | P2 | Admin resources | Several storage/thumbnail labels used English terms despite Vietnamese admin defaults. | Selected content, media, form, lead, settings, storage and thumbnail labels localized; full resource copy review remains |
| UX-08 | P2 | Media library | At desktop width the media table exposes many columns and the final columns extend beyond the visible region; row thumbnails are present but the current presentation is a dense table. | Fixed with Filament's native responsive card grid, large square thumbnails, concise file/title/folder/status data, and preserved actions/filters. In-app thumbnail grid reviewed. |
| UX-09 | P2 | Admin list loading | Accessibility snapshots briefly reported “Loading…” while visible rows were already rendered on media, leads and settings lists. | Still open. The media grid shows loaded cards; transient loading announcements on other lists were not measured in a settled/repeated browser session. |

## Verification plan

Use the browser checklist at [SOLAR_RELEASE_BROWSER_CHECKLIST.md](SOLAR_RELEASE_BROWSER_CHECKLIST.md) as a starting point and keep all example content neutral. Inspect desktop, tablet, and 390×844 mobile; keyboard-only navigation; contrast in both Filament modes; field validation; loading/error/empty states; and the isolated publication workflow. Record screenshots and commands in `docs/PROGRESS.md`. No screenshot is evidence of a submitted lead unless the workflow actually submits one with isolated fixture data.

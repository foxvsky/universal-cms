# Master checklist

Unchecked = NOT_STARTED, partial, or not yet verified. Ticked items have dated evidence in PROGRESS.md. Feature IDs refer to design scope; acceptance IDs refer to testable outcomes in module files. P2/optional features may be deferred, never silently considered passed.

## CORE — CMS Kernel, Registry, Hooks, Installer, SDK (V0.1, P0)

- [x] CORE-F01 Module manifest
- [x] CORE-F02 version/dependency
- [x] CORE-F03 feature flags
- [x] CORE-F04 registry
- [x] CORE-F05 events/outbox
- [x] CORE-F06 install wizard CLI-first
- [x] CORE-F07 developer CLI
- [x] CORE-F08 plugin SDK contracts
- [ ] CORE-F09 release compatibility (PARTIAL: version/config + doctor evidence; full release matrix still open)

Acceptance: [module spec](modules/CORE.md)

## ADMIN — Administration, RBAC, audit (V0.1, P0)

- [x] ADMIN-F01 Users
- [x] ADMIN-F02 roles (basic custom role CRUD/access evidenced)
- [x] ADMIN-F03 permissions
- [x] ADMIN-F04 dashboard/admin widgets (basic widgets + permission gating evidenced)
- [x] ADMIN-F05 email reset
- [ ] ADMIN-F06 2FA
- [ ] ADMIN-F07 sessions
- [x] ADMIN-F08 lock/unlock
- [x] ADMIN-F09 login history
- [x] ADMIN-F10 activity logs (read-only list/access evidenced)
- [ ] ADMIN-F11 notification center
- [ ] ADMIN-F12 approval permissions

Acceptance: [module spec](modules/ADMIN.md)

## SET — Typed System Settings (V0.1, P0)

- [ ] SET-F01 General site name/logo/favicon/domain/timezone/currency/language/contact/social
- [ ] SET-F02 content/list defaults
- [ ] SET-F03 SEO
- [ ] SET-F04 media
- [ ] SET-F05 mail/notification
- [ ] SET-F06 security
- [ ] SET-F07 cache/queue
- [ ] SET-F08 integrations
- [ ] SET-F09 modules
- [x] SET-F10 safe import/export
- [ ] SET-F11 revisions

Acceptance: [module spec](modules/SET.md)

## MEDIA — Media Library, Upload, Picker (V0.2, P0)

- [x] MEDIA-F01 Folders
- [x] MEDIA-F02 multi upload
- [x] MEDIA-F03 search/filter
- [x] MEDIA-F04 media picker single/multiple
- [x] MEDIA-F05 clipboard/drop
- [x] MEDIA-F06 metadata alt/caption/title
- [x] MEDIA-F07 checksum duplicate detection
- [x] MEDIA-F08 crop/rotate/flip/focal point
- [x] MEDIA-F09 replace
- [x] MEDIA-F10 trash/restore
- [x] MEDIA-F11 usage
- [x] MEDIA-F12 private download
- [x] MEDIA-F13 quota
- [x] MEDIA-F14 video poster/PDF preview optional
- [x] MEDIA-F15 visual thumbnail grid/list and folder navigation
- [x] MEDIA-F16 upload multiple files without requiring a chosen filename
- [x] MEDIA-F17 guarded URL import (SSRF-safe, runtime verified)
- [x] MEDIA-F18 editor-integrated single/multiple media picker
- [x] MEDIA-F19 popup media picker with thumbnail grid, folder navigation, search, and confirm/cancel

Acceptance: [module spec](modules/MEDIA.md)

## STORAGE — Storage & CDN Profiles (V0.2, P0)

- [x] STORAGE-F01 Local
- [ ] STORAGE-F02 AWS S3
- [ ] STORAGE-F03 CloudFront
- [ ] STORAGE-F04 R2
- [ ] STORAGE-F05 DigitalOcean Spaces
- [ ] STORAGE-F06 MinIO/S3 compatible
- [ ] STORAGE-F07 Bunny storage/CDN optional
- [x] STORAGE-F08 custom CDN
- [x] STORAGE-F09 multiple profiles
- [x] STORAGE-F10 module assignment
- [x] STORAGE-F11 connection test
- [x] STORAGE-F12 migration
- [x] STORAGE-F13 signed URLs
- [ ] STORAGE-F14 presigned upload
- [x] STORAGE-F15 invalidation
- [x] STORAGE-F16 cache busting

Acceptance: [module spec](modules/STORAGE.md)

## THUMB — Thumbnail and Image Processing (V0.2, P0)

- [x] THUMB-F01 Preset CRUD and assignments
- [x] THUMB-F02 width/height
- [x] THUMB-F03 fit/contain/cover/stretch
- [x] THUMB-F04 no upscale default
- [x] THUMB-F05 focal point
- [x] THUMB-F06 WebP/AVIF/JPEG/PNG
- [x] THUMB-F07 quality
- [x] THUMB-F08 watermark
- [x] THUMB-F09 generation queue
- [x] THUMB-F10 on-demand allowed preset
- [x] THUMB-F11 bulk regeneration
- [x] THUMB-F12 srcset
- [x] THUMB-F13 lazy loading
- [x] THUMB-F14 video/PDF optional

Acceptance: [module spec](modules/THUMB.md)

## CONTENT — Content Identity, Workflow and Revisions (V0.3, P0)

- [x] CONTENT-F01 Common content
- [x] CONTENT-F02 draft/review/approved/scheduled/published/archived/private/trash
- [x] CONTENT-F03 revision compare
- [x] CONTENT-F04 autosave
- [x] CONTENT-F05 optimistic lock
- [x] CONTENT-F06 preview grants
- [x] CONTENT-F07 scheduled unpublish
- [x] CONTENT-F08 restore

Acceptance: [module spec](modules/CONTENT.md)

## FIELDS — Custom Fields and Field Groups (V0.3, P0)

- [ ] FIELDS-F01 Text
- [ ] FIELDS-F02 textarea
- [ ] FIELDS-F03 numeric
- [ ] FIELDS-F04 select
- [ ] FIELDS-F05 multiselect
- [ ] FIELDS-F06 checkbox
- [ ] FIELDS-F07 radio
- [ ] FIELDS-F08 date
- [ ] FIELDS-F09 color
- [ ] FIELDS-F10 image/gallery/file
- [ ] FIELDS-F11 richtext
- [ ] FIELDS-F12 relationship
- [ ] FIELDS-F13 repeater/group
- [ ] FIELDS-F14 location
- [ ] FIELDS-F15 URL/email
- [ ] FIELDS-F16 validation
- [ ] FIELDS-F17 grouping
- [ ] FIELDS-F18 conditional visibility
- [x] FIELDS-F19 defaults
- [ ] FIELDS-F20 locale
- [ ] FIELDS-F21 filter/search/display flags

Acceptance: [module spec](modules/FIELDS.md)

## TAX — Taxonomy and Relationships (V0.3, P0)

- [ ] TAX-F01 Category
- [ ] TAX-F02 tags
- [ ] TAX-F03 brands
- [ ] TAX-F04 arbitrary taxonomy hierarchical/flat
- [ ] TAX-F05 term SEO/media/layout/slug
- [ ] TAX-F06 related products/posts/pages/docs/upsell
- [ ] TAX-F07 manual/auto
- [ ] TAX-F08 two-way
- [ ] TAX-F09 order

Acceptance: [module spec](modules/TAX.md)

## PRODUCT — Product Catalog (V0.3, P0)

- [ ] PRODUCT-F01 CRUD/duplicate product
- [ ] PRODUCT-F02 categories/brand/tags
- [ ] PRODUCT-F03 SKU
- [ ] PRODUCT-F04 decimal prices/promo/currency
- [ ] PRODUCT-F05 variants/attributes/stock display
- [ ] PRODUCT-F06 gallery/video/specs
- [ ] PRODUCT-F07 featured flag
- [ ] PRODUCT-F08 publish schedule
- [ ] PRODUCT-F09 related
- [ ] PRODUCT-F10 import/export phase 0.8
- [ ] PRODUCT-F11 CTA quote

Acceptance: [module spec](modules/PRODUCT.md)

## BLOG — Blog and Posts (V0.3, P0)

- [ ] BLOG-F01 CRUD/duplicate
- [ ] BLOG-F02 author
- [ ] BLOG-F03 excerpt/body
- [ ] BLOG-F04 featured image
- [ ] BLOG-F05 tags/categories
- [ ] BLOG-F06 TOC
- [ ] BLOG-F07 related posts/products
- [ ] BLOG-F08 schedule/revision
- [ ] BLOG-F09 RSS later

Acceptance: [module spec](modules/BLOG.md)

## PAGE — Pages and Landing Pages (V0.3, P0)

- [ ] PAGE-F01 Page hierarchy
- [ ] PAGE-F02 title/slug/description
- [ ] PAGE-F03 content mode editor or builder
- [ ] PAGE-F04 hero desktop/tablet/mobile
- [ ] PAGE-F05 featured/background/gallery/OG image
- [ ] PAGE-F06 homepage selection
- [ ] PAGE-F07 layout/header/footer/sidebar
- [ ] PAGE-F08 SEO/publishing/revisions

Acceptance: [module spec](modules/PAGE.md)

## ROUTE — URL Registry, Redirects, 404 (V0.4, P0)

- [ ] ROUTE-F01 Config patterns per type/term/locale with slug/category/id/year/month/locale
- [ ] ROUTE-F02 root/no prefix
- [ ] ROUTE-F03 nested paths
- [ ] ROUTE-F04 custom override
- [ ] ROUTE-F05 reserved routes
- [ ] ROUTE-F06 aliases/history
- [ ] ROUTE-F07 automatic 301/302
- [ ] ROUTE-F08 wildcard redirect
- [ ] ROUTE-F09 canonical host
- [ ] ROUTE-F10 trailing slash/query policy
- [ ] ROUTE-F11 404 stats

Acceptance: [module spec](modules/ROUTE.md)

## SEO — SEO Engine and Discovery (V0.4, P0)

- [ ] SEO-F01 Meta title/description/template/default
- [ ] SEO-F02 canonical
- [ ] SEO-F03 robots index/noindex
- [ ] SEO-F04 OG/Twitter
- [ ] SEO-F05 JSON-LD
- [ ] SEO-F06 hreflang
- [ ] SEO-F07 sitemap XML/HTML/image/video
- [ ] SEO-F08 robots.txt
- [ ] SEO-F09 breadcrumb
- [ ] SEO-F10 internal links
- [ ] SEO-F11 SEO score/audit
- [ ] SEO-F12 orphan/duplicate/broken link
- [ ] SEO-F13 Search Console/analytics config
- [ ] SEO-F14 IndexNow optional
- [ ] SEO-F15 landing pages

Acceptance: [module spec](modules/SEO.md)

## THEME — Theme Manager, SDK and Design Tokens (V0.5, P0)

- [ ] THEME-F01 Manifest
- [ ] THEME-F02 active theme
- [ ] THEME-F03 theme preview
- [ ] THEME-F04 child theme/override resolution
- [ ] THEME-F05 demo import/export
- [ ] THEME-F06 ZIP data-only installation
- [ ] THEME-F07 theme SDK
- [ ] THEME-F08 global colors/fonts/spacing/breakpoints/container/border/shadow/button/forms/cards/dark mode

Acceptance: [module spec](modules/THEME.md)

## LAYOUT — Layout and Template Assignment (V0.5, P0)

- [ ] LAYOUT-F01 Full Width
- [ ] LAYOUT-F02 boxed
- [ ] LAYOUT-F03 left/right/both sidebar
- [ ] LAYOUT-F04 blank landing
- [ ] LAYOUT-F05 inheritance
- [ ] LAYOUT-F06 header/footer
- [ ] LAYOUT-F07 title/breadcrumb
- [ ] LAYOUT-F08 container width
- [ ] LAYOUT-F09 responsive sidebar
- [ ] LAYOUT-F10 templates single/archive/category/search/error/maintenance
- [ ] LAYOUT-F11 template builder advanced 0.8

Acceptance: [module spec](modules/LAYOUT.md)

## WIDGET — Widgets, Sidebar, Display Conditions (V0.5, P0)

- [ ] WIDGET-F01 Reusable widget instances
- [ ] WIDGET-F02 areas top/header/after-header/left/right/before/after-content/footer1-4/bottom
- [ ] WIDGET-F03 unlimited sidebars
- [ ] WIDGET-F04 reorder
- [ ] WIDGET-F05 scheduling
- [ ] WIDGET-F06 include/exclude type/category/page/path/device/role/locale/time
- [ ] WIDGET-F07 nav/search/products/posts/tags/contact/social/form/map/video/CTA/FAQ/testimonial/newsletter/embed

Acceptance: [module spec](modules/WIDGET.md)

## MENU — Menu, Mega Menu, Navigation (V0.5, P0)

- [ ] MENU-F01 Multiple menus/locations
- [ ] MENU-F02 hierarchy/reorder
- [ ] MENU-F03 product/blog/page/term/custom URL
- [ ] MENU-F04 icons/media/badge/target/nofollow
- [ ] MENU-F05 mobile menu
- [ ] MENU-F06 locale
- [ ] MENU-F07 schedule/conditions
- [ ] MENU-F08 mega menu with banner/widget
- [ ] MENU-F09 breadcrumbs/TOC/previous-next/back-to-top/sticky/mobile bottom nav
- [x] MENU-F10 Filament admin sidebar navigation grouped and ordered by domain
- [x] MENU-F11 registered icons for admin sidebar groups and navigation items

Acceptance: [module spec](modules/MENU.md)

## QUERY — Content Listing and Query Engine (V0.6, P0)

- [ ] QUERY-F01 Registered sources
- [ ] QUERY-F02 grid/list/carousel/masonry/table
- [ ] QUERY-F03 selected IDs
- [ ] QUERY-F04 filters taxonomy/custom fields/price
- [ ] QUERY-F05 order latest/featured/name/price/manual
- [ ] QUERY-F06 pagination/facets
- [ ] QUERY-F07 bounded random optional

Acceptance: [module spec](modules/QUERY.md)

## RENDER — Editor, Shortcode, Reusable Blocks, Rendering (V0.6, P0)

- [ ] RENDER-F01 TipTap/Filament reusable rich editor
- [ ] RENDER-F02 formatted text/table/link
- [ ] RENDER-F03 source mode sanitized
- [ ] RENDER-F04 upload/paste/drop/picker
- [ ] RENDER-F05 video/gallery/file
- [ ] RENDER-F06 shortcode builder and preview
- [ ] RENDER-F07 nested bounded shortcode
- [ ] RENDER-F08 autosave/fullscreen/TOC
- [ ] RENDER-F09 reusable blocks
- [ ] RENDER-F10 component registry
- [ ] RENDER-F11 dependency tracking

Acceptance: [module spec](modules/RENDER.md)

## BUILDER — Page Builder, Template Builder and Dynamic Binding (V0.6, P0)

- [ ] BUILDER-F01 Block editor reorder
- [ ] BUILDER-F02 reusable blocks/templates
- [ ] BUILDER-F03 hero/grid/gallery/FAQ/CTA/contact/text
- [ ] BUILDER-F04 responsive style tokens
- [ ] BUILDER-F05 dynamic binding to public content/site fields
- [ ] BUILDER-F06 advanced reusable single/archive/error/header/footer templates phase 0.8

Acceptance: [module spec](modules/BUILDER.md)

## SLIDER — Slider and Banner Engine (V0.6, P0)

- [ ] SLIDER-F01 Hero/carousel/product/blog/logo/gallery/testimonial/video
- [ ] SLIDER-F02 manual or dynamic providers
- [ ] SLIDER-F03 separate desktop/tablet/mobile media
- [ ] SLIDER-F04 title/subtitle/description
- [ ] SLIDER-F05 overlay
- [ ] SLIDER-F06 text position/colors
- [ ] SLIDER-F07 buttons/link
- [ ] SLIDER-F08 order/schedule
- [ ] SLIDER-F09 Swiper effects
- [ ] SLIDER-F10 autoplay/delay/speed
- [ ] SLIDER-F11 loop/pause
- [ ] SLIDER-F12 arrows/dots/fraction/progress/thumb pagination
- [ ] SLIDER-F13 breakpoints
- [ ] SLIDER-F14 spacing
- [ ] SLIDER-F15 height/aspect/full/boxed
- [ ] SLIDER-F16 swipe/keyboard/RTL
- [ ] SLIDER-F17 lazy/preload
- [ ] SLIDER-F18 layer builder/presets/revision/analytics advanced P2

Acceptance: [module spec](modules/SLIDER.md)

## SEARCH — Search, Filters, Localization (V0.7, P1)

- [ ] SEARCH-F01 Site search product/blog/page/custom
- [ ] SEARCH-F02 SKU/fields
- [ ] SEARCH-F03 Vietnamese accent insensitive
- [ ] SEARCH-F04 autocomplete
- [ ] SEARCH-F05 facets
- [ ] SEARCH-F06 analytics
- [ ] SEARCH-F07 DB default/Scout external adapter optional
- [ ] SEARCH-F08 translation admin/public content/categories/SEO/menus/widgets/sliders/email/settings
- [ ] SEARCH-F09 locale paths
- [ ] SEARCH-F10 hreflang/fallback

Acceptance: [module spec](modules/SEARCH.md)

## FORMS — Forms, Leads, Notification, Webhooks/API (V0.7, P1)

- [ ] FORMS-F01 Form builder field types
- [ ] FORMS-F02 conditional logic
- [ ] FORMS-F03 multiple steps
- [ ] FORMS-F04 upload private
- [ ] FORMS-F05 validation/CAPTCHA adapter
- [ ] FORMS-F06 consent/UTM
- [ ] FORMS-F07 lead states
- [ ] FORMS-F08 export permissions
- [ ] FORMS-F09 email templates/queue/retry
- [ ] FORMS-F10 notification channels incl Zalo optional
- [ ] FORMS-F11 webhook signed delivery
- [ ] FORMS-F12 REST API/Sanctum scoped

Acceptance: [module spec](modules/FORMS.md)

## CUSTOM — Custom Content Types and Plugin SDK (V0.8, P1)

- [ ] CUSTOM-F01 Custom types project/service/portfolio/team/testimonial/partner/FAQ/event/property/job/document/store
- [ ] CUSTOM-F02 custom schema/URL/SEO/layout/taxonomy/permissions
- [ ] CUSTOM-F03 trusted plugin providers
- [ ] CUSTOM-F04 theme SDK examples
- [ ] CUSTOM-F05 template builder advanced

Acceptance: [module spec](modules/CUSTOM.md)

## IMPORT — Import, Export, Migration (V0.8, P1)

- [ ] IMPORT-F01 CSV/Excel/JSON product/blog/content
- [ ] IMPORT-F02 media ZIP/allowed URL
- [ ] IMPORT-F03 WordPress/Woo/Laravel mapping adapters optional
- [ ] IMPORT-F04 URL/SEO preservation
- [ ] IMPORT-F05 configuration export
- [ ] IMPORT-F06 dry-run
- [ ] IMPORT-F07 checkpoint
- [ ] IMPORT-F08 idempotent rollback

Acceptance: [module spec](modules/IMPORT.md)

## MKT — Marketing, Conversion and Navigation extras (V0.8, P1)

- [ ] MKT-F01 Floating Zalo/hotline/Messenger
- [ ] MKT-F02 popup
- [ ] MKT-F03 announcement bar
- [ ] MKT-F04 UTM attribution
- [ ] MKT-F05 QR
- [ ] MKT-F06 social sharing
- [ ] MKT-F07 product feed
- [ ] MKT-F08 conversion tracking
- [ ] MKT-F09 recently viewed
- [ ] MKT-F10 RSS/print
- [ ] MKT-F11 A/B advanced P2

Acceptance: [module spec](modules/MKT.md)

## PRIV — Privacy and Security hardening (V0.9, P0)

- [ ] PRIV-F01 Consent categories/version/logs
- [ ] PRIV-F02 policy page
- [ ] PRIV-F03 retention
- [ ] PRIV-F04 export/delete
- [ ] PRIV-F05 script gating
- [ ] PRIV-F06 CSP
- [ ] PRIV-F07 rate limits
- [ ] PRIV-F08 audit
- [ ] PRIV-F09 dependency/secret scan
- [ ] PRIV-F10 SSRF/upload hardening
- [ ] PRIV-F11 session/2FA
- [ ] PRIV-F12 security review

Acceptance: [module spec](modules/PRIV.md)

## OPS — Backup, Health, Performance and Update (V0.9, P0)

- [ ] OPS-F01 Backup DB/media/config encrypted
- [ ] OPS-F02 schedules/retention/restore
- [ ] OPS-F03 health PHP/DB/cache/storage/queue/scheduler/SMTP/TLS/disk
- [ ] OPS-F04 failed jobs retry
- [ ] OPS-F05 full-page/fragment cache
- [ ] OPS-F06 invalidation/warmup
- [ ] OPS-F07 query monitoring
- [ ] OPS-F08 asset optimization
- [ ] OPS-F09 CI/deploy/update and rollback

Acceptance: [module spec](modules/OPS.md)

## RELEASE — Stable V1 Release (V1.0, P0)

- [ ] RELEASE-F01 Integration tests
- [ ] RELEASE-F02 docs
- [ ] RELEASE-F03 deployment
- [ ] RELEASE-F04 accessibility
- [ ] RELEASE-F05 upgrade tests
- [ ] RELEASE-F06 demo neutral theme
- [ ] RELEASE-F07 feature availability matrix
- [ ] RELEASE-F08 release notes

Acceptance: [module spec](modules/RELEASE.md)


## Hybrid refactor — V0.3-dev
- [ ] HYB-03: verify separate type tables, backfill, immutable public revisions and admin hydration (code/test source present; runtime blocked).
- [ ] Verify MySQL staging integrity and perform restore rehearsal.
- [ ] Explicitly approve and implement later legacy-column contract after observation.

## V0.4-dev security
- [ ] All SEC-01–27 acceptance criteria in SECURITY_CHECKLIST.md (source partial; no runtime verified)
- [ ] Existing LAMP setup verified and no conflict with other projects
- [ ] Real MySQL/browser/security tests and restore rehearsal

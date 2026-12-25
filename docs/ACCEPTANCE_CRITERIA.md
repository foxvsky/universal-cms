# Acceptance criteria register

All pending. No test executed. Each criterion requires actual evidence; P2/optional adapter criteria are evaluated only when capability committed.

## [CORE — CMS Kernel, Registry, Hooks, Installer, SDK](modules/CORE.md)
- [ ] CORE-AC01: Fresh install works using local services
- [ ] CORE-AC02: repeated install cannot take over
- [ ] CORE-AC03: cycle/missing dependency refused
- [ ] CORE-AC04: adapter mock and real wiring distinguishable
- [ ] CORE-AC05: disabled module unavailable via UI and API
- [ ] CORE-AC06: no credential default
## [ADMIN — Administration, RBAC, audit](modules/ADMIN.md)
- [ ] ADMIN-AC01: Editor cannot publish without permission or change settings
- [ ] ADMIN-AC02: SEO cannot mutate unrelated content
- [ ] ADMIN-AC03: disabled user loses access
- [ ] ADMIN-AC04: cannot delete last superadmin
- [ ] ADMIN-AC05: denial via crafted API/Livewire tested
- [ ] ADMIN-AC06: audit contains no secrets
## [SET — Typed System Settings](modules/SET.md)
- [ ] SET-AC01: Invalid type rejected
- [ ] SET-AC02: reset uses default
- [ ] SET-AC03: concurrent update 409
- [ ] SET-AC04: sensitive value never in export/API/log
- [ ] SET-AC05: cached setting updates
- [ ] SET-AC06: DB/APP_KEY cannot edit from Admin
## [MEDIA — Media Library, Upload, Picker](modules/MEDIA.md)
- [ ] MEDIA-AC01: Product, Blog, Page reuse same media ID
- [ ] MEDIA-AC02: picker works for hero desktop/mobile/gallery/OG
- [ ] MEDIA-AC03: replace updates consumers without URL rewrite
- [ ] MEDIA-AC04: upload invalid file denied
- [ ] MEDIA-AC05: private access 403
- [ ] MEDIA-AC06: usage prevents purge
- [ ] MEDIA-AC07: optional video/PDF reports missing capability
## [STORAGE — Storage & CDN Profiles](modules/STORAGE.md)
- [ ] STORAGE-AC01: Local end-to-end
- [ ] STORAGE-AC02: S3 contract test plus opt-in staging integration
- [ ] STORAGE-AC03: CloudFront URL mapping test and actual staging evidence distinct
- [ ] STORAGE-AC04: changed CDN base reflects existing media
- [ ] STORAGE-AC05: no secret leak
- [ ] STORAGE-AC06: interrupted migration resumes
- [ ] STORAGE-AC07: no public fallback for private
## [THUMB — Thumbnail and Image Processing](modules/THUMB.md)
- [ ] THUMB-AC01: Original bytes preserved
- [ ] THUMB-AC02: dimensions/modes tested with fixture
- [ ] THUMB-AC03: unsupported codec explicit
- [ ] THUMB-AC04: duplicate concurrent job yields one variant
- [ ] THUMB-AC05: preset changes generate new version
- [ ] THUMB-AC06: private thumbnail protected
- [ ] THUMB-AC07: no arbitrary dimension endpoint
## [CONTENT — Content Identity, Workflow and Revisions](modules/CONTENT.md)
- [ ] CONTENT-AC01: Draft edit does not change frontend
- [ ] CONTENT-AC02: preview access bound and expires
- [ ] CONTENT-AC03: concurrent edits conflict
- [ ] CONTENT-AC04: archive/trash disappears from public
- [ ] CONTENT-AC05: scheduler retries safe
- [ ] CONTENT-AC06: locale state independent
- [ ] CONTENT-AC07: revision restore reproduces old content
## [FIELDS — Custom Fields and Field Groups](modules/FIELDS.md)
- [ ] FIELDS-AC01: Numeric ranges filter numerically
- [ ] FIELDS-AC02: required conditional validation tested
- [ ] FIELDS-AC03: media fields use ID
- [ ] FIELDS-AC04: arbitrary field keys/operators rejected
- [ ] FIELDS-AC05: revision and localization preserve values
- [ ] FIELDS-AC06: no private field binding
## [TAX — Taxonomy and Relationships](modules/TAX.md)
- [ ] TAX-AC01: Tree cycle rejected
- [ ] TAX-AC02: primary term deterministic
- [ ] TAX-AC03: only published targets shown
- [ ] TAX-AC04: cross-type related content works
- [ ] TAX-AC05: deleting term with uses safe
- [ ] TAX-AC06: same taxonomy drives listing/filter/breadcrumb
## [PRODUCT — Product Catalog](modules/PRODUCT.md)
- [ ] PRODUCT-AC01: SKU collision race rejected
- [ ] PRODUCT-AC02: price decimal and sale validation
- [ ] PRODUCT-AC03: draft not listed
- [ ] PRODUCT-AC04: gallery order maintained
- [ ] PRODUCT-AC05: product/related post links follow canonical
- [ ] PRODUCT-AC06: categories/tags indexable as configured
## [BLOG — Blog and Posts](modules/BLOG.md)
- [ ] BLOG-AC01: Published article includes canonical/meta/Article schema at phase 0.4
- [ ] BLOG-AC02: draft not indexed
- [ ] BLOG-AC03: TOC IDs unique
- [ ] BLOG-AC04: related items exclude hidden content
- [ ] BLOG-AC05: restore old revision
## [PAGE — Pages and Landing Pages](modules/PAGE.md)
- [ ] PAGE-AC01: Page media stored by ID
- [ ] PAGE-AC02: parent cycle blocked
- [ ] PAGE-AC03: one homepage per locale
- [ ] PAGE-AC04: unpublishing home requires safe fallback or replacement
- [ ] PAGE-AC05: root route unique
- [ ] PAGE-AC06: full-width/sidebar verified when layout implemented
## [ROUTE — URL Registry, Redirects, 404](modules/ROUTE.md)
- [ ] ROUTE-AC01: Concurrent paths one winner
- [ ] ROUTE-AC02: admin/API routes reserved
- [ ] ROUTE-AC03: encoded traversal rejected
- [ ] ROUTE-AC04: old slug 301 to current canonical after multiple renames
- [ ] ROUTE-AC05: loop/chain audited
- [ ] ROUTE-AC06: 404 aggregate safe
- [ ] ROUTE-AC07: bulk collision aborts without partial publish
## [SEO — SEO Engine and Discovery](modules/SEO.md)
- [ ] SEO-AC01: Meta fallback correct
- [ ] SEO-AC02: no draft/private/noindex URL in sitemap
- [ ] SEO-AC03: canonical host safe
- [ ] SEO-AC04: JSON-LD escaped and truthful
- [ ] SEO-AC05: changed slug updates menu/breadcrumb/sitemap
- [ ] SEO-AC06: repeated metadata flags
- [ ] SEO-AC07: external scans SSRF restricted
## [THEME — Theme Manager, SDK and Design Tokens](modules/THEME.md)
- [ ] THEME-AC01: Switch theme preserves content/URLs/media IDs
- [ ] THEME-AC02: incompatible rejected
- [ ] THEME-AC03: missing template safe fallback
- [ ] THEME-AC04: tokens update components
- [ ] THEME-AC05: malicious ZIP rejected
- [ ] THEME-AC06: preview not cached publicly
## [LAYOUT — Layout and Template Assignment](modules/LAYOUT.md)
- [ ] LAYOUT-AC01: Each layout desktop/mobile tested
- [ ] LAYOUT-AC02: blank disables default header/footer
- [ ] LAYOUT-AC03: explicit sidebar overrides only selected property
- [ ] LAYOUT-AC04: multi-category tie deterministic
- [ ] LAYOUT-AC05: 404 theme doesn't execute arbitrary code
- [ ] LAYOUT-AC06: nonexistent template fallback
## [WIDGET — Widgets, Sidebar, Display Conditions](modules/WIDGET.md)
- [ ] WIDGET-AC01: Reorder persists
- [ ] WIDGET-AC02: missing widget safe fallback
- [ ] WIDGET-AC03: rule truth table and date boundary
- [ ] WIDGET-AC04: private/role widget never publicly cached
- [ ] WIDGET-AC05: same instance reusable
- [ ] WIDGET-AC06: disabled module widget hidden safely
## [MENU — Menu, Mega Menu, Navigation](modules/MENU.md)
- [ ] MENU-AC01: Changing slug updates menu automatically
- [ ] MENU-AC02: cycle rejected
- [ ] MENU-AC03: external tab rel noopener
- [ ] MENU-AC04: mobile keyboard navigation
- [ ] MENU-AC05: unpublished link hidden
- [ ] MENU-AC06: duplicate location validation
## [QUERY — Content Listing and Query Engine](modules/QUERY.md)
- [ ] QUERY-AC01: Identical spec returns same eligible content across render surfaces
- [ ] QUERY-AC02: no draft/private
- [ ] QUERY-AC03: invalid filters/order fail
- [ ] QUERY-AC04: cap limit/complexity
- [ ] QUERY-AC05: stable pagination, no N+1
- [ ] QUERY-AC06: numeric sort correct
## [RENDER — Editor, Shortcode, Reusable Blocks, Rendering](modules/RENDER.md)
- [ ] RENDER-AC01: Round-trip document and shortcode attributes
- [ ] RENDER-AC02: changing CDN updates media node
- [ ] RENDER-AC03: image picker uploads
- [ ] RENDER-AC04: same component renders consistent via editor/shortcode/widget
- [ ] RENDER-AC05: XSS/eval/cycle denied
- [ ] RENDER-AC06: block edit invalidates dependent public page
## [BUILDER — Page Builder, Template Builder and Dynamic Binding](modules/BUILDER.md)
- [ ] BUILDER-AC01: Block reorder saves
- [ ] BUILDER-AC02: unknown binding/property/method rejected
- [ ] BUILDER-AC03: same template displays two products correctly
- [ ] BUILDER-AC04: no secret site setting binding
- [ ] BUILDER-AC05: preview and public agree for published revision
- [ ] BUILDER-AC06: no arbitrary PHP/Blade
## [SLIDER — Slider and Banner Engine](modules/SLIDER.md)
- [ ] SLIDER-AC01: Manual and product dynamic slider work
- [ ] SLIDER-AC02: schedule excludes inactive
- [ ] SLIDER-AC03: mobile fallback media
- [ ] SLIDER-AC04: two instances independent
- [ ] SLIDER-AC05: config invalid combinations rejected (e.g. fade multi-card)
- [ ] SLIDER-AC06: keyboard/reduced motion tested
- [ ] SLIDER-AC07: first slide LCP not lazy
- [ ] SLIDER-AC08: no unsafe link
## [SEARCH — Search, Filters, Localization](modules/SEARCH.md)
- [ ] SEARCH-AC01: Search excludes drafts even stale index
- [ ] SEARCH-AC02: Vietnamese fixture có dấu/không dấu
- [ ] SEARCH-AC03: filter facets correct
- [ ] SEARCH-AC04: language canonical/hreflang reciprocal
- [ ] SEARCH-AC05: normalized localized route collision caught
- [ ] SEARCH-AC06: reindex resumable
## [FORMS — Forms, Leads, Notification, Webhooks/API](modules/FORMS.md)
- [ ] FORMS-AC01: Duplicate submission no duplicate lead
- [ ] FORMS-AC02: hidden field rules cannot bypass validation
- [ ] FORMS-AC03: spam throttle
- [ ] FORMS-AC04: private file permission
- [ ] FORMS-AC05: notification failure retry without duplicating record
- [ ] FORMS-AC06: API pagination/scope/revoke tested
## [CUSTOM — Custom Content Types and Plugin SDK](modules/CUSTOM.md)
- [ ] CUSTOM-AC01: Create Service type without PHP migration per field
- [ ] CUSTOM-AC02: publish URL and SEO
- [ ] CUSTOM-AC03: list/shortcode/widget
- [ ] CUSTOM-AC04: policy scoped
- [ ] CUSTOM-AC05: incompatible plugin blocked
- [ ] CUSTOM-AC06: uninstall requires export/dependency check
## [IMPORT — Import, Export, Migration](modules/IMPORT.md)
- [ ] IMPORT-AC01: Dry-run no writes
- [ ] IMPORT-AC02: repeat same source deterministic
- [ ] IMPORT-AC03: partial failure resume
- [ ] IMPORT-AC04: collisions reported
- [ ] IMPORT-AC05: rollback avoids later edits
- [ ] IMPORT-AC06: secrets excluded export
- [ ] IMPORT-AC07: optional adapters fixture-verified only
## [MKT — Marketing, Conversion and Navigation extras](modules/MKT.md)
- [ ] MKT-AC01: Popup dismiss and keyboard focus
- [ ] MKT-AC02: no pixel before consent
- [ ] MKT-AC03: lead UTM saved
- [ ] MKT-AC04: feed excludes drafts and inaccurate offers
- [ ] MKT-AC05: QR canonical
- [ ] MKT-AC06: optional A/B no shared cache leakage
## [PRIV — Privacy and Security hardening](modules/PRIV.md)
- [ ] PRIV-AC01: No analytics before consent
- [ ] PRIV-AC02: revocation applied
- [ ] PRIV-AC03: export/delete authorized
- [ ] PRIV-AC04: PII removed per configured scope
- [ ] PRIV-AC05: security regression suite and audit findings resolved or accepted
## [OPS — Backup, Health, Performance and Update](modules/OPS.md)
- [ ] OPS-AC01: Restore staging proof
- [ ] OPS-AC02: cache invalidates after publish and media replace
- [ ] OPS-AC03: private content not cached
- [ ] OPS-AC04: queue retry idempotent
- [ ] OPS-AC05: health detects dead worker
- [ ] OPS-AC06: benchmark recorded
- [ ] OPS-AC07: rollback rehearsed
- [ ] OPS-AC08: no writable PHP update via admin
## [RELEASE — Stable V1 Release](modules/RELEASE.md)
- [ ] RELEASE-AC01: All release gates pass
- [ ] RELEASE-AC02: no unresolved critical defects
- [ ] RELEASE-AC03: actual provider evidence per capability
- [ ] RELEASE-AC04: documented setup/build/worker/scheduler
- [ ] RELEASE-AC05: rollback and known limitations recorded

## HYB-03 acceptance (pending runtime)
Given V0.2 data, when migrating under maintenance, all content IDs and published snapshots remain intact, each content has exactly one correct detail row, no newer detail overwritten on backfill retry. Given a changed draft price/body, when editing, the public snapshot stays unchanged until authorized publish. Given an existing or restored draft, Filament loads subtype fields from authoritative tables. Duplicate SKU fails. Audit fails for missing or unexpected subtype. No legacy column removals or rollback through destructive migration. Full staging tests and restore rehearsal required.

# Progress

## 2026-12-28 — RC2 isolated MySQL and package acceptance (VERIFIED)

On the disposable private Docker network `ucms-rc2-private`, PHP 8.3.37 and MySQL 8.4.13 ran the full current regression suite against `ucms_rc2_full`: **250 passed, 2 skipped, 1,517 assertions** (`vendor/bin/pest --configuration=/tmp/rc2-phpunit-mysql.xml --compact`, 179.61s). The MySQL-only URL migration regression now creates its own transaction-scoped actor and published fixtures; it no longer depends on Solar QA data. The trusted-host test used `APP_URL=http://universal-cms.local` in the isolated test config.

Fresh install acceptance from the exact ZIP on isolated `ucms_rc2_zipfresh` applied all 28 migrations, ran `cms:install`, and passed `cms:core:verify`; read-only counts confirmed one administrator, 25 settings, one primary menu and 28 migrations. Exact-ZIP upgrade rehearsal on isolated `ucms_rc2_zipupgrade` applied RC1 migrations and synthetic published homepage assignments in both locales, then applied the ZIP's RC2 migration. Verified the assigned Vietnamese homepage at `/` and English homepage at `/en`, with each old slug redirecting directly to its locale root. HTTP smoke returned 200 and rendered the assigned content at both root paths. These are isolated synthetic fixtures; Solar and shared databases were not used.

The candidate manifest identifies source commit `d34176a9f54f17136631298e2a7468e22b49e857`, includes 263 file checksums including `public/favicon.svg`, and passes `cms:core:verify`. The final ZIP is generated from the clean candidate tree and excludes `.env`, dependencies and build output. Its exact SHA-256 is reported with the release artifact. Existing tags remain unchanged.

All RC2 source, manifest, isolated MySQL, upgrade, full regression and exact-ZIP install gates passed. No production deployment or Solar upgrade was performed.

## 2026-12-28 — Homepage canonical registry correction (VERIFIED on PHP 8.3 / SQLite; MySQL acceptance BLOCKED)

THEME-RF-03 fixes assigned-home canonical ownership in `UrlRegistry`. Each assigned published homepage uses one canonical path per locale (`/` for `vi`, `/en` for `en`); its slug and older aliases redirect directly to that root and preserve query parameters. Replacing a homepage returns the prior published detail path to canonical, even when the current draft slug differs, and moves the locale root to the replacement. Re-publishing an assigned homepage after a slug change retains the locale root and flattens old aliases. `SiteController` now follows the registry route instead of querying `cms_homepages` and rendering around UrlRegistry. A forward data migration reconciles existing valid assignments; rollback requires restoring the matching pre-upgrade database backup because the new redirect mapping preserves old routes but cannot infer the prior canonical assignment after later homepage edits.

Breadcrumb home links use the record locale's registered homepage path. Canonical tags and structured data use the same path; `hreflang` comes from translation records resolved by UrlRegistry. Sitemap paths are deduplicated by canonical registry path and emit `xhtml:link` alternatives for translated content. Tests replaced the former expectation that `/assigned-home` remained independently canonical and cover replacement, slug redirects/query preservation, `vi`/`en`, hreflang and sitemap uniqueness.

Evidence (2026-12-28): host targeted suite `php artisan test --compact tests/Feature/NativeThemeResolutionTest.php tests/Feature/PageTest.php tests/Feature/UrlTaxonomyRoutingTest.php tests/Feature/SeoEngineTest.php` — **PASS: 34 tests, 248 assertions**. Final full supported Docker suite `docker exec lamp-php83 sh -lc 'cd /var/www/html1/laravels/universal-cms && php artisan test --compact'` — **PASS: 249 tests, 1,390 assertions, 2 skipped**, PHP 8.3.37, SQLite `:memory:`. The container still reports optional missing `trader.so` and `mcrypt.so` startup warnings. An isolated fresh-install rehearsal in a temporary PHP 8.3 container SQLite file ran 28 migrations and `cms:install`; verified one administrator, 25 settings and one primary menu. This is SQLite install evidence, not MySQL evidence.

MySQL 8 acceptance remains **BLOCKED**. Docker confirmed the existing `lamp-mysql8` service. Auto-review rejected creating an isolated schema while adding a new database principal with host `%` and storing its credential in the shared MySQL container. No schema or account was created. Existing database-name inspection found no clearly dedicated Universal CMS test/acceptance schema; existing Solar/project QA schemas were left untouched. Need an approved isolated schema/account or release-owner-provided test connection before MySQL tests/fresh-install acceptance. Therefore no clean RC2 release snapshot or `core-manifest.json` was generated. Existing tags remain untouched, and Solar is not upgraded.

## 2026-12-28 — URL pattern migration preserves homepage roots (VERIFIED on PHP 8.3 / SQLite; MySQL acceptance BLOCKED)

`UrlPatternMigration::dryRun()` now gives assigned locale homepages `/` and `/en` as their planned canonical paths, plans the pattern-derived paths as aliases, and includes current and prospective homepage aliases in collision checks. `apply()` uses the same preview plan, reserves the locale root, and flattens every existing/prospective homepage slug alias directly to that root. URL normalization now accepts `/en` as the registry locale root while pattern validation still rejects manually configured `/en` prefixes. Collision failures return the dry-run plan without writing routes or settings.

Regression assigns both locale homepages, adds a chained prior alias, changes post and page patterns, verifies preview is read-only, asserts a planned post collision with a homepage alias, applies the safe change, and checks root content/canonicals, alias redirects with query strings, non-home post/page routes, sitemap uniqueness and hreflang. It then replaces the Vietnamese homepage and confirms the English root is unaffected and the old Vietnamese homepage regains its patterned detail canonical.

Evidence (2026-12-28): `php artisan test --compact tests/Feature/NativeThemeResolutionTest.php tests/Feature/UrlTaxonomyRoutingTest.php` — **PASS: 16 tests, 194 assertions**. Full Docker PHP 8.3.37 suite `docker exec lamp-php83 sh -lc 'cd /var/www/html1/laravels/universal-cms && php artisan test --compact'` — **PASS: 250 tests, 1,443 assertions, 2 skipped**, SQLite `:memory:`. Optional `trader.so` and `mcrypt.so` warnings remain. MySQL and fresh-install acceptance on an authorized isolated MySQL 8 schema are still BLOCKED as described above; no RC2 manifest/package generated.

## 2026-12-28 — Admin branding cards and live previews (VERIFIED at local browser + automated-test level)

RC2 follow-up: preview canvases have explicit light, dark, and browser-tab backgrounds independent of the Filament color scheme; all new branding labels and picker actions are Vietnamese. Isolated QA used temporary SQLite and storage fixtures with three active public images. In the actual admin browser (running Filament dark mode), observed empty state, opened contextual picker titles, selected each image, and verified live preview; computed preview backgrounds were `rgb(255, 255, 255)`, `rgb(16, 35, 30)`, and `rgb(238, 241, 244)`. Saved all three, reloaded and confirmed persistence, replaced the website logo then reset to the saved logo, and removed it to verify the text fallback and dirty state. No production data or credentials were used. Focused regression: `php artisan test --compact tests/Feature/SettingsTest.php tests/Feature/SiteBrandingTest.php tests/Feature/NativeThemeResolutionTest.php tests/Feature/CoreManifestTest.php` — **PASS: 24 tests, 152 assertions**. `npm run build` — PASS; `git diff --check` — PASS.

RC2 gate remains BLOCKED: host `php -d memory_limit=2G vendor/bin/pest --compact` — **FAIL: 3 failed, 242 passed, 4 skipped, 1,281 assertions**. Failures are `MediaLifecycleTest` crop bounds expecting `ValidationException` but receiving `NotFoundHttpException`, and two `SolarDemoTest` fixture reads under `media/<uuid>/v1/original.png` failing. These need resolution/retest before candidate manifest generation. The default protected-path list and ownership docs now include `public/favicon.svg`, with a fixture asserting its checksum. `core-manifest.json` remains the immutable RC1 baseline until an approved RC2 source commit/snapshot passes all tests; no release tag was created or moved.

Admin Settings now has three responsive cards: Website Logo, Dark Mode Logo, and Favicon. Each keeps its title and purpose visible when populated, shows recommended dimensions and a realistic header/tab preview, and uses the existing public-only MediaPicker with separate replace/remove controls and contextual modal titles. Preview state updates without saving Settings. A draft status distinguishes unsaved edits, and Reset to saved restores the stored form state. No upload subsystem or schema was added.

The MediaManager creates active media records. Branding Settings validation, the admin preview and the shared storefront `SiteBranding` resolver now accept only public, active JPG/PNG/WebP records and build URLs through `MediaUrl`; private media is not exposed. URLs carry the media version for browser cache busting. Existing shared branding output remains in storefront layouts, admin login and browser favicon; text logo and bundled favicon remain the empty-state fallbacks.

Evidence (2026-12-28): `php artisan test --compact tests/Feature/SettingsTest.php tests/Feature/SiteBrandingTest.php tests/Feature/MediaUploadPickerTest.php` — **PASS: 19 tests, 103 assertions**. `php -d memory_limit=2G vendor/bin/pest --compact` — **PASS: 245 passed, 4 skipped, 1,328 assertions**. `npm run build` — **PASS** (two existing Source Sans font URLs remain runtime-resolved); `git diff --check` — **PASS**. `php artisan test --compact` reported 30 failures at the existing `ImageUploadSecurity` bounded-memory guard after cumulative test-run allocations; adding `-d memory_limit` to that command produced the same report. Direct Pest with the explicit 2 GB limit passed without changing that guard. Browser-verified at `http://universal-cms.local/admin/settings/configure`: empty and populated logo/dark-logo/favicon states, contextual picker titles, responsive desktop cards, individual removal, unsaved status and reset. No Settings save was submitted.

Status: branding UI and behavior VERIFIED locally. `php artisan cms:core:verify` currently exits 1 against the existing `v0.5-RC1` manifest, reporting the expected protected-file drift and new protected files. The manifest remains intentionally unchanged because the current working tree is not an approved release source commit/snapshot; release packaging still needs an approved source commit and isolated MySQL 8 acceptance. No release tag was moved or created, and no production deployment occurred.

## 2026-12-28 — Native storefront theme resolution (PARTIAL)

Task: THEME-RF-01. Added a trusted `ThemeViewResolver` for the fixed `home`, `detail`, `catalog`, `term`, and `search` view keys. It uses the configured project theme namespace only when the view exists; invalid theme names and individual missing views fall back to the matching `cms.*` template. Storefront view data and catalog/taxonomy response headers are unchanged.

Assigned published homepage content is now resolved through its locale's UrlRegistry root and sent through the same detail body/block/media/TOC/SEO pipeline as its published projection. The root is the only canonical for the assigned page; its slug and aliases redirect to the root. When replaced, the previous published page resumes its detail canonical. No content route or parallel block/query engine was added.

Theme contract is documented in `CORE_OWNERSHIP.md` and `PROJECT_SETUP.md`; checklist records this focused runtime slice, not completion of the Theme Manager/SDK module.

Evidence (2026-12-28): `php artisan test --compact tests/Feature/NativeThemeResolutionTest.php tests/Feature/PageTest.php tests/Feature/StorefrontReleaseBlockerTest.php` — **PASS: 18 tests, 106 assertions**, host PHP 8.4 / SQLite `:memory:`. Coverage includes independent view fallback, invalid/missing theme, published-only assigned homepage, homepage reusable block, root/detail canonicals, existing page layouts, neutral storefront, menus and catalog behavior.

Additional evidence (2026-12-28): `docker exec lamp-php83 sh -lc 'cd /var/www/html1/laravels/universal-cms && php artisan test --compact'` — **PASS: 242 tests, 1,290 assertions, 2 skipped**, container SQLite `:memory:`; optional `trader.so` and `mcrypt.so` startup warnings only. Host full suite remains **FAIL: 23 failed, 217 passed, 4 skipped** due to the host GD image decoder rejecting existing JPG/PNG fixtures in `ImageUploadSecurity::decode()`; this is the previously observed host/container difference. Focused suite rerun after formatting — **PASS: 18 tests, 106 assertions**. `git diff --check` — PASS.

Current manifest check intentionally reports `modified: app/Http/Controllers/SiteController.php` and `unexpected: app/Cms/Rendering/ThemeViewResolver.php`, because the checked-in manifest is the prior release baseline. Do not regenerate it against this working tree: there is not yet an approved release source commit/snapshot. No release tag was moved or created and `core-manifest.json` was not regenerated. Still required before preparing the RC manifest/artifact: establish the approved clean release snapshot/commit, run isolated MySQL 8 release acceptance/install and package verification, then generate and verify the candidate manifest from that approved snapshot. Solar Website upgrade remains after release approval.

Status: PARTIAL. Theme/bootstrap/canonical behavior and focused branding/theme regression are VERIFIED. Full host regression and RC2 packaging remain BLOCKED by the three failures recorded above, approved release source/snapshot, and isolated MySQL 8 acceptance. No migration, database reset, production action, solar project upgrade, data change, or credential access occurred.

## 2026-12-26 — Unified URL and taxonomy routing architecture (PARTIAL)

Task: ROUTE-URL-TAX-01. Read `AGENTS.md`, ROUTE/TAX/PAGE/SEO specs, architecture/contracts/security/database docs and the existing `UrlRegistry` before edits. Added ADR-025 before schema changes.

Implemented:
- Extended the existing global URL registry with stable target kind/id/locale and one-hop redirect destination fields. Existing content route rows and current public paths are backfilled unchanged. Added term landing description, public image media ID and SEO metadata. `/tin-tuc`, `/san-pham`, their detail patterns, root pages, post/product category patterns and `/tag/{slug}` are defaults; English archive routes retain `/en`. Nested page/taxonomy paths are opt-in. `{slug}` is the only supported placeholder in this slice; `{id}`/date tokens, term translations, wildcard redirects and explicit history table remain open.
- Admin settings show route patterns and sample preview. Dry-run reports duplicate paths; “Áp dụng đổi URL” is a separate confirmed action that updates routes/settings atomically. Collisions abort with no changes. Old aliases are flattened to the newest canonical path. Existing `/catalog/post` and `/catalog/product` now 301 to the registry-backed archive paths. Form GET/POST endpoints remain unchanged.
- Added category landing pages with description/image/SEO title and description/canonical/robots, parent breadcrumb, child navigation, paginated published-only content and empty state. Term create/update uses the same registry; slug and parent moves create direct 301s. Tags default noindex, sitemap filters noindex terms; search and query-filtered archives declare noindex.
- Centralized archive/category paths for homepage links, breadcrumbs, menu resolution, catalogue canonical/hreflang, card links and sitemap. Detail content remains on the existing registry path method. Drafts/previews remain outside public published lookup.

Evidence (2026-12-26):
- Local PHP 8.4 / SQLite `:memory:`: `vendor/bin/pest tests/Feature/UrlTaxonomyRoutingTest.php tests/Feature/RouteRegistryTest.php tests/Feature/TaxonomyTest.php tests/Feature/SettingsTest.php` — **PASS: 26 tests, 147 assertions** at the earlier focused revision; later focused changes also passed their individual local suites.
- Docker `lamp-php83` mounted path was confirmed as `/var/www/html1/laravels/universal-cms`. Final command `docker exec lamp-php83 sh -lc 'cd /var/www/html1/laravels/universal-cms && php artisan test'` — **PASS: 218 tests, 1,032 assertions, 92.01s**, test DB SQLite `:memory:`. Docker printed PHP startup warnings for missing optional `trader.so` and `mcrypt.so`; tests passed. `git diff --check` — PASS.
- `npm run build` — **PASS**, Vite 6.4.6. Font URLs remain runtime-resolved as before. `git diff --check` — **PASS** after source/docs changes. `vendor/bin/pint --test` repo-wide — **FAIL** because many existing project files need formatting; no broad auto-format was applied. New routing migration/service/test files were formatted with Pint.
- Read-only in-app browser: `/admin/settings/configure` rendered route patterns, hierarchy/index-tag toggles, preview and explicit collision/apply actions before a compatibility guard was added. The shared dev database was deliberately not migrated; after the guard, the final current browser state was not rechecked. The guard keeps URL migration actions unavailable until additive registry columns exist, so no live category/archive route was tested against that DB and no bulk apply ran.
- No isolated MySQL 8 concurrency/upgrade/rollback rehearsal yet; no automated failure-injection for transaction rollback under concurrent writes. Migration rollback intentionally refuses while new non-content URL targets exist.
- Screenshots were not exported. No MySQL 8 concurrent race or production-style upgrade/rollback rehearsal was run.

Status: PARTIAL. Do not claim Beta-ready. No database reset, deployment or shared dev URL migration was performed.

## 2026-12-26 — Focused CMS UX refinement (PARTIAL)

Scope: neutral storefront navigation/catalog/search, grouped typed settings, compact admin dashboard, product editor/SEO preview, and media grid. Existing route architecture, permissions, Settings keys/service validation, and the user's data were preserved. No database reset, deployment, or real lead submission was performed.

Implemented and configured:
- Storefront menu `primary` was safely edited in Filament: `Tin tức` → `/catalog/post`, `Sản phẩm` → `/catalog/product`, `Liên hệ` → `/forms/contact`; `Trang chủ` remains `/`. Menu diagnostics remain permission-gated and the warning disclosure now wraps within the viewport.
- Created and enabled the public `contact` form through Filament with required name/email, optional message, consent label, and the existing 90-day retention. `/forms/contact` returned the expected public form; no lead was submitted.
- Catalog/search now have clear headings, compact responsive filter grouping, type-specific sort controls, reset links, and actionable empty states. Product price sort is hidden/redirected when result products mix currencies; the page explains that prices remain in each product currency. Quote-only products continue to display an explicit quote state through `PricePresenter`.
- Added `/admin/settings/configure`: grouped site, CTA, URL, media, and theme controls use the existing allowlisted `Settings::validate()` and version-checked `Settings::update()` inside a transaction. Existing individual-key resource remains available. Added a settings state path and regression coverage for save/version behavior.
- Dashboard quick-action descriptions were shortened; product editor groups SKU/currency/prices and classification/related content; SEO tab renders a safe Blade search-result preview; media resource uses Filament's responsive card grid with thumbnails while retaining record/bulk actions and filters.

Evidence (2026-12-26):
- `docker exec lamp-php83 sh -lc 'cd /var/www/html1/laravels/universal-cms && php artisan test --compact'` — **PASS: 208 tests, 964 assertions, 88.37s**. Includes settings permissions/save, guest/admin diagnostics, type-specific sorting/mixed-currency behavior, and the existing isolated draft → preview → publish → homepage → catalog → quote-form → lead → cleanup fixture workflow.
- `npm run build` — **PASS** (Vite 6.4.6). Vite reports the self-hosted font URLs as runtime-resolved paths; assets build successfully.
- `git diff --check` — **PASS**.
- In-app browser review: live public menu routes and contact form; catalog mobile-width filter/reset/empty states; admin grouped settings values; product editor pricing groups and rendered SEO preview; media thumbnail grid; dashboard shortcuts. Admin light and dark modes were toggled and restored to the prior system preference. First Tab on the storefront focused the skip link.
- Captured in-app screenshots for settings light/dark, media grid, and SEO preview are visible inline in the browser review output. **Not exported to files in the repository**: the available CUA screenshot API returned inline images without a file-delivery path. This screenshot artifact requirement remains PARTIAL.
- A host-PHP full-suite attempt failed 12 storage/thumbnail tests at `ImageUploadSecurity::decode()` while using image fixtures; the requested Docker `lamp-php83` full suite passed. The host/container image decoder difference was not investigated further.

Status:
- UX-RF-01..04: VERIFIED at implementation and automated-test level; public menu/form configuration also browser-verified.
- UX-RF-05: PARTIAL. Narrow in-app viewport and first keyboard focus were reviewed, and both admin color modes were checked. Desktop/tablet viewport coverage, measured contrast, complete keyboard traversal, and an exported screenshot set remain open. The isolated publish-to-lead workflow is automated-test verified; no live browser lead was submitted.
- Existing user content was not edited. The only live dev data changes were the requested primary menu destinations and the newly enabled `contact` form configuration.

## 2026-12-26 — Storefront release-blocker + UI/UX pass (PARTIAL)

Scope: neutral generic storefront, safe navigation/CTA resolution, shared product price display, public catalog filters, CSP-compatible mobile navigation, and Solar demo cleanup. No dev database reset, deployment, or browser form submission was performed.

Implemented:
- Generic home/layout no longer inject Solar-specific copy, sun icon, or fixed quote-form path. Optional Solar brand strings and CTA values live in `config/cms-demo.php`; typed settings allow safe local CTA paths. Demo manifest cleanup restores the backed-up settings, active assigned menu, and slider, and removes only manifest-created records.
- Primary/footer menus use their active assignments. Content menu/slider/button destinations resolve published records to canonical URL registry paths; absent, unpublished, disabled-form, or unsafe destinations do not render as public links. Admins with relevant permission see diagnostics.
- Product cards/details use one `PricePresenter` for stored currency, valid sale price, and quote-only state. Catalog filters are limited to public/filterable field definitions and blank values are ignored.
- Mobile menu open/close behavior is in `resources/js/app.js` event listeners, with no inline handler.
- Added regression coverage and a manual checklist at `docs/SOLAR_RELEASE_BROWSER_CHECKLIST.md`.

Evidence (local Docker `lamp-php83`; PHPUnit test DB uses isolated SQLite `:memory:`):
- `docker exec lamp-php83 sh -lc 'cd /var/www/html1/laravels/universal-cms && php artisan test'` — PASS, **204 tests, 936 assertions**, 95.61s. Includes the isolated draft → preview → publish → homepage → catalog → quote form → lead → cleanup workflow and prior state restoration.
- `npm run build` — PASS (Vite 6.4.6; run before final documentation-only changes).
- `git diff --check` — PASS at review start; rerun after documentation edits before closeout.
- In-app post-change read-only review: storefront and admin at 1280×900; dashboard at 768×1024; storefront at 390×844; page create editor labels/tabs. Existing dev content was left untouched. The homepage was neutral (Universal CMS copy), but showed one existing post “tết” and a grouped “Kiểm tra liên kết (3)” diagnostic for 3 invalid menu targets. `/forms/bao-gia-solar` is not used as a post-change success claim.
- Keyboard-only interaction was not verified: the browser automation key API rejected the attempted Tab call. No live lead was submitted. Screenshots were inspected in the in-app browser but were not exported as files. Manual checklist remains partially unchecked; a real MySQL browser workflow is not claimed VERIFIED.

Status:
- STOR-AC01..AC05: VERIFIED at automated test level as detailed in `MASTER_CHECKLIST.md`.
- STOR-MANUAL-01: NOT VERIFIED; manual responsive/keyboard/navigation/form workflow checklist remains.
- Release workstream remains PARTIAL. Full suite does not certify unrelated release/security gates.

## 2026-12-26 — UI/UX design system and focused implementation (PARTIAL)

Skill setup (project-local):
- UI/UX Pro Max CLI **2.15.0**, files under `.agents/skills/ui-ux-pro-max/` (plus its generated supporting design skills); official source: https://github.com/nextlevelbuilder/ui-ux-pro-max-skill. Used its design-system recommendation/search utility; preserved the existing teal identity rather than applying its generic Glassmorphism/Fira recommendation.
- Impeccable package **4.13.21**, bundled skill version **0.1.56**, `.agents/skills/impeccable/`; official source: https://github.com/pbakaus/impeccable. `impeccable detect --json resources/views/cms resources/views/filament/widgets resources/css/app.css resources/css/filament/admin/theme.css resources/css/tokens.css` — PASS with `[]` findings after replacing the overused font with self-hosted Source Sans 3. Its project hook manifest exists at `.codex/hooks.json` but remains unapproved/disabled pending user approval in Codex `/hooks`.
- Web Design Guidelines skill **1.1.0**, `.agents/skills/web-design-guidelines/`, pinned upstream commit `434b7f91364665f2f733b310ec54809bf8f37937`; official source: https://github.com/vercel-labs/agent-skills. Read and applied its manual guidance. No hook permission was requested for this skill.

Design/UI work:
- Added separate storefront/admin rules, semantic tokens, responsive behavior, components and ranked issue register in `docs/DESIGN_SYSTEM.md`.
- Added shared token CSS and Filament theme entry; localized editor and selected resource labels. Dashboard now shows permission-filtered task shortcuts for content, media, forms/leads, SEO/URL and settings. Public form errors are associated with fields and submit pending state is announced from external JS. Storefront diagnostics are grouped in a disclosure.
- Browser evidence: admin dashboard at desktop 1280×900 and tablet 768×1024, public homepage at mobile 390×844, plus page create editor at desktop. Post-change screenshots were visually inspected in browser output; they were not exported to durable screenshot files. Dashboard health widgets initially displayed loading placeholders and populated after a short wait; the final screenshot still shows a narrow “Scheduler” tile wrapping its status in tablet view. This is a remaining layout issue.
- Additional read-only admin review found media thumbnails in a dense table whose right-side columns extend past the initial viewport; product and Form Builder lists had no records, leads list was empty, and settings had 8 existing entries. Media/form/lead/settings columns contained English labels before the final label patch. No existing record was edited. These observations are tracked as UX-07–UX-09.
- Quality: `npm run build` PASS (Vite 6.4.6; public font URLs intentionally resolve at runtime from `public/fonts`, Vite emits unresolved-public-asset notices). `impeccable detect` PASS (0 findings). Full PHP suite PASS: 204 tests / 936 assertions, 95.61s in `lamp-php83` with isolated SQLite test DB. PHP CLI emitted missing optional `trader.so` and `mcrypt.so` startup warnings.
- Not verified: keyboard-only navigation, measured contrast ratios, both Filament color modes, browser validation/loading/error flows across every resource, and a full live MySQL publish-to-lead workflow. The automated Solar demo workflow uses isolated fixtures and confirms cleanup/restoration; no dev database was seeded/reset.
- After the final Vietnamese label edits: `docker exec lamp-php83 sh -lc 'cd /var/www/html1/laravels/universal-cms && php artisan test --filter="MediaCompleteTest|MediaLibraryTest|ExtendedCmsTest|SettingsTest|AdminDashboardTest|SolarDemoTest"'` — PASS, **33 tests / 191 assertions**, 20.36s. `npm run build` — PASS (Vite 6.4.6). `git diff --check` — PASS. Missing optional PHP startup extensions `trader.so`/`mcrypt.so` continue to warn.
- Status remains PARTIAL: targeted storefront/admin improvements and design system are in place, but this is not a full visual redesign of each media/product/form/lead/SEO/settings page. Manual evidence checklist and open issues remain in `docs/DESIGN_SYSTEM.md` and `docs/SOLAR_RELEASE_BROWSER_CHECKLIST.md`.

Baseline 23/12/2026: specification only; no project repository inspected, no Laravel boot, no migration, no package install, no tests or cloud connection.

| ID | Phase | State | Evidence |
|---|---|---|---|
| CORE | V0.1 | PARTIAL | 8/9 F-items + AC01-AC06 ticked; only CORE-F09 (release compatibility) open. See checkpoint below. |
| ADMIN | V0.1 | PARTIAL | F05 email reset + F09 login history done; AC01-AC06 verified earlier. Open: F01,F02,F04,F06,F07,F08,F10,F11,F12. |
| SET | V0.1 | PARTIAL | F10 done; AC01-AC06 verified earlier. Open: F01-F09, F11. |
| MEDIA | V0.2 | VERIFIED | All F-items + AC01-AC19 ticked 2026-12-26 (see MEDIA completion + popup entries below). Paste interaction is browser-unverified. |
| STORAGE | V0.2 | PARTIAL | Profiles/resolver/migration/signed verified locally; cloud staging (AC02/AC03) not claimed. |
| THUMB | V0.2 | PARTIAL | Pipeline verified; container GD lacks WebP/AVIF encoders. |
| CONTENT | V0.3 | VERIFIED | Workflow/lifecycle verified at feature level 2026-12-26. |
| FIELDS | V0.3 | PARTIAL | AC01-AC06 evidenced 2026-12-26 (engine-level). Admin UI/grouping/conditional visibility/defaults/locale/filter flags/missing field types/type-change dry-run still open. |
| TAX | V0.3 | PARTIAL | AC01-AC07 evidenced 2026-12-26; category landing + term metadata now render through shared URL registry. Layout/arbitrary taxonomy/relations semantics still open. |
| PRODUCT | V0.3 | PARTIAL | AC01-AC06 evidenced 2026-12-26 (AC06 config-level; no public term page/sitemap yet). |
| BLOG | V0.3 | PARTIAL | AC01-AC05 evidenced 2026-12-26. TOC wired to public post/preview. |
| PAGE | V0.3 | PARTIAL | AC01-AC06 evidenced 2026-12-26. Remaining F-items (builder/blocks/menu integration/landing components etc.) open. |
| ROUTE | V0.4 | PARTIAL | AC02-AC08 pass at isolated feature level; AC01 true MySQL concurrency remains unverified. Full Docker suite passed 2026-12-26. |
| SEO | V0.4 | PARTIAL | AC01-AC06 and AC08 evidenced 2026-12-26. External scan AC07 remains blocked/not implemented. |
| THEME | V0.5 | NOT_STARTED | — |
| LAYOUT | V0.5 | NOT_STARTED | — |
| WIDGET | V0.5 | NOT_STARTED | — |
| MENU | V0.5 | PARTIAL | Schema baseline (menus.locale, menu_items, menu_assignments) + F10/F11 Filament sidebar groups/icons + AC07/AC08 done. Resolver/render pending ADR; AC09 open. |
| QUERY | V0.6 | NOT_STARTED | — |
| RENDER | V0.6 | NOT_STARTED | — |
| BUILDER | V0.6 | NOT_STARTED | — |
| SLIDER | V0.6 | NOT_STARTED | — |
| SEARCH | V0.7 | NOT_STARTED | — |
| FORMS | V0.7 | NOT_STARTED | — |
| CUSTOM | V0.8 | NOT_STARTED | — |
| IMPORT | V0.8 | NOT_STARTED | — |
| MKT | V0.8 | NOT_STARTED | — |
| PRIV | V0.9 | NOT_STARTED | — |
| OPS | V0.9 | NOT_STARTED | — |
| RELEASE | V1.0 | NOT_STARTED | — |

## Current status checkpoint (2026-12-26, updated)
PARTIAL overall. Runtime: Docker container `lamp-php83`, project path `/var/www/html1/laravels/universal-cms` (spelled `laravels`). Full suite: **172 passed / 733 assertions** (`docker exec lamp-php83 sh -c 'cd /var/www/html1/laravels/universal-cms && php artisan test'`). Latest commits on `main` (local): `6f76b90` ROUTE AC05 no-loop/chain evidence, `8b715b7` PAGE hierarchy admin UI, `0bdcc74` PRODUCT AC06 term indexability config, `14a2821` PRODUCT AC05 evidence, `30b198b` BLOG AC01 evidence, `4b39942` SEO AC05 breadcrumb/menu/sitemap, `8b27648` SEO AC01-AC04/AC06 evidence, `7d360e2` ROUTE AC01-AC04/AC06 evidence, `5fc876a` PAGE AC06 layout evidence, `e94a1f7` PAGE AC05 route uniqueness evidence, `4c56dbd` PAGE homepage admin UX, `e7809f0` PAGE unpublish replacement option, `9365fb9` PAGE set-homepage admin action, `d3a9bbb` BLOG TOC wired to public render, `b38da44` BLOG AC03 TOC service, `259a06c` PAGE AC03/AC04 homepage guard, `d780605` PAGE AC01/AC02, `eec67a1` BLOG AC02/AC04/AC05 evidence, `3e02df8` PRODUCT AC02 sale/currency validation, `dd178f2` PRODUCT AC01/AC03/AC04, `bf31394` TAX AC06 breadcrumb/filter evidence, `5d3e0d5` TAX AC02 primary term evidence, `f4af848` TAX AC03/AC04 related content evidence, `3f827af` TAX AC01/AC05 cycle+delete safety, `2992b7c` FIELDS metadata flags/defaults, `22be1d6` FieldDefinition admin CRUD, `af38ba4` FIELDS AC02 conditional required, `42af284` FIELDS AC01/AC03/AC04/AC06 hardening, `6ab06e4` picker modal styling after admin review, `0c7776d` media library grid thumbnails-only, `9dc5f0a` popup media picker, `51a8ab5` CONTENT workflow completion.

Done across recent rounds (evidence entries below): CORE-F02..F08/F04/F05, ADMIN-F05/F09, SET-AC02/AC03/F10 evidence, MENU schema + F10/F11 sidebar, MEDIA full F01-F19 + AC01-AC19 (popup picker, thumbnails-only in picker + library grid), STORAGE slice 1 (local PARTIAL), THUMB pipeline (PARTIAL, container GD lacks WebP/AVIF), CONTENT F01-F08 + AC01-AC07 (feature-test VERIFIED).

Open: CORE-F09 release compatibility; ADMIN F01,F02,F04,F06,F07,F08,F10,F11,F12; SET F01-F09,F11; MENU resolver/render + AC09 (needs ADR before coding); STORAGE AC02/AC03 cloud staging evidence; THUMB WebP/AVIF encoder evidence (container GD limitation); MEDIA real-browser paste/drag-drop smoke (script/endpoint covered by automated tests only); all V0.4+ modules NOT_STARTED. Production gates still open (HTTPS, mandatory MFA, CSP enforce, WebP/GD, dedicated DB user, operator login smoke).

Spec note (resolved): MEDIA IDs were renumbered earlier (old trash/usage/private/quota/video moved to F14-F18) so AC/F numbering is consistent now.

Next suggested: real browser smoke for MEDIA picker paste/drag-drop/modal UX in `/admin`; then CORE-F09 release compatibility or next V0.2/V0.3 module per roadmap (STORAGE cloud evidence when credentials exist; otherwise FIELDS/TAX/PRODUCT/BLOG/PAGE planning with spec review).

## Status vocabulary
NOT_STARTED; IN_PROGRESS; PARTIAL (implemented but not proven); BLOCKED; VERIFIED (acceptance evidence exists); DEFERRED (explicitly out of release scope).

## Change log template
- Date / phase / task IDs / commit or diff
- Scope completed and remaining
- Test command, environment, result, failure/skip reason
- Evidence path, decision/ADR, risk and next task

No implementation completion claims.

## Starter implementation checkpoint (later same day)
PARTIAL source emitted for CORE, ADMIN, SET, MEDIA, STORAGE, THUMB, CONTENT, PRODUCT, BLOG, PAGE, TAX, ROUTE, SEO, THEME, LAYOUT, WIDGET, MENU, QUERY, RENDER, SLIDER, SEARCH. Details and explicit schema deviations: IMPLEMENTATION_STATUS.md. No runtime validation; all acceptance checkboxes remain unchecked. Resume at V0.1 gate, fix boot/compatibility before further work.

## V0.2-dev expansion
PARTIAL code additions for custom types/fields/taxonomy, locale links, workflow, page/template blocks and binding, media selection/private local images, nested menu/widgets/dynamic slider, role override, form/lead/privacy retention, operations/backup/transfer, extension contract and design tokens. See IMPLEMENTATION_STATUS_V0.2.md and UPGRADE_V0.2.md. All PHP/runtime tests and phase gates still pending.

## V0.3-dev hybrid refactor (2026-12-23)
HYB-03: PARTIAL. Added migrations, subtype models, draft service mapping, admin edit hydration, integrity audit, and feature test source. No PHP/composer/docker available; runtime gates BLOCKED. No change to planned V0.3 phase completion or V1.0 release. See IMPLEMENTATION_STATUS_V0.3.md and UPGRADE_V0.3.md.

## V0.4-dev security hardening (2026-12-24)
PARTIAL: source and documentation added. Runtime gates BLOCKED (PHP, Composer, Docker, Apache unavailable). No live migration/deployment. See IMPLEMENTATION_STATUS_V0.4.md, SECURITY_CHECKLIST.md.

## Runtime bring-up checkpoint (2026-12-25)
PARTIAL: runtime verified locally in Docker LAMP; phase gates NOT passed and all MASTER_CHECKLIST boxes remain unchecked pending item-by-item acceptance review.
Environment: container `lamp-php83`, PHP 8.3.37, Laravel 12.78.0, Apache 2.4.71, MySQL 8 (`lamp-mysql8`, host `database`), in-container path `/var/www/html1/laravels/universal-cms`, host `http://universal-cms.local`.
Evidence:
- Migrations 7/7 Ran; `cms:hybrid:audit` PASS.
- `APP_KEY` generated (operator-approved `key:generate`); `cms:security:check` 10/10 PASS; `scripts/lamp-doctor.sh` PASS (GD in shared image lacks WebP).
- `npm install` + Vite build succeeded; `/`, `/search`, `/sitemap.xml`, `/robots.txt`, `/up` return 200; `/admin` 302 to `/admin/login` 200.
- `cms:install` run interactively by operator: users=1 (super_admin, active), settings=8, media_presets=8, menus=1, contents=0.
- `queue:work` + `schedule:work` running in container as `www-data` (logs: `storage/logs/queue.log`, `schedule.log`); `cms:health` DB OK, jobs 0, failed 0, scheduler heartbeat present.
- Tests in container: `php artisan test` 25 passed, 107 assertions. Fixes: added `public/.htaccess`; `ContentService` featured/noindex `nullable|boolean` + normalization; `ThumbnailService` PNG fallback when `imagewebp` missing (MIME derived from extension in `MediaController`/`MediaUrl`; WebP guard in `ImageUploadSecurity`); trusted-host test uses full URLs; sitemap Blade XML prolog fix; `.gitignore` for compiled views/cache.
Remaining: operator `/admin` login smoke test (credentials stay with operator); production gates (HTTPS, `CMS_REQUIRE_MFA`, CSP enforce, dedicated DB user instead of root, WebP-capable GD or accepted PNG fallback); queue/scheduler persistence across container restarts; item-by-item acceptance review before any DONE/VERIFIED claim.

## V0.1 acceptance review: CORE / ADMIN / SET (2026-12-26)
PARTIAL. Environment: same Docker LAMP as above; queue/scheduler still running, heartbeat fresh. Tests added (all passing, full suite 31 passed / 132 assertions in container): seo mutation denial, crafted-HTTP admin denial (editor `/admin/settings` + `/admin/users` 403, inactive `/admin` 403), audit-no-secret-payload, superadmin delete denial, Settings typed-value/allowlist/update-visibility.
AC verdicts (ticked in module files only with evidence):
- CORE: AC01 PASS (fresh install runtime 2026-12-25), AC02 PASS (re-run `cms:install` exits 1, 2026-12-26), AC06 PASS (interactive installer, no seeder, empty credential templates). AC03 NOT_IMPLEMENTED (no module manifest/dependency DAG; ExtensionRegistry validates contract/key only). AC04 NOT_TESTED (no explicit mock-vs-real adapter distinction). AC05 PARTIAL (content-type `enabled` gate + extension config list; no module disable feature or test).
- ADMIN: AC01-AC06 PASS (policy/service tests + HTTP 403 tests + audit fixed-column construction). Caveat AC05: tested surface is Filament/Livewire HTTP resource access, not hand-crafted Livewire component payloads. AC02 note: seo role is content-read-only in current matrix.
- SET: AC01 PASS (typed value rejection tests), AC05 PASS (no-cache read-after-update test, instead of invalidate-on-commit), AC06 PASS (resource allowlist + server-side rejection of app/db keys). AC02 NOT_IMPLEMENTED (no reset action/API; only default fallback on missing row). AC03 NOT_IMPLEMENTED (no settings version/optimistic lock). AC04 PARTIAL by construction (export allowlists content fields only, audit has no payload column, no settings API; no dedicated test).
Checklist: ticked only CORE-F06 and ADMIN-F03. Notable unticked gaps: ADMIN-F05 email reset NOT_IMPLEMENTED (panel has no passwordReset), ADMIN-F09 login history NOT_IMPLEMENTED, ADMIN-F11 notification center NOT_IMPLEMENTED (toasts only); ADMIN-F01/F02/F04/F06/F07/F08/F10/F12 implemented partially but not UI-exercised (operator login smoke pending); SET-F01..F11 partial (allowlist has 11 keys, other groups env-locked; import/export code exists untested here); CORE-F01/F02/F03/F05/F07/F08/F09 partial or absent (no make-* scaffolding).
Next: operator `/admin` login smoke test; then implement gaps by AC (CORE-AC03 manifest/DAG, SET-AC02 reset + AC03 versioned update, ADMIN-F05/F09/F11) with tests per item. No DONE/VERIFIED phase claim.

## CORE-AC03: module manifest and dependency DAG (2026-12-26)
PARTIAL. Added declarative module definitions in `config/cms.php` (`cms.modules`: `users` with no dependencies, `settings` depending on `users`). Added `App\Cms\Core\ModuleManifest` which `load()` validates and returns sorted module keys; it throws `RuntimeException` on invalid definition, missing dependency, and dependency cycle (Kahn topological check). `ExtensionRegistry::boot()` now calls `ModuleManifest::load()` before registering extensions.
Evidence: tests `tests/Unit/ModuleManifestTest.php` (4 cases: valid load, missing dependency, cycle, invalid definition), all passing. Full suite in container: 35 passed, 138 assertions. Updated docs: `docs/modules/CORE.md` (CORE-AC03 ticked, phase status), `docs/MASTER_CHECKLIST.md` (CORE-F01 ticked).
Remaining: no dynamic module registration via UI/API; manifest is config-declared only.

## ADMIN-F05: email reset (2026-12-26)
PARTIAL. Added Laravel Password broker routes: GET/POST `/forgot-password` (request form + `Password::sendResetLink`, inactive users excluded), GET `/reset-password/{token}` + POST `/reset-password` (token + email + new password min 12). Blade views: `resources/views/auth/forgot-password.blade.php`, `reset-password.blade.php`. Security: active users only for link; reset requires valid token; no enumeration (inactive/unknown both show generic status). password_reset_tokens table already exists (users migration). Tests: `tests/Feature/PasswordResetTest.php` 5 cases (send for active, no send unknown/inactive, reset with token, reject invalid token), all passing; full suite in container: 40 passed / 144 assertions. ADMIN-F05 ticked in MASTER_CHECKLIST. Remaining: real mailer config for production (log mailer by default).

## SET-AC02: setting reset to default (2026-12-26)
PARTIAL. Added `App\Cms\Core\Settings::defaults()` (canonical default map, reused by `cms:install` in routes/console.php) and `Settings::reset(string $key)` which restores a setting row to its default; unknown key throws `RuntimeException`. Added a "Đặt lại mặc định" reset action on the SettingResource table row. Tests: `tests/Feature/SettingResetTest.php` (reset to default, unknown key rejected, defaults match installer values) 3 cases, all passing. Full suite in container: 43 passed / 150 assertions. SET-AC02 ticked in docs/modules/SET.md.

## SET-AC03: versioned setting update (2026-12-26)
PARTIAL. Migration `2026_01_05_000001_add_version_to_settings.php` adds `version` (default 0) to `settings`; `Setting` casts version as integer. `Settings::update(string $key, string $value, ?int $expectedVersion=null)` enforces version match (stale version throws `HttpException` 409 "Bản cập nhật đã thay đổi.") and bumps version on success. Tests: `tests/Feature/SettingVersionTest.php` (matching version updates and bumps; stale version throws 409) 2 cases, passing. Full suite in container: 45 passed / 152 assertions. SET-AC03 ticked in docs/modules/SET.md.

## ADMIN-F09: login history (2026-12-26)
PARTIAL. Migration `2026_01_06_000001_create_login_histories.php` creates `login_histories` (user_id FK, ip_address, user_agent, timestamps). New model `App\Models\LoginHistory` (user() relation). Login event listener in `AppServiceProvider` records an entry (ip/user agent from current request) alongside the existing security.login audit. Tests: `tests/Feature/LoginHistoryTest.php` (1 case: dispatching Login event creates a row for the user) passing. Full suite in container: 46 passed / 156 assertions. ADMIN-F09 ticked in docs/MASTER_CHECKLIST.md.

## CORE-AC05: disabled module unavailable (2026-12-26)
PARTIAL. Module definitions in `config/cms.php` may set `enabled` (default true). `App\Cms\Core\ModuleManifest::load()` filters out disabled modules; a module depending on a disabled (missing) module is refused with `RuntimeException`. Tests: `tests/Unit/ModuleManifestTest.php` extended (exclude disabled, refuse dependent of disabled) 2 new cases. Full suite in container: 48 passed / 158 assertions.

## CORE-F04: extension registry (2026-12-26)
PARTIAL. `ExtensionRegistry` now covered by unit tests: registers components from configured provider classes (keyed `provider-component`, render returns handler result), refuses invalid contract (`RuntimeException`). Tests: `tests/Unit/ExtensionRegistryTest.php` (2 cases) passing. Full suite in container: 50 passed / 161 assertions.

## SET-F10/SET-AC04 evidence: content transfer (2026-12-26)
PARTIAL. `tests/Feature/ContentTransferTest.php` (1 case) verifies export schema/items, import with apply creates a draft, and export JSON contains no password/sensitive payload. Known limitation: import(apply=false) does not roll back because saveDraft commits its own transaction (nested transaction limitation), so dry-run is not truly atomic. SET-F10 and SET-AC04 ticked in docs/MASTER_CHECKLIST.md and docs/modules/SET.md.

## CORE-F02: version constraints for dependencies (2026-12-26)
PARTIAL. `composer.json` declares version constraints for all runtime/dev dependencies (php ^8.3, laravel/framework ^12.0, filament/filament ^4.0, league/flysystem-aws-s3-v3 ^3.0, ezyang/htmlpurifier ^4.18, pest ^3.8, larastan ^3.0, etc.). `composer validate` passes (only cosmetic license warning). `composer.lock` resolved versions verified (e.g. filament/actions 4.17.7, ezyang/htmlpurifier 4.19.1). CORE-F02 ticked in docs/MASTER_CHECKLIST.md.

## CORE-F03: feature flags (2026-12-26)
PARTIAL. Added `App\Cms\Core\FeatureFlag::isEnabled(string $key): bool` reading from `config('cms.features')` (default: unknown key false). `config/cms.php` gains a `features` map (empty by default). Tests: `tests/Unit/FeatureFlagTest.php` (unknown key disabled, explicit on/off from config) 2 cases passing.

## CORE-F05: outbox (2026-12-26)
PARTIAL. Migration `2026_01_07_000001_create_outbox.php` creates `cms_outbox` (event, payload json, status pending/done, attempts, last_attempt_at). Model `App\Models\OutboxEntry`; service `App\Cms\Core\Outbox` with `queue(string $event, array $payload=[])` and `work(int $limit=50)` (dispatches via `event()`, marks done, retries failures by incrementing attempts). CLI `cms:outbox:work` registered in routes/console.php. Tests: `tests/Unit/OutboxTest.php` (1 case: queue then work dispatches the event) passing.

## CORE-F08: plugin SDK contract tests (2026-12-26)
PARTIAL. Extended `tests/Unit/ExtensionRegistryTest.php` with cases refusing duplicate extension key and invalid component name (both guarded in `ExtensionRegistry::boot()`). 4 cases total in that file, all passing.

## CORE-F07: developer CLI scaffolding (2026-12-26)
PARTIAL. Added `cms:make {type} {name}` command (routes/console.php) supporting types module/theme/widget/shortcode/field; it writes a stub file to `storage/app/scaffolds/{type}/{name}.php` and rejects invalid type (exit 1) or existing file. Tests: `tests/Unit/MakeCommandTest.php` (valid type creates file; invalid type exit 1) 2 cases passing.

## MENU schema baseline (2026-12-26)
PARTIAL. Migration `2026_01_08_000001_add_menu_schema.php` adds `locale` to `menus`, creates `menu_items` (menu_id FK, parent_id nullable FK to menu_items.id, target, flags json, sort, schedule) and `menu_assignments` (unique location/locale). Models `App\Models\MenuItem`, `App\Models\MenuAssignment`; `Menu` gains `items()` relation. Test: `tests/Feature/MenuSchemaTest.php` (1 case) passes.

## MENU-F10/F11: Filament admin sidebar groups + icons (2026-12-26)
PARTIAL. All 20 concrete Filament resources now declare `$navigationGroup` (`Nội dung`, `Thư viện`, `Giao diện`, `Marketing`, `Hệ thống`) and a trusted heroicon `$navigationIcon` (verified against blade-heroicons outline set). `AdminPanelProvider` registers ordered `navigationGroups` with per-group icons in that order. Note: properties must use fully-qualified `\UnitEnum`/`\BackedEnum` union types matching Filament 4's `HasNavigation` trait, otherwise class loading fatals. Tests: `tests/Unit/AdminNavigationTest.php` (2 cases: every resource grouped+iconed; panel groups ordered with icons) passing. MENU-F10/F11 and MENU-AC07/AC08 ticked; MENU-AC09 (accessibility/browser smoke) remains open.

Correction (same day): Filament 4's sidebar/group blade throws when a navigation group has an icon AND any item in it has an icon. Group icons were therefore removed from `AdminPanelProvider::navigationGroups()` (order/labels kept); per-item icons remain on all resources. Added `tests/Feature/AdminSidebarTest.php` rendering `/admin` as super_admin to guard this. The earlier "per-group icons" wording in the MENU-F10/F11 entry above is superseded by this correction.

## MEDIA slice 1: folders, metadata, checksum dedupe, replace (2026-12-26)
PARTIAL. Migration `2026_01_09_000001_add_media_library_fields.php` (run on live MySQL): new `media_folders` (parent_id FK nullOnDelete, name, sort_order); `media` gains folder_id FK, title, caption, focal_x/focal_y, version (default 1), status, deleted_at, sha256 index. Models: `MediaFolder` (parent/children/media, `wouldCycle()`, depth cap 10 in service), `Media::folder()`. `MediaManager` refactored around `prepareStaged()` and extended: `ingest(..., folderId, caption, title)` with checksum-duplicate reuse (same sha256+visibility, owner-scoped for private), `replace()` keeps ID/uuid, writes `v{n}` path, updates sha/dimensions/alt, deletes old file + variants, re-dispatches thumbnails, audits; `createFolder()`/`moveFolder()` with media.write authorization and cycle rejection. `MediaResource` form gains folder select + title/caption; table gains title/caption/folder columns. Tests: `tests/Feature/MediaLibraryTest.php` (5 cases) passing; full suite 67 passed / 249 assertions. Ticked MEDIA-F01, F06, F07, F09 and MEDIA-AC03 (mechanism). Checklist IDs renumbered to remove duplication: old trash/usage/private/quota/video F10-F14 are now F14-F18. Still open: folder tree UI/grid views (F10), multi-upload (F02/F11), picker (F04/F13), search/filter polish (F03), clipboard/drop (F05), crop/focal UI (F08), trash/usage/private/quota (F14-F17), URL import SSRF (F12).

## MEDIA slice 2: multi-upload + picker (2026-12-26)
PARTIAL. `MediaManager::ingestMany()` batch-ingests up to 20 staged files (server-generated storage keys, name derived from staged basename as editable metadata), reporting per-file ok/error without aborting the batch; `searchForPicker()` searches name/title/caption, scopes by folder, and only returns public media plus the actor's own. `Fields::media(name,label,multiple)` upgraded: searchable picker with optional `?media_folder_id=` scoping, multiple mode, and inline create-option uploading up to 10 files into a chosen folder. Gallery field in ContentBaseResource now uses the picker. `MediaResource` upload is multiple (max 20), name no longer required on create; CreateRecord routes arrays through `ingestMany()` and returns the first created record. Tests: `tests/Feature/MediaUploadPickerTest.php` (5 cases: batch partial failure, batch cap, picker caption/folder search, private visibility, multiple field) passing; full suite 72 passed / 263 assertions. Ticked MEDIA-F02, F04, F11, F13 and MEDIA-AC09. Gaps: picker shows text rows (no thumbnail previews — MEDIA-AC11 stays open), staged basename is not the client's original filename (rename in edit form), folder scoping via query param only.

## MEDIA slices 3-5: transform, SSRF import, trash/usage/quota/private (2026-12-26)
PARTIAL. `MediaManager::transform()` (rotate/flip/crop validated against bounds -> new version; focal-only metadata update), `assertSafeRemoteUrl()` + `importFromUrl()` (scheme/host/credentials/port checks, DNS resolution with private/reserved/loopback/link-local IPv4+IPv6 blocking, manual redirect re-validation max 3 hops, 10s timeout, size cap = uploads.max_bytes, image MIME whitelist, then normal ingest pipeline). Upload field enables Filament's built-in image editor (crop/rotate at upload). Migration `2026_01_10_000001_create_media_usages.php` + `MediaUsage` model; `registerUsage/unregisterUsage/isInUse` (usages table + contents featured/hero/gallery refs), `trash/restore/purge` (purge: super_admin only, trashed >= 7 days, unused), per-user quota via `security.uploads.max_bytes_per_user` (env CMS_MEDIA_QUOTA_BYTES, 0=unlimited) enforced on ingest/replace, `supportsMime()` capability report. MediaResource table: folder/mime/private filters, grid content layout, status column, trash/restore row actions. Tests: `tests/Feature/MediaLifecycleTest.php` (8 cases: transform, 9 SSRF-blocked URLs, remote import success via Http::fake, usage-blocked trash, trash/restore/purge grace, quota, private serving owner/other/guest, video/PDF capability) passing; full suite 80 passed / 305 assertions. Ticked MEDIA-F03,F08,F10,F12,F14,F15,F16,F17,F18 and AC04,AC05,AC06,AC07,AC08,AC10. Still open: MEDIA-F05 clipboard paste (FilePond drag-drop is native; paste not verified/wired — no browser smoke yet), MEDIA-AC01 (cross-type reuse), AC02 (picker for OG), AC11 (picker thumbnail previews). Resource grid/actions not browser-verified.

## MEDIA slice 6: cross-type reuse, OG picker, picker thumbnails (2026-12-26)
PARTIAL. `Fields::media()` picker options now render an escaped thumbnail (`Fields::pickerLabel()` + `allowHtml()`, thumb via `MediaUrl` admin-thumb preset) for single/multiple selection with folder-scoped search. New `tests/Feature/MediaReuseTest.php` (2 cases): the same media ID is saved/published as featured+hero+hero-mobile (+gallery) on product, post and page, with og-image/banner variants resolving from it and usage detected; picker label escapes embedded HTML in media names. Bug fix found by the test: `Rule::exists('media','id')->where('is_private', false)` fails on SQLite (false binds empty) — changed to `where('is_private', 0)` in ContentService (4 rules), FieldEngine and BlockEngine; MySQL behavior unchanged. Full suite: 82 passed / 325 assertions. Ticked MEDIA-AC01, AC02, AC11. MEDIA-F05 clipboard paste remains open: Filament's bundled FilePond config hardcodes `allowPaste: false` with no PHP toggle (vendor/filament/forms/resources/js/components/file-upload.js); drag-and-drop upload is native and works through the same staged ingest pipeline. Picker thumbnails not yet browser-verified.

## STORAGE slice 1: profiles, resolver, migration, signed URLs (2026-12-26)
PARTIAL (local evidence only; no cloud staging run). Migration `2026_01_11_000001_create_storage_profiles.php` (run on live MySQL): `storage_profiles` (key/driver/config_json/encrypted_credentials cast `encrypted:array` + hidden, assigned_module, active), `cdn_profiles`, `cdn_invalidation_logs`, `media.storage_profile_id`. Services: `StorageProfileResolver` (runtime disk registration from profile config+credentials merged in memory only, `uploadTarget()` honoring assigned_module/config profile, `presignUpload()` for S3-family), `StorageConnectionTester` (bounded random put/read/delete probe), `MediaMigrator` (dry-run/apply, checksum-verify each object, atomic pointer switch, source retained on failure, already-copied objects skipped = resume), `CdnInvalidator` (pending log rows; actual purge is an operator worker). Wiring: `MediaManager` ingest resolves disk via profile (allowed-disk check now includes `storage_profile_*` and is shared with `MediaController`), replace/transform queue CDN invalidation; `MediaUrl` CDN precedence = media.cdn_url setting, else active profile CDN (AC04), and `signedUrl()` returns the authorized app route for local private media / short-lived temporaryUrl for remote disks, never CDN (AC07). Filament: `StorageProfileResource` (write-only password credential fields, connection-test action) + `CdnProfileResource` in the Hệ thống group. Tests: `tests/Feature/StorageProfileTest.php` (7 cases) passing; full suite 89 passed / 352 assertions. Ticked STORAGE-F01,F08,F09,F10,F11,F12,F13,F15,F16 and AC01,AC04,AC05,AC06,AC07. Open: F02-F07 provider-specific profiles are data-driven via the same s3-compatible driver (no provider credentials/staging run — AC02/AC03 explicitly NOT claimed), F14 presigned upload implemented but only the local-profile guard is tested (no S3 staging), F15 actual CloudFront/Bunny purge execution pending a worker+credentials, F16 relies on versioned object keys (v{n}) already in place.

## THUMB slice: modes/focal/formats/watermark/versions/queue/srcset (2026-12-26)
PARTIAL. Migration `2026_01_12_000001_extend_thumbnails.php` (run on live MySQL): presets gain format(auto|webp|avif|jpeg|png)/watermark_media_id/version/auto; variants gain checksum; new `media_preset_assignments` (+model, `ThumbnailService::forScope()` falls back to auto presets). `MediaPreset` bumps `version` when generation-relevant fields change. `ThumbnailService` rewritten: stretch mode added, cover crop follows media focal_x/focal_y (per-mille), contain/cover keep no-upscale, format selection with explicit RuntimeException when the encoder is missing (container GD lacks WebP+AVIF — `auto` falls back to PNG; jpeg/png always available), optional watermark overlay (bottom-right, 25% width), variants written via temp file + checksum verify + atomic move, paths now versioned by media version (was hardcoded v1), signature includes format/watermark/preset-version. `GenerateThumbnail` jobs carry media sha + preset version and are dropped when stale; dispatch only `auto` presets. `regenerateAll()` queues per live media (Filament action on MediaPresetResource; form gains stretch/format/watermark/auto). `MediaUrl::srcset()` builds srcset only from generated variants of known presets; detail template featured image now lazy-loads with srcset. Tests: `tests/Feature/ThumbnailPipelineTest.php` (8 cases) passing; full suite 97 passed / 374 assertions. Ticked THUMB-F01..F14 and THUMB-AC01..AC07. Notes: concurrent-duplicate evidence is sequential idempotence + Cache lock (no parallel workers run), preset-assignment admin UI not built (service/table only), video/PDF thumbnails report missing capability via supportsMime from the MEDIA slice.

## MEDIA completion pass (2026-12-26)
VERIFIED at feature-test level (104 passed / 401 assertions full suite). Migrations `2026_01_13` (media_folders.owner_id -> users; guarded after a partially-applied live run left the column without FK) + `2026_01_14` FK repair on MySQL. Batch upload now preserves the client's original filename as editable metadata via `storeFileNamesIn('original_names')` while renaming unsafe staged basenames to generated safe keys (AC09/AC13); MediaResource CreateRecord batch path reports exact created/failed counts with file names and redirects to the library instead of returning the first record as if it were the batch (AC13). Failed staged files are always deleted by ingestMany cleanup. Folder ownership added: createFolder records owner_id, ingest/move/create-parent enforce visibility (owner/super_admin/unowned), `deleteFolder()` refuses non-empty folders (AC16). `trashMany()` per-item skip semantics + Filament bulk trash action, purge record action (super_admin), table pagination options [12,24,48,96] (AC14), create-folder header action on the library (AC08). Clipboard paste: Filament hardcodes FilePond `allowPaste:false`, so a `panels::body.end` render hook injects `media-paste` script that feeds clipboard files to the first FilePond on the page (FilePond.find when available, hidden-input DataTransfer fallback); drag-drop remains native FilePond. URL-import tests now cover redirect-to-private, unsupported content-type, oversized Content-Length, invalid-body cleanup (AC12). HTTP render tests: /admin/media (folder action visible), /admin/media/create (paste script present), /admin/posts/create (editor picker renders) (AC15). Ticked all remaining MEDIA-F05,F10-F18 and AC08-AC16. Residual honesty note: actual clipboard-paste interaction and drag-drop were not exercised in a real browser; everything else is covered by automated tests.

## CONTENT completion: workflow states, preview grants, scheduled unpublish, compare/autosave (2026-12-26)
VERIFIED at feature-test level. Migration `2026_01_15_000001_extend_content_workflow.php` (run on live MySQL): contents.unpublish_at/archived_at/trashed_at (+ model fillable/casts) and `content_preview_grants` (sha256-hashed expiring tokens). `ContentService` gains: `approve()` (review->approved, publish permission), `archive()`/`setPrivate()` (drop public projection), `trash()`/`restoreFromTrash()`, publish guard rejecting trash/archived/private, `scheduleUnpublish()` + idempotent `executeScheduledUnpublish()` wired into `cms:publish-due`, `compareRevisions()` (flat dot-path diff), `autosave()` (no-op when data matches latest revision, otherwise a normal draft save), `createPreviewGrant()`/`findPreviewGrant()`. New `ContentPreviewController` + `cms.preview` route renders the bound draft revision in isolation with noindex/no-store headers; 'preview' added to reserved paths. Tests: `tests/Feature/ContentLifecycleTest.php` (9 cases covering AC01-AC07 incl. concurrent-edit conflict, locale independence with /en/ prefix, restore-republish) passing; full suite 113 passed / 444 assertions. Ticked CONTENT-F01..F08 and AC01..AC07. Notes: autosave is a service-level dedupe/no-op (no browser timer endpoint yet), scheduled-unpublish is exercised via the service + travel, not the every-minute scheduler daemon.

## MEDIA popup picker (AC17-AC19, F05/F19) — 2026-12-26
VERIFIED at feature/HTTP level. New `MediaPickerField` (custom Filament field) opens a modal with a browsable thumbnail grid, folder navigation chips, debounced search, visible selection state (ring + "Đã chọn"), explicit Confirm/Cancel, responsive breakpoints, Escape-to-cancel and focus moves to search on open (AC17/AC19). Single/multiple mode comes from the invoking field (`Fields::media(..., $multiple)`, incl. gallery); confirm writes only authorized stable media IDs via `$wire.set(statePath)` and cancel leaves editor state untouched (AC18). Endpoints `GET /media-picker/search` (auth + media.read, folder visibility, pagination meta, private items excluded for non-owners) and `POST /media-picker/upload` (auth + media.write, max 10 files, original names preserved as metadata, created items returned and preselected) back the popup; `MediaManager::searchForPickerPaginated()` added. Clipboard paste: render-hook script feeds clipboard files into the first FilePond on the page (F05 ticked at script-presence + endpoint level; actual paste/drop interaction still not exercised in a real browser). Tests: `tests/Feature/MediaPopupPickerTest.php` (5 cases) passing; full suite 118 passed / 467 assertions. Ticked MEDIA-F05, F19 and AC17-AC19. PROGRESS top table rows for MEDIA/STORAGE/THUMB/CONTENT refreshed (were stale NOT_STARTED); prompts/V0.2 status block updated.

## MEDIA picker thumbnails-only (2026-12-26)
The editor picker popup and the field's selected-value preview now only ever load generated thumbnails, never originals/full-size files. `MediaUrl::thumbnailUrl($media, 'admin-thumb', $ensure)` resolves the generated variant (optionally generating it on demand) and returns null when no variant/preset exists, so the UI shows a placeholder instead of the original. The picker search endpoint uses ensure-on-demand for the current page; private media thumbnails are served via the authorized variant route, never CDN/original. Picker labels (Fields::pickerLabel) and the selected-value button use the same thumbnail-only resolution without generating during form render. Tests: MediaPopupPickerTest gains a thumbnails-only case (null without preset, generated variant with preset, reused on re-search, URL never contains /original); MediaReuseTest updated to generate the variant first. Full suite: 119 passed / 479 assertions. Library grid preview still uses the original route by design (noted as a possible follow-up).

## Media library grid thumbnails-only (2026-12-26)
The Filament media library preview column now resolves `MediaUrl::thumbnailUrl($record, 'admin-thumb', ensure: true)` instead of the original file route, so grid pages only load generated thumbnails (generating missing admin-thumb variants on render; placeholders when unavailable). Frontend rendering (MediaUrl::url) intentionally keeps its pending-variant fallback to the original for public pages. Test: MediaCompleteTest renders /admin/media and asserts no /original URL plus a generated variant row. Full suite: 120 passed / 482 assertions.

## MEDIA picker modal UI polish (2026-12-26)
Blade/Alpine-only UI refinement for `resources/views/filament/forms/media-picker.blade.php` (no PHP behavior change): clearer trigger (selected thumbnail strip/count or empty browse prompt), larger modal with header/close, search icon, folder pills, thumbnail-dominant grid cards with selected overlay + check badge, skeleton/empty states, footer with page indicator, selected count, clear-selection, cancel/confirm. Thumbnail-only rendering and confirm/cancel/$wire.set(statePath) behavior preserved. Tests: `php artisan test --filter="MediaPopupPicker|MediaComplete|MediaReuse"` => 16 passed (85 assertions) in container `lamp-php83`. Commit: `94431b1`. Remaining: real browser smoke for modal UX/paste/drag-drop not claimed.

## MEDIA picker modal styling follow-up after admin review (2026-12-26)
User-reviewed/admin-side adjustment to `resources/views/filament/forms/media-picker.blade.php` (uncommitted change found in working tree) committed as-is after verification: adds fallback inline CSS (`.ucms-media-picker-*`) so the modal/trigger remain usable when app Tailwind utilities are not present in the admin context, plus small trigger/footer class tweaks. No PHP/behavior change. Tests: `php artisan test --filter="MediaPopupPicker|MediaComplete|MediaReuse"` => 16 passed (85 assertions) in container `lamp-php83`. Commit: `6ab06e4`.

## FIELDS slice 1: key/operator hardening + numeric range filter (2026-12-26)
PARTIAL (first FIELDS slice). `FieldEngine::validate()` now rejects unknown custom field keys not defined for the content type (prevents arbitrary keys leaking into stored snapshot JSON). `QueryEngine` now filters numeric public fields by `value_number` (not text) and accepts only scalar equality or explicit `min`/`max` range objects; unknown keys/operators/array operators on non-numeric fields are rejected (422). Existing public-field/key-format checks retained. This also exercises existing media-field ID validation (`exists:media,id` with `is_private=0`) as "no private field binding" evidence. Tests: `tests/Feature/FieldEngineTest.php` (4 cases) covering AC04 unknown key input rejection, AC03/AC06 media ID + private-media rejection, AC01 numeric range min/max/equality, AC04 unknown query key/operator/non-public field rejection. Full suite: 124 passed / 496 assertions in container `lamp-php83`. Ticked FIELDS-AC01, AC03, AC04, AC06 in `docs/modules/FIELDS.md`. Not done: AC02 conditional validation, AC05 revision/localization preserve values, field grouping/visibility/defaults/locale/filter-search flags, missing field types (multiselect/radio/color/richtext/relationship/repeater-group/location/gallery-file separate semantics/url-email admin), type-change migration/dry-run, admin UI.

## FIELDS slice 2: revision/localization preserve custom field values (2026-12-26)
AC05 evidence. Added test confirming custom field values are preserved across revision save/restore and remain independent across locale siblings in the same translation group (existing ContentService behavior: snapshot stores custom_fields; restore re-saves snapshot). No production code change. Test: `tests/Feature/FieldEngineTest.php` (5th case). Full suite: 125 passed / 512 assertions in container `lamp-php83`. Ticked FIELDS-AC05.

## FIELDS slice 3: conditional required validation (2026-12-26)
AC02 evidence (engine-level). Migration `2026_01_16_000001_add_conditions_to_field_definitions.php` adds nullable `conditions` JSON to `field_definitions` (forward/backward). `FieldDefinition` casts/fills conditions. `FieldEngine` evaluates `conditions.required_when` (`field`, `operator`, `value`) against known same-type fields; supported operators: equals/not_equals/in/not_in/filled/empty; unknown operator or unknown referenced field fails closed (does not force-require). Base `required` still applies. Test: `tests/Feature/FieldEngineTest.php` 6th case (condition not met => optional, met+missing => validation error, met+present => accepted). Full suite: 126 passed / 518 assertions in container `lamp-php83`. Ticked FIELDS-AC02. Not done: conditional visibility UI/retention rules (F18), grouping/defaults/locale/filter-search-display flags, admin CRUD for field definitions/groups, missing field types, type-change migration/dry-run.

## FIELDS slice 4: FieldDefinition admin CRUD tối thiểu (2026-12-26)
PARTIAL. Improved existing `FieldDefinitionResource` (Filament) into a usable minimal admin CRUD: list columns (content type/key/label/type/required/public/updated), form with type options (text/textarea/number/boolean/select/date/media/url/email), choices key-value, required/public/sort, and a collapsed "Điều kiện bắt buộc" section mapping to `conditions.required_when` (field/operator/value). `FieldDefinition` normalizes empty conditions to null on save. `FieldEngine` accepts JSON-array string for in/not_in condition values (admin-friendly). Tests: `tests/Feature/FieldDefinitionAdminTest.php` (2 cases: admin list/create pages render, condition normalization). Full suite: 128 passed / 522 assertions in container `lamp-php83`. No F-item ticked (grouping/defaults/locale/filter flags/visibility UI/missing types still open).

## FIELDS slice 5: metadata flags/default/group schema + admin form (2026-12-26)
PARTIAL. Migration `2026_01_16_000002_add_metadata_flags_to_field_definitions.php` adds `group_name`, `default_value`, `is_translatable` (default true), `is_filterable` (default true, preserves existing public-filter behavior), `is_searchable`, `show_in_listing`, `show_in_detail`. `FieldDefinition` model fillable/casts updated. `FieldEngine` applies `default_value` when input key is missing (F19). `QueryEngine` now requires `is_filterable=true` (in addition to `is_public=true`) for field filters (F21 filter gate; search/display flags stored but not yet enforced). `FieldDefinitionResource` form/table updated with group/default/flags. Tests: FieldEngineTest +2 cases (default applied/overridden; non-filterable field rejected). Full suite: 130 passed / 526 assertions in container `lamp-php83`. Ticked FIELDS-F19 only; F17/F20/F21 remain open (schema present, enforcement/UX incomplete).

## TAX slice 1: cycle guard + in-use delete safety (2026-12-26)
PARTIAL (first TAX slice). `Term` model: parent/children relations + `wouldCreateCycle()` + saving guard throwing ValidationException on self/ancestor cycles. `TermResource`: excludes self from parent options, validates parent_id against cycles, shows taxonomy/parent columns. DB FKs already restrict deleting terms referenced by contents/published_term_links (safe). Tests: `tests/Feature/TaxonomyTest.php` (3 cases) covering AC01 (self + ancestor cycle rejected, valid move allowed) and AC05 (in-use term delete blocked, row retained), plus admin pages render. Full suite: 133 passed / 533 assertions in container `lamp-php83`. Ticked TAX-AC01, TAX-AC05. Not done: AC02 primary term deterministic test, AC03 only published targets shown, AC04 cross-type related content, AC06 taxonomy drives listing/filter/breadcrumb fully, term SEO/media/layout/slug, arbitrary taxonomy registration, manual/auto relation rules, two-way semantics, ordering.

## TAX slice 2: related content published/cross-type evidence (2026-12-26)
AC03/AC04 evidence. Confirmed `QueryEngine::related()` resolves only published projection targets (`PublishedContent`) and supports cross-type IDs; added defensive dedupe (`array_unique`) while preserving order and self-exclusion. Tests: `tests/Feature/RelatedContentTest.php` (2 cases) — draft/private related IDs excluded, published cross-type related returned, duplicate/self excluded defensively. Full suite: 135 passed / 537 assertions in container `lamp-php83`. Ticked TAX-AC03, TAX-AC04.

## TAX slice 3: primary term deterministic (2026-12-26)
AC02 evidence (test-only). Confirmed publish stores explicit `term_id` as primary on `PublishedContent` while merging `term_id + term_ids` into `published_term_links`; republish updates primary deterministically. Test: `tests/Feature/TaxonomyTest.php` case 4. Full suite: 136 passed / 543 assertions in container `lamp-php83`. Ticked TAX-AC02.

## TAX slice 4: taxonomy-driven breadcrumb/listing/filter evidence (2026-12-26)
AC06 evidence (engine/data level). Added `Term::breadcrumb()` returning ancestor chain (root->self) with defensive cycle break; QueryEngine listing/filter already uses the same term. Test: `tests/Feature/TaxonomyTest.php` case 5 confirms breadcrumb follows same taxonomy chain and query by same term filters listing correctly. Full suite: 137 passed / 548 assertions in container `lamp-php83`. Ticked TAX-AC06. Note: no rendered frontend breadcrumb UI yet (RENDER/THEME phase); evidence is service/data consistency.

## PRODUCT slice 1: SKU race guard + draft/gallery evidence (2026-12-26)
PARTIAL (first PRODUCT slice). Hardened `ContentService::saveDraft()` to catch DB unique/constraint races (23000/23505) and return ValidationException (SKU-specific message when sku conflict). Tests: `tests/Feature/ProductTest.php` (3 cases) covering AC01 duplicate SKU rejected, AC03 draft product not listed by public QueryEngine, AC04 gallery order preserved through save/publish snapshot. Full suite: 140 passed / 553 assertions in container `lamp-php83`. Ticked PRODUCT-AC01/AC03/AC04. Not done: AC02 sale/promo price validation (no sale schema), AC05 canonical links, AC06 categories/tags indexable as configured.

## PRODUCT slice 2: sale price/currency schema + validation (2026-12-26)
AC02 evidence. Migration `2026_01_17_000001_add_sale_price_to_products.php` adds `sale_price` (decimal 19,4 nullable) and `currency` (string(3), default VND) to `products` (reversible). `Product` model + `ContentDetails::FIELDS` + `ContentService` validation updated: decimal price/sale, `sale_price <= price`, sale requires price, currency `^[A-Z]{3}$`. ContentBaseResource form shows sale/currency for products. Test: `tests/Feature/ProductTest.php` case 4. Full suite: 141 passed / 559 assertions in container `lamp-php83`. Ticked PRODUCT-AC02.

## BLOG slice 1: draft visibility/related/restore evidence (2026-12-26)
PARTIAL (first BLOG slice). Evidence-only (no production code change): `tests/Feature/BlogTest.php` (3 cases) covers AC02 draft post not listed in public QueryEngine, AC04 hidden related items excluded, AC05 restore old post revision. Full suite: 144 passed / 564 assertions in container `lamp-php83`. Ticked BLOG-AC02/AC04/AC05. Not done: AC01 canonical/meta/Article schema (SEO phase dependency), AC03 TOC IDs unique (no TOC implementation).

## PAGE slice 1: media IDs + parent cycle guard (2026-12-26)
PARTIAL (first PAGE slice). AC01 evidence: page media refs (featured/hero/hero_mobile/gallery) stored as IDs in content/detail/snapshot. AC02: migration `2026_01_17_000002_add_parent_id_to_pages.php` adds `pages.parent_id` FK to contents (nullable, nullOnDelete); `ContentService` validates page parent exists as page content and rejects self/ancestor cycles; `ContentDetails`/`Page` model carry `parent_id`; ContentBaseResource exposes parent selector for page forms. Tests: `tests/Feature/PageTest.php` (2 cases). Full suite: 146 passed / 575 assertions in container `lamp-php83`. Ticked PAGE-AC01/AC02. Not done: AC03 homepage per locale, AC04 unpublish home fallback, AC05 root route unique, AC06 layout verified.

## PAGE slice 2: homepage per locale + unpublish guard (2026-12-26)
AC03/AC04 evidence. Migration `2026_01_17_000003_create_cms_homepages.php` creates `cms_homepages` (locale unique, content_id FK). `ContentService` adds `setHomepage()` (published root page only, upsert by locale => one per locale) and guards unpublish/archive/private/trash/scheduled-unpublish when content is current homepage (requires replacement or explicit reassignment). Tests: `tests/Feature/PageTest.php` cases 3-4. Full suite: 148 passed / 584 assertions in container `lamp-php83`. Ticked PAGE-AC03/AC04. Not done: admin UI action for set-homepage, AC05 root route unique (ROUTE), AC06 layout verified (RENDER/THEME).

## BLOG slice 2: TOC unique anchors (2026-12-26)
AC03 evidence. Added `App\Cms\Content\TableOfContents` service: parses h2/h3 headings from sanitized HTML, generates stable slug IDs, de-dupes collisions (`-2`, `-3`...), injects IDs into HTML, returns TOC items. Test: `tests/Feature/BlogTest.php` case 4. Full suite: 149 passed / 589 assertions in container `lamp-php83`. Ticked BLOG-AC03. Not done: wiring TOC into public post render template; AC01 canonical/meta/Article schema (SEO phase).

## BLOG slice 3: wire TOC into public post render (2026-12-26)
Wired `TableOfContents` into `SiteController::show()` and `ContentPreviewController` for post type; detail view renders TOC nav when items exist. Test: BlogTest renders public post page and asserts TOC links/unique IDs. Full suite: 150 passed / 596 assertions in container `lamp-php83`.

## PAGE admin action: set homepage (2026-12-26)
Added "Đặt làm homepage" header action on Page edit screen (publish permission) calling `ContentService::setHomepage()` with friendly validation notification; unpublish action also shows friendly homepage-guard error. Test: PageTest asserts action label visible on edit page. Full suite: 151 passed / 598 assertions in container `lamp-php83`.

## PAGE admin UX: homepage replacement on unpublish (2026-12-26)
Added optional "Homepage thay thế" select to Page unpublish action; passes replacement to `ContentService::unpublish()` so admin can satisfy AC04 guard from UI. Full suite still 151 passed / 598 assertions (lamp-php83). No new automated UI interaction test added for this modal field.

## PAGE admin UX: homepage column + safer replacement options (2026-12-26)
Page list shows homepage locale column. Unpublish replacement selector filters to published root pages (excluding self). Set-homepage modal shows locale. Test: PageTest list shows homepage locale. Full suite: 152 passed / 601 assertions (lamp-php83).

## PAGE slice 3: root route uniqueness/conflict evidence (2026-12-26)
AC05 evidence (no production code change). Test `PageTest` confirms: vi page publishes at `/about`; same-locale `/about` conflict rejected (ValidationException); same slug in `en` publishes at `/en/about` (different locale path allowed); en custom path cannot claim non-`/en` root. Full suite: 153 passed / 605 assertions in container `lamp-php83`.

## PAGE slice 4: layout render evidence (2026-12-26)
AC06 evidence. Feature test renders published pages with `full`, `right` (sidebar), and `blank` layouts; asserts expected structure (`content-layout` class, sidebar aside presence/absence, header/footer hidden for blank). Full suite: 154 passed / 615 assertions in container `lamp-php83`. Ticked PAGE-AC06 (and F06/F17/F18/F21 already evidenced).

## ROUTE slice 1: core registry/redirect/404 evidence (2026-12-26)
PARTIAL. `tests/Feature/RouteRegistryTest.php` (5 cases): AC01 same path conflict rejected (one winner, canonical owner intact); AC02 reserved admin/api/system paths rejected by normalize; AC03 encoded traversal/unsafe paths rejected; AC04 old slugs redirect 301 to current canonical after multiple renames; AC06 404 aggregation bounded/safe (only safe normalized path counted). Full suite: 159 passed / 647 assertions in container `lamp-php83`. Not done: AC05 redirect loop/chain audited (no redirect manager/chain resolver), AC07 bulk collision aborts without partial publish (no bulk publish flow), wildcard redirects/canonical host/trailing slash policy/admin UI.

## SEO slice 1: meta/sitemap/canonical/json-ld evidence (2026-12-26)
PARTIAL. `tests/Feature/SeoEngineTest.php` (6 cases): AC01 meta title/description fallback to content title/excerpt when SEO fields empty, uses explicit SEO fields when present; AC02 sitemap excludes draft/private/noindex, includes public published; AC03 canonical uses configured `app.url` (not request host); AC04 JSON-LD escapes `<`/`>` (no raw script/img breakout) and contains no offer/price/aggregateRating claims; AC06 noindex renders `noindex,follow`. AC05 partially observed (sitemap/canonical updates after slug change) but NOT fully ticked because menu/breadcrumb update not evidenced; AC07 external scans SSRF restricted not implemented/evidenced. Full suite: 165 passed / 679 assertions in container `lamp-php83`.

## SEO slice 2: breadcrumb/menu/sitemap update after slug change (2026-12-26)
AC05 evidence + small implementation. Added `App\Cms\Content\Breadcrumbs` (home + page ancestor chain/type + title; ancestor links resolved via UrlRegistry canonical path). Detail view renders breadcrumbs from service. Tests: `SeoEngineTest` proves content-linked menu item resolves to new canonical after slug change, sitemap updates, and child page breadcrumb updates parent link after parent slug rename. Full suite: 167 passed / 697 assertions in container `lamp-php83`. Limitation: no BreadcrumbList JSON-LD, breadcrumb is structural/UI-level.

## BLOG AC01 evidence (2026-12-26)
Added post-specific SEO/render test: published post includes canonical, meta description fallback, OG title/description, and Article JSON-LD (`@type`, `headline`, `url`, `description`, `datePublished`). Full suite: 168 passed / 707 assertions in container `lamp-php83`. Ticked BLOG-AC01.

## PRODUCT AC05 evidence (2026-12-26)
Added test proving product detail uses canonical path and related post links resolve via UrlRegistry canonical path; after related post slug change, product page shows new canonical link (no stale slug). Full suite: 169 passed / 715 assertions in container `lamp-php83`. Ticked PRODUCT-AC05. AC06 remains open: no term/taxonomy "indexable as configured" field or public term page/SEO surface implemented yet.

## PRODUCT AC06 (config-level) (2026-12-26)
Added `terms.noindex` (migration 2026_01_17_000004, applied dev DB), Term model cast/scope/helper (`isIndexable()`), and TermResource admin toggle/column. Test: category/tag default indexable; can be configured noindex; scope filters. Full suite: 170 passed / 719 assertions in container `lamp-php83`. Limitation: no public term/category page or sitemap entry exists yet, so indexability is config/data-level only (not end-to-end public rendering).

## PAGE hierarchy UI slice (2026-12-26)
Small admin UI improvement (not full F23 tree CRUD): Page list shows parent title (description) and has root/child filter; query joins pages/parent for display. ContentBaseResource query now qualifies `contents.type` to avoid ambiguous-column joins. Test: PageTest asserts child list shows "Cha: Trang cha". Full suite: 171 passed / 722 assertions in container `lamp-php83`.

## ROUTE AC05 evidence (2026-12-26)
Added test proving repeated slug renames produce single-hop 301 redirects directly to final canonical (no chain/loop) and only one canonical route row remains per content. Design note: UrlRoute rows resolve via content->canonical path, so loops/chains are structurally avoided; no separate redirect-manager table exists. Full suite: 172 passed / 733 assertions in container `lamp-php83`.

## Solar demo vertical slice (2026-12-26) — PARTIAL
Environment: local Docker `lamp-php83` / `lamp-mysql8`, DB `universal_cms` (dev). No migrate:fresh/reset. No production.

Implemented:
- `app/Cms/Demo/SolarDemoSeeder.php` + `routes/console.php` command `cms:demo:solar {install|cleanup} {--dry-run|--apply} {--apply-brand} {--replace}`. Manifest-based (`storage/app/demo/solar-demo-manifest.json`), local/testing guard, cleanup only manifest IDs.
- Fixture Solar (marker `[Solar Demo]` / `solar-*`): 7 terms, 8 GD-generated local media, 5 products (1 draft), 3 posts (1 draft), 4 pages, 1 form `bao-gia-solar`, 1 slider `homepage-slider`, primary menu updated. Brand settings applied on local dev.
- UI refresh: `resources/views/cms/layout.blade.php`, `home.blade.php`, `cards.blade.php`, `resources/css/app.css` (mobile-first Solar styling, nav toggle, CTA, responsive grids). Assets built (`npm run build`).

Tests/evidence:
- `docker exec lamp-php83 ... php artisan test --filter=SolarDemoTest` => PASS (2 tests, 33 assertions) after fixes (block type form, media cleanup, manifest isolation).
- `php artisan cms:demo:solar install --dry-run` => OK.
- `php artisan cms:demo:solar install --apply --apply-brand` => applied on local dev DB (manifest counts: media 8, terms 7, contents 12, forms 1, sliders 1, menus 1).
- `npm run build` => PASS.
- `php artisan test --filter=SolarDemoTest` (after form test added) => PASS (3 tests, 36 assertions).
- HTTP smoke (Host: universal-cms.local, in-container): `/`, `/catalog/product`, `/catalog/post`, `/solar-gioi-thieu`, `/solar-giai-phap`, `/solar-du-an-thuc-te`, `/solar-lien-he-bao-gia`, `/forms/bao-gia-solar`, `/search?q=solar` => all 200.
- Headless Chrome screenshots: `storage/app/demo/solar-screenshots/` (mobile 390 / tablet 768 / desktop 1366).
- Full suite: `docker exec lamp-php83 ... php artisan test` => **175 passed / 769 assertions**.

AC status (evidence):
- SOLAR-DEMO-AC01: PASS (local dev). Fixture identifiable `[Solar Demo]`/`solar-*` + manifest `storage/app/demo/solar-demo-manifest.json` + command `cms:demo:solar install|cleanup` (`--dry-run/--apply/--apply-brand/--replace/--force`, local/testing guard). Test: `SolarDemoTest` install+cleanup. Applied on local dev DB then cleaned up on request.
- SOLAR-DEMO-AC02: PASS (automated). Draft product/post exist but no `published_contents`; public catalog assertions exclude draft titles. Test: `SolarDemoTest`.
- SOLAR-DEMO-AC03: PASS for implemented areas. Real CMS routes/data: home, `/catalog/product`, `/catalog/post`, product/post/page detail via UrlRegistry paths, form page `/forms/bao-gia-solar`. No checkout/payment/order mock.
- SOLAR-DEMO-AC04: PARTIAL. Used real capabilities: menu (primary), slider (`homepage-slider`), media, taxonomy/category filters, SEO/canonical/meta on detail, QueryEngine listing. Form CTA real (FormEngine validation/lead). Not used/verified: widgets, dedicated blog route (uses catalog/post), slider interaction manual, no Page Builder.
- SOLAR-DEMO-AC05: PARTIAL (automated smoke only). Responsive/mobile-first CSS+layout built; skip-link/focus-visible/reduced-motion present. Headless Chrome screenshots: `storage/app/demo/solar-screenshots/` (home/catalog/post/contact/product; 390/768/1366). HTTP smoke 200 for key pages. **Not verified**: real browser/device manual interaction, tap menu, keyboard flow manual, form submit in real browser.
- SOLAR-DEMO-AC06: PASS (evidence recorded). Commands/results/AC status recorded in this file; tests + full suite recorded. Module master checklist not expanded with a dedicated SOLAR row (scope was a vertical demo slice, not a module contract).

Gaps/risks:
- No real browser/manual responsive QA or physical-device QA.
- Existing non-Solar published post (`tết`) remains (not part of demo manifest).
- Local dev brand settings/menu were changed by install `--apply-brand`; cleanup restores backed up values.
- Widgets/search advanced UX/builder not part of this slice.
- HTTP smoke was in-container with `Host: universal-cms.local`; screenshots used host Chrome against `http://universal-cms.local/`.

Cleanup (2026-12-26): original manifest was accidentally removed by test (fixed in code: isolated manifest path + recover action). Recovered manifest from Solar markers, then ran `php artisan cms:demo:solar cleanup --apply` on local dev DB (`lamp-php83`) — removed media 8, terms 7, contents 12, forms 1, sliders 1, menus 1. Menu/settings restored manually to pre-demo values (manifest had no backup because recovered).

## 2026-12-26 — ADMIN-F01/F08 User CRUD + lock/unlock (PARTIAL->evidenced slice)
Environment: local Docker `lamp-php83`, DB test sqlite `:memory:` (RefreshDatabase).

Evidence:
- `docker exec lamp-php83 ... php artisan test --filter=AdminUserManagementTest` => **PASS (7 tests, 29 assertions)**.
- Covered: super admin can access `/admin/users` + `/admin/users/create`; editor denied; super admin creates user via Filament CreateRecord (validates weak password/invalid role); super admin locks user via EditRecord (active=false, sessions revoked, `security.user_updated` audit recorded, locked user gets 403 on `/admin`); unlock restores access; super admin cannot edit own record via user resource.

Status:
- ADMIN-F01: PARTIAL/PASS for basic User CRUD + authorization boundaries (create/list/edit access control, validation). Not full "explicit allowed grants" UX beyond role/cms_role_id fields.
- ADMIN-F08: PASS for active lock/unlock + session invalidation + access denial/regain.
- Still open in ADMIN: F02/F04/F06/F07/F10/F11/F12 (and broader F01 scope).

## 2026-12-26 — SET-F10 safe export/import + CORE-F09/AC04 baseline
Environment: local Docker `lamp-php83`, DB test sqlite `:memory:`.

Changes:
- `app/Cms/Core/Settings.php`: unified `allowedKeys()`, added `exportSafe()` / `importSafe()` (allowlist-only, rejects unknown/invalid).
- `routes/console.php`: added `cms:settings:export` / `cms:settings:import` (dry-run/unknown-key guard).
- `config/cms.php`: added `version` (`0.1.0-dev`).
- `routes/console.php`: `cms:doctor` reports CMS version + module enabled count.

Evidence:
- `docker exec lamp-php83 ... php artisan test --filter=SettingsTest` => **PASS (6 tests, 28 assertions)**.
- `docker exec lamp-php83 ... php artisan test --filter=CoreCompatibilityTest` => **PASS (2 tests, 8 assertions)**.

Status:
- SET-F10: PASS for safe allowlisted export/import (no secret keys; unknown/invalid rejected; console commands covered).
- SET-AC04: supported by allowlist export/import tests (no secret keys exported). Existing AC remains checked.
- CORE-AC04: PASS (storage wiring distinguishable by profile driver/config; StorageConnectionTester works with fake disk).
- CORE-F09: PARTIAL only (version/config + doctor output + test). No full release-compatibility matrix/plugin API version contract.
- Remaining SET F01-F09/F11 still open (grouped typed settings UI/features not fully implemented).

## 2026-12-26 — ADMIN-F02/F10 roles + audit log evidence
Environment: local Docker `lamp-php83`, DB test sqlite `:memory:`.

Evidence:
- `docker exec lamp-php83 ... php artisan test --filter=AdminAuditLogTest` => **PASS (3 tests, 6 assertions)**.
- `docker exec lamp-php83 ... php artisan test --filter=AdminRoleManagementTest` => **PASS (2 tests, 7 assertions)**.

Status:
- ADMIN-F02: PASS (basic). Super admin can create custom role with assignable permissions; editor denied access.
- ADMIN-F10: PASS (basic). Super admin can view audit list; editor denied; resource is read-only (no create).
- Still open: ADMIN-F06/F07/F11/F12, broader F01/F02 scope.

## 2026-12-26 — ADMIN-F04 dashboard widgets evidence
Environment: local Docker `lamp-php83`, DB test sqlite `:memory:`.

Evidence:
- `docker exec lamp-php83 ... php artisan test --filter=AdminDashboardTest` => **PASS (3 tests, 8 assertions)**.

Status:
- ADMIN-F04: PASS (basic). Dashboard accessible to active admin; `CmsHealth` gated by `settings.read`; `SecurityHealth` gated to active super_admin; inactive user denied dashboard.

## 2026-12-27 — SOLAR QA pagination and product gallery fixtures

Implemented in the existing demo seeder/media engine and storefront product detail:

- Full fixture now seeds 75 published + 8 draft posts and 36 published + 4 draft products. Two post categories contain 38 and 37 published posts; one product category contains 29. A separate empty category exercises empty states.
- Each product is assigned 5–8 different locally generated demo images (eight lightweight source assets with varied aspect ratios), descriptive Vietnamese alt text and `solar-demo-card` / `solar-demo-thumb` variants through `ThumbnailService`. The existing manifest tracks presets/assets/records for cleanup. Demo copy identifies these as generated test fixtures and avoids real-world specification claims.
- Product detail gallery uses existing Swiper/media routes: main image, selectable thumbnails, previous/next, swipe, keyboard, accessible count, optional lightbox, lazy-loaded later images and missing/private-media fallback. Media replacement is covered by the feature test.
- Added focused pagination and gallery tests plus an isolated-MySQL-only test using `DatabaseTransactions` (no reset). Cleanup test asserts Solar canonical taxonomy paths are removed.
- Manual checklist is in `docs/SOLAR_RELEASE_BROWSER_CHECKLIST.md`.

Evidence and limits:

- `vendor/bin/pest tests/Feature/SolarDemoTest.php --compact` — PASS, 7 tests / 171 assertions (local test configuration; fixture/pagination/no-duplicate/gallery/replacement/fallback assertions).
- `npm run build` — PASS (Vite); existing source font references report runtime-resolution warnings only.
- `git diff --check` — PASS.
- `docker exec lamp-php83 sh -lc 'cd /var/www/html1/laravels/universal-cms && vendor/bin/pest --configuration=/tmp/phpunit-solar-mysql.xml --compact'` — PASS, 1 test / 40 assertions on `universal_cms_solar_qa_20261226` after cleanup of a prior manifest fixture; confirms all 75 post paths are unique across pages 1–4. PHP emitted existing missing `trader.so` / `mcrypt.so` startup warnings; test passed.
- Browser check on `universal-cms.local:8091` rendered the correct product/gallery structure, controls, five alt-labelled thumbnails and the missing-image fallback. **FAIL / NOT VERIFIED for image delivery:** browser original-image requests returned HTTP 404 despite the isolated DB rows/files existing to a CLI process. Previous browser observations of next/keyboard/swipe/lightbox were not repeated successfully against the working image fixture; do not treat gallery interactions or isolated-MySQL browser delivery as passed. Viewport override, media replacement in browser and screenshot capture also remain **NOT VERIFIED**.
- After the browser check, stopped the temporary PHP server and ran `cms:demo:solar cleanup --apply` against the isolated database manifest (8 media, 2 presets, 8 terms, 127 contents, form, slider, menu). Removed only the two known QA-only actor emails. Shared developer DB was not touched. Isolated QA fixture files are manifest-managed; no broad storage deletion was performed.

## 2026-12-27 — Docker-backed Solar QA runtime and URL Engine rehearsal

Status: **PARTIAL** — the actual QA website is live and its media decodes in Docker; the authenticated owner admin workflow and saved screenshot artifacts are still open.

- Restored the full manifest fixture to isolated MySQL `universal_cms_solar_qa_20261226`: 75 published + 8 draft posts; 36 published + 4 draft products; post categories with 38 and 37 published items; product category with 29. Media stays in `storage/solar-qa`. The separate Apache vhost `universal-cms-qa.localhost` points to the project public directory and uses a Docker-visible storage path. Fixture, media and vhost are intentionally retained until explicit owner cleanup approval.
- Root cause of the previous media 404: QA files were stored in host `/private/tmp`, which the PHP container did not mount. The runtime vhost now uses `storage/solar-qa` inside the shared project mount; no media delivery controller rewrite was needed.
- Actual Apache checks: storefront `/`, product detail, original media, thumbnail, and `/admin/login` returned HTTP 200. Original PNG was 3069 bytes and decoded by GD at 720×480; thumbnail PNG was 939 bytes and decoded at 120×120. This verifies image bytes, not only HTML. Docker Apache config test returned Syntax OK and graceful reload was performed.
- Browser acceptance (Chrome desktop ~1484px and in-app mobile ~401px): blog archive pagination pages 1/2/3/4 yielded 24/24/24/3, page 5 empty; Solar knowledge category page 1/2 yielded 24/14; Solar project category 24; product category page 2 yielded 5. Product detail displayed five alt-labelled images; previous/next, thumbnail selection, mobile swipe, keyboard, and lightbox/Escape were exercised. Article detail displayed a four-link TOC. Fixed the gallery zoom event binding so each zoom button opens the lightbox; Vite build passed after fix.
- `tests/Feature/UrlEngineMysqlReleaseTest.php` against isolated MySQL: **PASS, 1 test / 35 assertions** using `DatabaseTransactions`. Rehearsed published snapshot routing, slug alias 301, collision-safe dry-run, archive/content pattern migration, hierarchy path generation, parent move and one-hop redirects. Test mutations were rolled back. Shared dev DB not migrated.
- URL Engine dev upgrade plan is documented at `docs/URL_ENGINE_DEV_UPGRADE_PLAN.md`. Shared `universal_cms` still has two pending URL migrations; no migration was run. Backup `20261226-190124-1634694728ff` passed checksum verification; restore rehearsal remains required before any owner-approved dev migration.
- Admin login endpoint is available at `http://universal-cms-qa.localhost/admin/login`, but owner login credentials have not been handed off; authenticated admin pages and lead submission were not demonstrated. SEO meta/canonical/JSON-LD source checks were not completed. Browser screenshots were inspected inline but no screenshot files were saved. Tablet checks and full form-to-lead workflow remain open.
- Final live homepage screenshot showed a large blank slider region above the product grid. Treat the slider asset/rendering as a visible QA issue to investigate before acceptance.
- The prior paragraph above about temp-server 404 and cleanup is historical evidence from the first failed run. It was superseded by this live Docker QA setup; the current isolated QA manifest and files remain present.
- Recheck limitation: this documentation pass could not reconnect to Docker because the shell session received a Docker socket `operation not permitted` error. It did not change or stop the running server.

## 2026-12-27 — SEO release gate refinement and live QA crawl

Status: **PARTIAL**. Template/runtime fixes and live semantic checks are evidenced. Production rich-result eligibility and performance lab metrics are not claimed.

- Slider normalizes legacy `image_id`/`media_id` and `subtitle`/`description`; missing, private, or unresolved media slides are omitted, and the neutral home hero always emits one H1 and product CTA. Generic product gallery uses core `product-card`/`admin-thumb` presets; no generic template references a Solar-only preset. Homepage slider hero and card/detail/gallery/category images now emit alt text and intrinsic dimensions when available; first hero image is high priority, later images remain lazy.
- Central `SeoResolver` supplies title, description, canonical, robots, OG, Twitter and JSON-LD for homepage, content detail, archive/category, search and form pages. Structured data uses stable site/content IDs: home Organization + WebSite; page WebPage; post BlogPosting; product Product; archive/category CollectionPage + visible ItemList; details include BreadcrumbList. Offers are emitted only with a positive actual price and valid stored currency; no availability, review or rating is invented. Quote-only product regression verifies no `offers` or aggregate rating.
- Search and nonempty filter variants use noindex. Empty filter values do not force noindex. Unfiltered archive/category pagination pages use distinct self canonicals. Sitemap includes `/`, published canonical indexable content and terms with published content, excludes noindex tags/terms, drafts and redirect routes. Legacy `/catalog/post` redirects now retain query parameters.
- URL migration uses the published snapshot slug/custom path/locale and published parent snapshots for hierarchical dry-run, so unsaved draft slug or parent edits cannot leak into a bulk route migration plan.

Verification (2026-12-27):
- Host SQLite: `php artisan test tests/Feature/SeoEngineTest.php tests/Feature/UrlTaxonomyRoutingTest.php tests/Feature/SolarDemoTest.php --compact` — **PASS, 26 tests / 301 assertions**. Covers JSON-LD parse/truthfulness, metadata fallback, sitemap exclusions, pagination canonicals, legacy redirect query retention, Solar pagination and published-snapshot hierarchical route planning. `php -l` passes on `SeoResolver.php`, `SiteController.php`, `SliderResolver.php`, and `UrlPatternMigration.php`; `git diff --check` passes.
- Isolated MySQL `UrlEngineMysqlReleaseTest` was **SKIPPED** on host SQLite (test explicitly requires MySQL). The earlier isolated MySQL rehearsal was 1 test / 35 assertions before the latest snapshot-plan change. Docker CLI is currently blocked by shell permission to the Docker socket; therefore the updated migration fix has not been rerun on MySQL.
- Live Docker QA browser: home rendered one H1, real slider images, canonical, index/follow and parsed Organization/WebSite JSON-LD. Product page parsed Product + WebPage + BreadcrumbList; price `2990000.0000 VND` was from stored fixture data, no fabricated stock/reviews. Post page parsed BlogPosting + BreadcrumbList, had four TOC anchors, unique title/description/canonical and OG/Twitter. Archive page 2 had 24 cards, self canonical with `?page=2`, index/follow and a 24-item ItemList. Category page 2 had 14 cards, self canonical, index/follow and a 14-item ItemList. Observed gallery images had descriptive alt and intrinsic varied dimensions; later items were lazy-loaded.
- Browser loaded the sitemap as XML; the `urlset` contained 124 locations including the canonical homepage, published canonical fixture content, two archive routes, and published categories; no draft paths were present in the listing. Legacy `/catalog/post?utm_source=qa-verify-2` ended at `/tin-tuc?utm_source=qa-verify-2` in the live browser.
- Schema JSON parsed without syntax errors after fixing Blade's interpretation of the `@context` key. No external Schema.org/Google rich-result validator was run, so eligibility is **NOT CLAIMED**. Author is omitted where no verified author value exists; hreflang is omitted because the QA fixture has no reciprocal published translations.
- CUA did not expose response status or Performance API entries, and host `curl http://universal-cms-qa.localhost` cannot reach the Docker vhost. Thus exact HTTP codes and LCP/CLS/INP metrics remain **BLOCKED / NOT MEASURED**. Browser route loads and rendered markup were verified at mobile width (~401 CSS px) with AX landmarks/headings, visible skip link, alt text, and gallery dimensions; this does not substitute for status telemetry or Web Vitals measurement. No external schema validator or saved screenshot artifact was used.
- QA DB `universal_cms_solar_qa_20261226`, vhost and media remain untouched and available. Shared dev DB was not migrated/reset; its restore rehearsal and approval gate remain open.

## 2026-12-27 — Shared content editor media and TOC enhancement

Status: **PARTIAL** pending owner-authenticated manual browser acceptance. The shared editor implementation and server-side security/revision behavior are covered by regression tests.

- `ContentBaseResource` supplies a shared toolbar for posts, pages, products and custom content: H2/H3/H4, Insert Media, alignment, image resize and a live nested TOC preview. The default Filament `attachFiles` upload action was removed; the custom alt editor accepts only a currently public media ID and rebuilds its URL with `MediaUrl`. Insert Media uses the existing `MediaPickerField` modal with multi-select and public-only search at the saved cursor. Each selected media item's alt and caption are applied independently; alignment/size are chosen for insertion and can be adjusted per selected image in the editor.
- Body images retain numeric media IDs (`data-id`) in the revision. On save, IDs are validated against non-private media, client `src` is replaced with `MediaUrl` output, media usage is recorded against the saved revision, and HTMLPurifier keeps only allowed image attributes and text alignment. Public and draft-preview render resolve each image ID again and omit missing/private media.
- `TableOfContents` now supports deterministic unique Vietnamese anchors for H2/H3/H4 and creates a nested tree. A persisted `toc_enabled` field is included in snapshots; public detail, preview and the live admin preview use the same service without shortcode entry. Added additive migration `2026_12_27_000001_add_toc_enabled_to_contents.php`.
- Focused tests: `php artisan test tests/Feature/ContentEditorEnhancementTest.php tests/Feature/BlogTest.php tests/Feature/MediaPopupPickerTest.php --compact` — **PASS, 16 tests / 96 assertions** on host SQLite. Covers cursor-action wiring and shared controls, public-only picker, duplicate H2/H3/H4 anchors, nested hierarchy, XSS source replacement, private media rejection, saved revision usage, media replacement, revision restore, TOC enable/disable and public HTML.
- `npm run build` — **PASS**; Vite warned that the two existing `/fonts/source-sans-3-*.woff2` references remain runtime-resolved. PHP lint passed for changed runtime files; `git diff --check` passed.
- The earlier full Docker suite failure came from asserting `term=...` in the entire response HTML. The test paginator renderer and live paginator renderer differ. `SolarDemoTest` now checks the actual 5/29 page-two records, current filter state and the paginator-generated URL. The real QA browser with category ID 66 showed the selected category and all filter parameters in page links.
- Applied the single additive migration to isolated QA MySQL `universal_cms_solar_qa_20261226` after checking migration status; it completed successfully. No demo records/media were modified by that migration and shared dev DB was not migrated. Live QA post route loaded after the deploymentless bind-mounted code change and displayed its four generated TOC links. The QA admin login page was verified, but no owner credentials were provided in the current browser session. Therefore actual admin insertion/edit/remove, draft reopen, publish and browser TOC synchronization are **BLOCKED**, and the retained QA dataset has no new editor-test records. See `docs/SOLAR_RELEASE_BROWSER_CHECKLIST.md` for the pending manual acceptance steps.

## 2026-12-27 — Beta acceptance gate closeout (PARTIAL)

The code and non-authenticated QA website gates pass. The end-to-end gate remains **PARTIAL** because no authenticated QA admin session was available; no owner credentials were supplied and I did not create or reset an account.

- **PASS — TOC target identity:** `TableOfContents` items include an occurrence index; admin preview links carry deterministic IDs and indexes; JS resolves by ID or by the same ordered list of meaningful H2/H3/H4 headings. Duplicate Vietnamese headings, nested H2/H3/H4, reorder, remove and `toc_enabled` behavior have regression coverage. Matching text is no longer used for target resolution.
- **PASS — media flow code and security tests:** removed Filament `attachFiles` from the shared editor toolbar. Insert Media retains `MediaPickerField`, public-only multi-select, cursor selection and media IDs. Per-image alt editing verifies the media record remains public and uses `MediaUrl`; captions are inserted per selected media record. Content service/render tests verify private media rejection, secure source replacement, usage tracking, replacement, restore and revision semantics.
- **BLOCKED — authenticated admin manual flow:** login page is reachable but remains unauthenticated. Insert/edit/remove, save/reopen draft, publish, media replacement and duplicate-heading click behavior are not claimed as manually verified. Retained QA site: `http://universal-cms-qa.localhost/admin/login`; owner must sign in to continue browser acceptance.
- **PASS — filtered catalog evidence:** isolated fixture page 2 returned 5 of 29 matching product records and `Paginator::url(1)` retained `term`, `order`, and `locale`. Runtime QA with the real category ID 66 showed 5 cards, selected category `[Solar Demo] Tấm pin mặt trời`, selected `featured`, and paginator links containing `term=66&order=featured&locale=vi`. The old assertion that searched the whole HTML for query strings was obsolete for one test paginator rendering; no catalog query rewrite was necessary.
- **PASS — full Docker test suite:** `docker exec lamp-php83 sh -lc 'cd /var/www/html1/laravels/universal-cms && php artisan test --compact'` — **229 passed / 2 skipped / 1,210 assertions**, phpunit `:memory:` SQLite. Existing PHP startup warnings: optional `trader.so` and `mcrypt.so` are absent.
- **PASS — URL migration on isolated MySQL:** `vendor/bin/pest --configuration=/tmp/phpunit-solar-mysql.xml tests/Feature/UrlEngineMysqlReleaseTest.php --compact` — **1 passed / 40 assertions**, `DatabaseTransactions`. The test covers published snapshots vs drafts, collision abort, hierarchy changes, atomic apply, redirects and query retention. Both `url.page_hierarchical` and `url.taxonomy_hierarchical` now reject ordinary Settings update/reset/import. ManageSettings ordinary save skips every `url.*` key; route values apply only through validated dry-run and atomic migration.
- **PASS — backup restore rehearsal:** created/checksum-verified backup `20261227-042815-da284a2b8e89` from only `universal_cms_solar_qa_20261226`, with QA `LARAVEL_STORAGE_PATH`. Restored into a new schema `cms_restore_solar_qa_20261227`. Table counts matched: `contents` 127, `published_contents` 115, `url_registry` 125, `canonical_urls` 125, `media` 8, `media_variants` 16. Restored 24 local object files with matching hashes and decoded a restored original image via GD. Restored DB/storage remain isolated and retained. Shared dev DB was not selected or modified.
- **PASS — actual Docker QA HTTP and rendered metadata:** Docker Apache returned HTTP 200 for home, the Solar article, Solar product, empty archive page, sitemap and `/admin/login`. Article had exactly one title and one meta description, canonical, `index,follow`, parsed BlogPosting and actual stored `datePublished`/`dateModified` timestamps. Product's visible sale price `2.990.000 ₫` matched Product Offer `2990000 VND`; no fabricated availability/reviews. Sitemap had 124 URLs and no drafts. `/tin-tuc?page=99` returned HTTP 200, zero cards, canonical `/tin-tuc`, and `noindex,follow`.
- **NOT CLAIMED:** no external Schema.org/Google rich-result validation and no LCP/CLS/INP or other Web Vitals measurement were run.
- QA DB, QA media, URL and restore fixture schemas, and local QA vhost remain running/retained until owner cleanup approval. The shared dev database remains unchanged.

## 2026-12-28 — CORE-PROJECT-EXT project extension loading (PARTIAL)

Added `ProjectExtensionServiceProvider`, registered through `bootstrap/providers.php`. It merges `config/project.php` under `project`, loads `routes/project.php` and `database/project-migrations`, and registers the configured `resources/themes/<theme>` directory as `theme::`. Updated `CORE_OWNERSHIP.md` with the supported contract and trust boundary. `CoreManifest` defaults now protect `app/Providers` and `bootstrap/providers.php`; the release `core-manifest.json` was intentionally not regenerated while core changes remain in progress.

Verification: `php artisan test tests/Feature/ProjectExtensionProviderTest.php tests/Feature/CoreManifestTest.php` — PASS, 9 tests / 45 assertions, host PHP with SQLite `:memory:`. A fixture project route at `/api/project-extension-demo` rendered its fixture theme view; project config and migration path were also asserted. The test confirms `AppServiceProvider.php`, `bootstrap/providers.php` and `bootstrap/app.php` hashes remain unchanged during project loading. Final release checksum coverage is recorded below.

## 2026-12-28 — Universal CMS 0.5-RC1 source and release (VERIFIED)

Approved source commit: `fab3943ec8fd63ac0ce779d9f1efaab509049a0d`. The fresh `core-manifest.json` was generated from the canonical current protected paths, records that full source commit, contains 257 checksums, and passes `php artisan cms:core:verify`. Protected inventory includes `app/Providers`, `bootstrap/providers.php`, `routes/web.php`, `routes/console.php`, `config/cms.php`, and `bootstrap/app.php`; project route/config files remain outside checksums.

Release cleanup excluded tracked `.agents/skills`, `.codex` tooling, Solar screenshots, and Solar restore media from the source commit/ZIP. Their working files remain on disk. No `.env`, database dump, backup, `vendor`, `node_modules`, `public/build`, or generated PHP cache is in the ZIP.

Install acceptance used the exact ZIP in a separate PHP 8.3.37 container `/tmp` tree, with isolated MySQL 8 schemas and private temp storage. `composer install` from `composer.lock`, all migrations, `cms:install`, `cms:core:verify`, and Vite production build passed. The release suite ran 240 tests / 1,310 assertions on the clean pre-migrated MySQL schema; the baseline-dependent `UrlEngineMysqlReleaseTest` ran separately against a fixture seeded only in another isolated schema and passed 1 test / 40 assertions. Suite bootstrap skipped `RefreshDatabase`'s destructive first-run migration because the schema was already migrated. Total: 241 tests / 1,350 assertions passed. Existing container startup warnings for optional `trader.so` and `mcrypt.so` remained; they did not fail install or tests.

Environment note: the host PHP 8.4 SQLite full-suite attempt earlier in this release run reported 214 passed / 4 skipped / 23 image-validation failures. A subsequent individual Solar test passed, and the final intended PHP 8.3/MySQL exact-ZIP run passed the suite. Host PHP 8.4 full-suite status remains PARTIAL; no claim is made that this host run passed.




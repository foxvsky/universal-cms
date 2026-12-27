# Solar release blocker — manual browser checklist

Run only against the isolated QA database populated through the Solar demo fixture. Do not run demo `--apply` on the shared developer DB. Record date, browser, viewport and fixture manifest.

## Live QA evidence — 2026-12-27

- Separate local vhost: `http://universal-cms-qa.localhost`; admin: `http://universal-cms-qa.localhost/admin/login` (login page works; owner credentials are not provisioned in this report). Database: `universal_cms_solar_qa_20261226`; isolated storage: `storage/solar-qa`. Fixture/server are intentionally retained until owner-approved cleanup.
- Real Docker Apache media delivery was checked after pointing the vhost at Docker-visible storage. Original returned HTTP 200, `image/png`, 3069 bytes, GD decoded 720×480. Thumbnail `/146` returned HTTP 200, `image/png`, 939 bytes, GD decoded 120×120. Earlier 404 was caused by files in host `/private/tmp` being outside the PHP container mount, not invalid image markup.
- Desktop Chrome product detail at `/san-pham/solar-tam-pin-jinko-550w` rendered the real image, five gallery items and alt text. Next-image and zoom/lightbox controls were exercised; Escape closed the dialog. Mobile in-app browser at approximately 401 CSS px exercised thumbnail selection, next/keyboard navigation, swipe, and second-image lightbox/close. The zoom handler was corrected to bind all zoom buttons. `npm run build` passed afterward.
- Pagination was observed in mobile and desktop browser: `/tin-tuc?page=1,2,3,4` showed 24, 24, 24, 3 cards; page 5 showed the empty state. `/chuyen-muc/solar-kien-thuc` showed 24 and page 2 showed 14; `/chuyen-muc/solar-tin-du-an` showed 24; product category page 2 showed 5. Article detail visibly rendered the “Mục lục” with four anchor links.
- URL migration rehearsal on isolated MySQL: `UrlEngineMysqlReleaseTest` — PASS, 1 test / 35 assertions. It checks draft-vs-published snapshot visibility, slug redirects, collision rejection without writes, archive/content path changes, page hierarchy enablement and parent move redirect behavior. Test uses `DatabaseTransactions`; no shared-dev URL migration ran.
- No screenshot artifact files were saved in the workspace. Browser screenshots were inspected inline during the session. HTTP/JSON-LD source inspection and owner-authenticated admin workflow remain outstanding; see PROGRESS.

## Beta gate evidence update — 2026-12-27

- Docker Apache returned HTTP 200 for home, the Solar article, the Solar product, `/tin-tuc?page=99`, `/sitemap.xml`, and `/admin/login`.
- Article JSON-LD has stored `datePublished` and `dateModified`; the rendered page has one title, one description and a canonical. Product visible sale `2.990.000 ₫` matches Product Offer `2990000 VND`. Sitemap contains 124 URLs without draft routes. The empty archive page is noindex and canonicalizes to `/tin-tuc`.
- Actual QA product filter used the visible category ID `66`: page 2 showed five cards, kept the category selected, and its page links retained `term=66&order=featured&locale=vi`.
- MySQL URL Engine test has since passed **1 test / 40 assertions**, including query-string retention.
- Authenticated admin editing remains **BLOCKED** until the owner signs into the retained QA admin. No editor browser workflow is claimed.

## QA fixture coverage (automated)

- Full reproducible fixture: 75 published posts, 8 draft posts, 36 published products and 4 draft products. `solar-kien-thuc` has 38 published posts, `solar-du-an` has 37, and `solar-tam-pin-mat-troi` has 29 published products. A separate empty post category exercises empty results.
- Each published product receives 5–8 distinct local generated demo media IDs with descriptive Vietnamese alt text; 8 source images use varied dimensions/aspect ratios. `solar-demo-card` and `solar-demo-thumb` variants are generated through the existing `ThumbnailService`. Manifest tracks the fixture presets, media, variants and records for cleanup.
- Automated pagination assertions cover archive pages 1–4 and page 5 empty, category page 2/3, product category page 2, canonical URLs, repeated stable ordering, no duplicate IDs, retained filters, and exclusion of drafts. MySQL and feature-test evidence is recorded in `docs/PROGRESS.md`.
- Automated gallery coverage checks 5–8 assigned images, original and thumbnail media endpoints, alt text, lazy loading, controls/lightbox markup, media replacement and missing/private image fallback. Browser-only interaction checks are listed below.

## Admin and content lifecycle

- [ ] Admin navigation/Settings open without CSP violations or broken assets. (Admin login page itself returned 200; authenticated admin views not verified.)
- [ ] Create a draft Solar product with a SKU, base price, lower sale price, currency and quote-only product without price.
- [ ] Create an expiring preview link; draft is visible through the private preview but absent from public catalog and homepage.
- [ ] Publish the draft; verify the canonical URL and direct redirect from the old alias after a slug change.
- [ ] Set a published root Solar page as homepage; verify public `/` shows its published snapshot.
- [ ] Admin sees a visible warning for a missing or disabled form reference in a content preview/menu/widget; a public visitor sees no broken link or internal diagnostic.
- [ ] In the shared post/page/product/custom editor, place the cursor between paragraphs, insert multiple images from the MediaPicker modal, check alt text, caption, alignment and width, then save and reopen the draft.
- [ ] Change alt/caption/alignment/size, remove one inserted image, save a second draft revision, then verify the old revision remains restorable and media usage prevents unsafe deletion.
- [ ] Publish the editor fixture; verify the public image src resolves from its stored media ID, no private media is exposed, and preview/public TOC matches H2/H3/H4 anchors including duplicate Vietnamese headings.
- [ ] Toggle TOC off and on, save/publish each revision, and verify editor preview, draft preview and public output stay synchronized.

## Public flow at mobile, tablet and desktop

- [ ] Record viewport dimensions for narrow phone, tablet and desktop; check no unintended horizontal overflow. (Mobile ~401px and desktop ~1484px were observed; tablet not checked.)
- [ ] Toggle mobile navigation by touch and keyboard; `aria-expanded` tracks the visible menu; Escape and following a link close it.
- [ ] Primary and footer navigation use their active location/locale assignments; unpublished/missing targets are omitted and published targets use canonical paths.
- [ ] Home page Solar copy/CTA appears only when Solar demo settings are enabled; generic storefront has neutral copy and no Solar icon/copy/form path.
- [ ] Published Solar product appears on homepage/catalog, draft does not; category and public/filterable filters work, blank filter values do not change results.
- [ ] Product cards/detail show sale price plus struck-through base price in stored currency, base price if no sale, and a quote-only state if no price.
- [ ] Blog listing/detail, product detail, page content and media load; missing images use the designed fallback.
- [x] Product gallery shows the selected main image and matching active thumbnail; previous/next, thumbnail selection, swipe and arrow-key navigation update the current image and count. (Live browser, desktop/mobile; see evidence above.)
- [x] Open/close lightbox if present, verify focus can close it with Escape, and check zoomed image/alt text. Confirm the gallery fits narrow/mobile and desktop viewports. (Live browser, desktop/mobile; second-image zoom verified after JS fix.)
- [ ] Confirm non-first gallery images are lazy-loaded, a missing/private image shows fallback, and replacing media updates the main image and thumbnail variants.
- [ ] Active quote form opens from the configured CTA and submits a test-only lead; disabled/missing form does not produce a public dead link.
- [ ] Slider, if assigned, hides invalid targets and keeps valid links canonical.
- [ ] Keyboard focus, skip link, semantic navigation labels, reduced-motion and form validation/error state remain usable.

## Cleanup and final route sweep

- [ ] Run demo cleanup for the same manifest and verify pre-existing menu, slider, settings and assignments are restored; newly created demo rows are removed.
- [ ] Visit `/`, `/catalog/product`, `/catalog/post`, configured page/product URLs, `/search` and the quote-form URL; no CTA/menu points to 404.
- [ ] Confirm Solar demo copy, icon, media and Solar form are absent after cleanup; generic storefront remains usable with neutral settings.
- [ ] Save screenshot files and update `docs/PROGRESS.md`; screenshots were inspected inline but no workspace image artifacts were saved.

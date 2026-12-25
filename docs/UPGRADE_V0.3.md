# V0.3-dev — Hybrid Content Architecture

Status: implementation added, runtime verification pending. This is a targeted schema refactor of V0.2-dev, not completion of roadmap phase V0.3 or V1.0.

## Actual schema / ownership
Each content identity belongs to exactly one detail table. PK = FK content_id in each detail table. Type is immutable through ContentService. Other content types share custom_entries; type definitions remain in content_types. Disabled types are backfilled too.

| Table | Authoritative columns |
|---|---|
| contents | id, uuid, type, title, slug, custom_path, locale, translation_group, SEO, featured flag, featured_media_id, gallery, related_ids, term_id, term_ids, workflow, revision pointers, schedule, version, timestamps |
| products | content_id, sku (unique), price decimal(19,4), common detail fields |
| posts | content_id, common detail fields |
| pages | content_id, common detail fields |
| custom_entries | content_id, common detail fields |

Common detail fields: excerpt, body, layout, custom_fields (JSON), blocks (JSON), template_key, hero_media_id, hero_mobile_media_id, timestamps.
Existing revisions keep a flat, versioned payload; published_contents is a public read projection, not an editing table. Existing published price and snapshots are unchanged during migration. Related content and URL registry still use the same ID. Public query/filter, SEO, menus, shortcodes, widget/slider, template rendering and media references do not need separate per-type engines.

Legacy columns in contents physically remain (excerpt, body, sku, price, layout, custom_fields, blocks, template_key, hero_media_id, hero_mobile_media_id). They are frozen after cutover, hidden from serialized Content and excluded from mass assignment. They are NOT a second draft source, and no new code should access them. Existing constraints still apply to these historical values, e.g. old hero media IDs can prevent deletion. A later explicitly approved contract migration may remove these columns and their indexes/FKs after verified migration, backup and observation. Do not drop them in this release.

## Upgrade from V0.2 (staging first)
1. Confirm V0.2 migrations are applied and application runs. Record content counts by type and latest revision numbers, published counts, URL counts, sample legacy row values and published snapshots.
2. Stop web writers and all queue/scheduler/CLI writers. Enable maintenance mode. Preserve current code, .env, APP_KEY, user files and media; never copy example .env onto real .env.
3. Take complete consistent DB + media backups, check checksums, rehearse restore into an isolated DB, preserve a secure copy of old code.
4. Merge the V0.3 source. Keep existing applied migration files unchanged. Install dependencies and build assets if needed. On the isolated staging database:
   ```bash
   php artisan migrate:status
   php artisan migrate --pretend
   php artisan migrate
   php artisan cms:hybrid:audit
   ```
   The first new migration creates subtype tables; the second backfills existing rows by chunks in a transaction then checks membership. IDs, timestamps, raw JSON and original rows are retained. No republishing is performed. Never run migrate:fresh on existing data.
5. Compare staging source/target values (including private custom fields without logging them), all expected per-table counts, revisions, projections and URLs with the baseline. Audit exit 0 verifies membership only; not content equality. Test Filament create/edit for all types, publish/restore/schedule, public query, menus, images, and translated URLs. Run test suite on an isolated test DB:
   ```bash
   php artisan test
   php artisan test --filter=HybridContentTest
   ```
6. Verify MySQL 8 constraints (including SKU uniqueness and foreign keys) and concurrent writer behavior; exercise staging rollback rehearsal. Only after gates pass repeat the controlled upgrade on target; reopen writers and resume workers/scheduler. Do not mix V0.2 and V0.3 writers.

## Failure / rollback
The migration is forward-only by design; both new migrations refuse down because newer subtype edits would be lost. MySQL may commit DDL before a failure so a failed create migration can leave some tables present without a migration record. Keep maintenance mode, inspect migration state and restore the known-good backup into an isolated DB, then switch only after validation. Never delete tables or mark migrations as applied to force progress. If reverting after new V0.3 writes, preserve a fresh backup and reconcile new changes explicitly before restoring V0.2. Do not downgrade just code.

## Extension rules
- All new draft writes via authorized ContentService (single DB transaction, locked identity, optimistic version, validated subtype, revision, audit).
- ContentDetails centralizes lookup and edit state. No implicit old-column fallback; missing detail is an integrity failure.
- Public routes/queries use PublishedContent only, never draft tables; filter private fields before projection.
- Cross-table exclusivity enforced through ContentService and checked with cms:hybrid:audit; DB PK/FK constraints enforce one row per identity per table (not cross-table type matching).
- Commerce inventory/variants, parent-child page tree, separate authors, full normalized relationships and plugin-specific subtype adapters are not part of this refactor.

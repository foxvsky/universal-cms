# ADR register
Status **proposed baseline** (await implementation validation); scope changes require change record, date, rationale, consequences and approval when needed.

| ADR | Decision | Rationale / tradeoff |
|---|---|---|
| 001 | Laravel 12 PHP 8.3+ Filament 4 MySQL 8, Blade Tailwind Alpine | requested stack; verify exact package constraints, runtime extensions |
| 002 | Modular monolith, single-site per deployment | simplest ops; multi-site later plugin |
| 003 | common content aggregate + typed module/public projections | consistent workflow/SEO and filterable data; more publish transaction work |
| 004 | immutable revisions + published pointer per locale | no draft leak; storage overhead |
| 005 | shared taxonomy/fields/relations/query | reuse; restrict arbitrary filters |
| 006 | central unique URL registry and stable target references | preserve SEO, collision safety; bulk changes require dry-run |
| 007 | Media ID, object versions and independent storage/CDN profiles | switch CDN without content rewrite; version cleanup |
| 008 | own media metadata as authority; evaluate Spatie integration only if no duplicate truth | precise cloud/private variants; integration effort |
| 009 | hybrid thumbnail queue + allowlisted on-demand | efficient storage; jobs/fallback needed |
| 010 | shared component registry and structured editor nodes | avoids rendering duplication; schema migration needed |
| 011 | data-driven layout/template/theme, no untrusted executable code | security; limits arbitrary customization |
| 012 | typed DB settings, environment bootstrap/secret access separately | safe dynamic configuration, caches |
| 013 | package-based releases via Composer/CI; no self-write admin | supply chain control; deployment required |
| 014 | local/default DB queue/cache/search, optional adapters | no mandatory paid services; benchmark |
| 015 | public site catalog, checkout/booking/CRM out of core | smaller V1 scope |
| 016 | locale prefix explicit; default locale may omit prefix by setting, unique normalized final paths | clean URLs; changes require bulk migration |
| 017 | outbox + idempotent workers, projection updates in transaction | reliability; eventual derived caches/index |
| 018 | CLI first install; optional secured web wizard | prevents first-visitor takeover |
| 019 | P0/P1/P2 release gates; advanced features deferred clearly | manageable phased delivery |
| 020 | private files authorized signed access separate from public CDN | avoids accidental private disclosure |
| 021 | public data binding allowlist; no evaluation | blocks template injection |
| 022 | neutral default starter theme, Vietnamese UI defaults | reusable for different brands |
| 025 | one extensible URL registry for content, taxonomy and archives | additive target kind/id/locale fields; retain global path uniqueness and old canonical paths until explicit dry-run/apply; see [ADR-025](adr/ADR-025-url-taxonomy-registry.md) |

## Starter implementation deviations (not final ADRs)
Temporary fixed-role authorization, one-locale content + snapshot read model, simple string allowlisted settings, no outbox, public-only media scope, flat menu, no arbitrary bindings. These are narrowing decisions for initial vertical slice; not accepted final architecture substitutions. See IMPLEMENTATION_STATUS.md and migrate toward existing approved design before stable release.

## V0.2-dev provisional additions
Keep V0.1 schema, add migration for linked vi/en rows, typed public field projection, public block snapshots, limited role override, private local media and encrypted leads. Preserve rollback planning and avoid replacing existing deployment assets. This is a development compromise, not final acceptance of the full spec; all runtime gates pending.

## ADR-023 — Hybrid subtype storage (V0.3-dev)
Accepted direction: contents is the shared identity and lifecycle; products, posts, pages and custom_entries own type-specific draft data. One detail row per content_id. Product SKU/price owned by products; custom fields/blocks use detail JSON. PublishedContent stays public projection and immutable snapshots preserve historic revision contract. Keep frozen legacy columns for the expand/backfill phase; no dual write and no destructive down. Contract/drop is deferred until staging verification and explicit approval. No separate SEO, media or URL engines per subtype. No full V1 or phase gate claim.

## ADR-024 — Security by default, shared LAMP local
Existing Docker LAMP preferred; exact mount and DB service to be verified, virtual host universal-cms.local/public only. Isolated compose is fallback on 8080. Security is mandatory Core and prior engines reused. Normalize uploaded photos (not byte-preserving), limit supported formats, keep older media unchanged pending audit. TOTP via Filament, require for production after enrollment, encrypted credentials; CSP report-only by default with staged public enforcement, not admin yet. No arbitrary remote fetch or executable plugin installation. Do not claim release readiness until evidence.

## ADR-025 — Unified URL registry for content, taxonomy and archives
Accepted for implementation 2026-12-26. See [full ADR](adr/ADR-025-url-taxonomy-registry.md) for additive schema, compatibility, explicit bulk migration, rollback guard and consequences. The shared dev database was not migrated.

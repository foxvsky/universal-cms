# ADR-025 — Unified public URL registry for content, taxonomy and archives

Status: Accepted for implementation · 2026-12-26

## Context

The deployed starter uses `url_registry.content_id` and `canonical_urls.content_id`, which cannot represent terms or archive destinations. Route patterns only support `{slug}`; current taxonomy terms have no public landing route. Introducing a parallel taxonomy router would violate the single-registry invariant and would allow collisions with content and system endpoints.

## Decision

Extend the existing `url_registry` and `canonical_urls` tables additively. Keep legacy `content_id` and `path` columns readable during migration, add stable target kind/id and locale fields for new content, terms and archives, and preserve the existing global unique path constraint. Backfill existing rows as content targets without changing their path. The registry remains the sole authority for public canonical paths and redirects.

Canonical route templates are typed settings validated against an allowlist of placeholders. Defaults are `/tin-tuc`, `/tin-tuc/{slug}`, `/san-pham`, `/san-pham/{slug}`, `/{slug}`, `/chuyen-muc/{slug}`, `/danh-muc-san-pham/{slug}`, and `/tag/{slug}`. English paths keep the `/en` prefix. Hierarchical page and term paths are opt-in. A pattern update is a dry-run until an authorized administrator explicitly applies it in one transaction; unique-index conflicts abort the entire apply. Existing routes remain canonical until apply. Old paths become aliases to the new canonical target so they resolve in one hop.

Terms remain records in the existing taxonomy model and use the same URL registry. Category pages read published content only and get explicit term SEO fields. Tags default to noindex unless an explicit setting enables indexing. Archives resolve from registry destinations, not bespoke route code. `/forms/{key}` submission endpoints remain unchanged.

## Compatibility and rollout

The first migration is additive and leaves existing paths and data intact. Existing `/catalog/post` and `/catalog/product` remain recognized legacy archive aliases and redirect directly to configured archive destinations after those destinations are reserved. No bulk pattern migration runs automatically. Down migration removes only new nullable columns and unique indexes; it does not rewrite or delete customer routes. Any route data written using new target kinds must first be exported/migrated before rollback.

## Consequences

- One binary-collated unique `path` constraint protects content, terms, archives and reserved destinations across locales.
- Polymorphic target references cannot use database foreign keys; writes must validate target existence and publication/indexability in the routing service, under transaction locks. Existing content FK remains for backwards compatibility.
- Admin previews and collision reports are advisory until apply; the unique database constraint remains final authority under concurrency.
- Sitemap, menus, breadcrumbs, cards, canonical/hreflang and pagination must use `UrlRegistry` public URL methods.
- Search and filtered/paginated variants are non-indexable by default; canonical points to the unfiltered archive. Draft and preview targets never enter public resolution.

## Verification

Required: isolated feature tests for backfill compatibility, cross-kind collisions, reserved routes, locale prefixes, hierarchy moves, alias flattening/loops, transaction rollback and concurrent uniqueness; MySQL 8 integration before Beta. No migration is run against the shared dev database as part of this change.

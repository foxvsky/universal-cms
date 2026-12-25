# Architecture

## Layering and folder structure (proposed)
```text
app/Cms/Core/{Contracts,Registry,Events,Support,Settings,Security}
app/Cms/Engines/{Content,Media,Routing,Seo,Query,Rendering,Appearance,Search,Workflow,Localization}
app/Modules/{Product,Blog,Page,CustomContent,Forms,Leads}
app/Infrastructure/{Storage,Cdn,Search,Mail,Monitoring}
app/Filament/{Resources,Pages,Widgets}
app/Http/{Controllers,Middleware,Requests}
resources/themes/default/{layouts,templates,components,assets,translations}
packages/    # first-party extension candidates; no runtime untrusted PHP install
config/cms.php
database/{migrations,factories,seeders}
tests/{Unit,Feature,Integration,Browser}
```
UI → use case/action → service/contract → repository/Eloquent/adapter. Business modules depend on shared contracts only; adapters implement them. No circular dependency; theme renders view models, never mutates data or reaches raw secret config. Filament is presentation not business logic. Shared engines are logical boundaries, not necessarily one package each. Module providers register aliases/schema/permissions/handlers at boot; runtime enable flag gates public + admin UI, endpoint, background tasks; core dependency cannot be disabled. Dependency graph under diagrams.

## Content strategy
Use common contents aggregate with one identity/type/locale-independent key and typed module tables for queryable commerce fields. Localized editable base and product-specific fields are captured in revisions. Published snapshot materializes read model for indexing/filtering; never query mutable draft for public. Taxonomies and custom field values have published projections. Avoid duplicated independent Page/Product/Post SEO tables. Eloquent scopes enforce published and locale; preview uses separate authorization and revision reader. Search index is derived only.

## Request path
Trusted host middleware → locale/path normalization → explicit system routes (admin/API/assets/health/etc.) → dynamic resolver exact registry → public projection/redirect/404 → template and layout resolution → shared component rendering → SEO/meta → response. Catchall last, only GET/HEAD. Route registry stores canonical and alias/redirect records globally unique; no greedy route shadowing. POST handled by explicit forms/API routes. Never use user-supplied class names to dispatch.

## Content mutation path
Admin/API policy + validation → action transaction (content revision, media links, URL reservation, SEO, fields, taxonomy and projection on publish) → commit → durable outbox/jobs → search index, sitemap/cache rebuild. Failures retry idempotently. Avoid network I/O in transaction. For concurrent edit use optimistic lock version; scheduler publish uses row lock / compare-and-set. Use stable IDs for menu links and related content. Delete checks usages and handles dependent links.

## Rendering
RenderContext (content type/id/revision, locale, auth visibility, theme/layout, device-independent responsive mode) passed through ComponentRegistry. Sanitized rich text stored as canonical structured JSON (or versioned sanitized HTML for migration only); shortcode node and media node preserved. Shortcode parser bounded, escaped, no arbitrary eval. Registered component returns safe rendered HTML from known templates. Dynamic binding resolves whitelisted scalar/reference values, escapes per context. Reusable blocks cycle detection, max depth, max nodes, cache dependency tags. Blade component renders same registry for editor preview, widget and frontend. Do not execute untrusted template code.

## Cache
Key namespace site/locale/theme/template/version/route/revision/component config hash. Only anonymous public deterministic content; not private/user-specific or draft. Include allowed filter/pagination params; exclude tracking params only when response invariant. Use revision tokens for portable database vs Redis cache; adapter-specific tags optional. Invalidate after commit via outbox (retry); synchronous revision bump on publish to prevent stale state leak. Schedule boundaries cap TTL. Avoid shared cache of form CSRF or personalization. CDN HTML off by default; static immutable media cache. Dashboard reports queue lag, scheduler heartbeat and stale index.

## Installer and releases
CLI first; optional web wizard locked by deployment-issued setup authorization, no public first-visitor takeover; DB and APP_KEY managed by operator. Validate extensions and filesystem, migrations, create superadmin interactively, no default password. Lock install with durable marker. Composer + CI release, expand/contract schema, backup verification and smoke tests. No admin self-overwriting PHP. Theme data/asset ZIP import validates paths, sizes and manifest; executable theme/plugin trusted deployment only.

## V0.3-dev implementation — hybrid
See [hybrid data flow](diagrams/hybrid-content.mmd) and UPGRADE_V0.3.md. Filament → ContentService → contents + ContentDetails → matching subtype → revision. Public rendering and Content Query Builder remain on published_contents/field projections. Shared identity and ID-based SEO, URL, media, taxonomy and relationships remain stable. This is an intermediate implementation, not a change to the modular monolith or V1 phase targets.

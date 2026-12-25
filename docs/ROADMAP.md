# Roadmap

Phases are dependency gates, not estimates or completed releases. Security, tests and performance throughout; no pending P0 silently waived.

## V0.1 — Foundation

- CORE: [CMS Kernel, Registry, Hooks, Installer, SDK](modules/CORE.md) (P0); dependency -.
- ADMIN: [Administration, RBAC, audit](modules/ADMIN.md) (P0); dependency CORE.
- SET: [Typed System Settings](modules/SET.md) (P0); dependency CORE,ADMIN.

Gate: all committed phase criteria have reproducible evidence, migrations verified, policy tests, Pint/static analysis, docs updated; report optional deferred capability and unresolved blocker. No automatic progression.

## V0.2 — Media Infrastructure

- MEDIA: [Media Library, Upload, Picker](modules/MEDIA.md) (P0); dependency CORE,ADMIN,SET.
- STORAGE: [Storage & CDN Profiles](modules/STORAGE.md) (P0); dependency MEDIA,SET.
- THUMB: [Thumbnail and Image Processing](modules/THUMB.md) (P0); dependency MEDIA,STORAGE.

Gate: all committed phase criteria have reproducible evidence, migrations verified, policy tests, Pint/static analysis, docs updated; report optional deferred capability and unresolved blocker. No automatic progression.

## V0.3 — Content Engine

- CONTENT: [Content Identity, Workflow and Revisions](modules/CONTENT.md) (P0); dependency CORE,ADMIN,MEDIA.
- FIELDS: [Custom Fields and Field Groups](modules/FIELDS.md) (P0); dependency CONTENT,MEDIA.
- TAX: [Taxonomy and Relationships](modules/TAX.md) (P0); dependency CONTENT,FIELDS.
- PRODUCT: [Product Catalog](modules/PRODUCT.md) (P0); dependency CONTENT,MEDIA,FIELDS,TAX.
- BLOG: [Blog and Posts](modules/BLOG.md) (P0); dependency CONTENT,MEDIA,TAX.
- PAGE: [Pages and Landing Pages](modules/PAGE.md) (P0); dependency CONTENT,MEDIA,FIELDS.

Gate: all committed phase criteria have reproducible evidence, migrations verified, policy tests, Pint/static analysis, docs updated; report optional deferred capability and unresolved blocker. No automatic progression.

## V0.4 — SEO & Routing

- ROUTE: [URL Registry, Redirects, 404](modules/ROUTE.md) (P0); dependency CONTENT,TAX.
- SEO: [SEO Engine and Discovery](modules/SEO.md) (P0); dependency ROUTE,CONTENT,MEDIA.

Gate: all committed phase criteria have reproducible evidence, migrations verified, policy tests, Pint/static analysis, docs updated; report optional deferred capability and unresolved blocker. No automatic progression.

## V0.5 — Appearance

- THEME: [Theme Manager, SDK and Design Tokens](modules/THEME.md) (P0); dependency CORE,SET,MEDIA.
- LAYOUT: [Layout and Template Assignment](modules/LAYOUT.md) (P0); dependency THEME,CONTENT,ROUTE.
- WIDGET: [Widgets, Sidebar, Display Conditions](modules/WIDGET.md) (P0); dependency LAYOUT,THEME,CORE.
- MENU: [Menu, Mega Menu, Navigation](modules/MENU.md) (P0); dependency THEME,ROUTE,WIDGET.

Gate: all committed phase criteria have reproducible evidence, migrations verified, policy tests, Pint/static analysis, docs updated; report optional deferred capability and unresolved blocker. No automatic progression.

## V0.6 — Content Builder

- QUERY: [Content Listing and Query Engine](modules/QUERY.md) (P0); dependency CONTENT,FIELDS,TAX,ROUTE.
- RENDER: [Editor, Shortcode, Reusable Blocks, Rendering](modules/RENDER.md) (P0); dependency MEDIA,QUERY,WIDGET,THEME.
- BUILDER: [Page Builder, Template Builder and Dynamic Binding](modules/BUILDER.md) (P0); dependency RENDER,LAYOUT,QUERY.
- SLIDER: [Slider and Banner Engine](modules/SLIDER.md) (P0); dependency RENDER,QUERY,MEDIA,THEME.

Gate: all committed phase criteria have reproducible evidence, migrations verified, policy tests, Pint/static analysis, docs updated; report optional deferred capability and unresolved blocker. No automatic progression.

## V0.7 — Website Features

- SEARCH: [Search, Filters, Localization](modules/SEARCH.md) (P1); dependency QUERY,ROUTE,SEO.
- FORMS: [Forms, Leads, Notification, Webhooks/API](modules/FORMS.md) (P1); dependency CORE,ADMIN,CONTENT,RENDER.

Gate: all committed phase criteria have reproducible evidence, migrations verified, policy tests, Pint/static analysis, docs updated; report optional deferred capability and unresolved blocker. No automatic progression.

## V0.8 — Advanced Framework

- CUSTOM: [Custom Content Types and Plugin SDK](modules/CUSTOM.md) (P1); dependency CONTENT,FIELDS,TAX,QUERY,RENDER.
- IMPORT: [Import, Export, Migration](modules/IMPORT.md) (P1); dependency CONTENT,MEDIA,ROUTE,SET.
- MKT: [Marketing, Conversion and Navigation extras](modules/MKT.md) (P1); dependency FORMS,RENDER,SEO,SET.

Gate: all committed phase criteria have reproducible evidence, migrations verified, policy tests, Pint/static analysis, docs updated; report optional deferred capability and unresolved blocker. No automatic progression.

## V0.9 — Production Readiness

- PRIV: [Privacy and Security hardening](modules/PRIV.md) (P0); dependency ADMIN,FORMS,MEDIA,RENDER.
- OPS: [Backup, Health, Performance and Update](modules/OPS.md) (P0); dependency CORE,SET,STORAGE,CONTENT,ROUTE.

Gate: all committed phase criteria have reproducible evidence, migrations verified, policy tests, Pint/static analysis, docs updated; report optional deferred capability and unresolved blocker. No automatic progression.

## V1.0 — Stable Release

- RELEASE: [Stable V1 Release](modules/RELEASE.md) (P0); dependency OPS,PRIV,IMPORT,CUSTOM,SEARCH,MKT,SLIDER,BUILDER.

Gate: all committed phase criteria have reproducible evidence, migrations verified, policy tests, Pint/static analysis, docs updated; report optional deferred capability and unresolved blocker. No automatic progression.

V2+ plugins: E-commerce, Booking, CRM, AI, membership, multi-site, marketplace. P2 Advanced slider layer/experiments/optional integrations explicitly backlog.

## Cross-phase integration gates
V0.1 registry defines component/media/content contracts without requiring their implementations. V0.2 local adapter and media manager developed together as one vertical slice; external adapter capabilities follow. V0.3 publishes via provisional internal read model, external canonical routes gated until V0.4; V0.4 integrate route reservation in publish transaction and migrate provisional records, do not release public routing before gate. V0.5 widget registry uses minimal static components; dynamic Query/Shortcode/Builder handlers arrive V0.6, dependent options hidden before ready. V0.7 forms/search/localized UI activate after corresponding adapters. V0.8 custom type admin extends V0.3 content type registry; advanced template composition uses V0.6 renderer. Security and tests are never deferred to V0.9, which consolidates release hardening.

## V0.4-dev security workstream
0.4.0 LAMP environment + hybrid verify; 0.4.1 security Core; 0.4.2 media; 0.4.3 injection defenses; 0.4.4 access/session; 0.4.5 trusted plugin/theme; 0.4.6 audit/basic center; 0.4.7 verification. These are workstream task IDs, not completion of unrelated V1.0 roadmap stages. Continue only after acceptance gates; see SECURITY_CHECKLIST.md.

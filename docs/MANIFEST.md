# Subsystem manifest

| ID | Owner / scope | Phase | Priority | Dependencies |
|---|---|---|---|---|
| [CORE](modules/CORE.md) | CMS Kernel, Registry, Hooks, Installer, SDK | V0.1 | P0 | - |
| [ADMIN](modules/ADMIN.md) | Administration, RBAC, audit | V0.1 | P0 | CORE |
| [SET](modules/SET.md) | Typed System Settings | V0.1 | P0 | CORE,ADMIN |
| [MEDIA](modules/MEDIA.md) | Media Library, Upload, Picker | V0.2 | P0 | CORE,ADMIN,SET |
| [STORAGE](modules/STORAGE.md) | Storage & CDN Profiles | V0.2 | P0 | MEDIA,SET |
| [THUMB](modules/THUMB.md) | Thumbnail and Image Processing | V0.2 | P0 | MEDIA,STORAGE |
| [CONTENT](modules/CONTENT.md) | Content Identity, Workflow and Revisions | V0.3 | P0 | CORE,ADMIN,MEDIA |
| [FIELDS](modules/FIELDS.md) | Custom Fields and Field Groups | V0.3 | P0 | CONTENT,MEDIA |
| [TAX](modules/TAX.md) | Taxonomy and Relationships | V0.3 | P0 | CONTENT,FIELDS |
| [PRODUCT](modules/PRODUCT.md) | Product Catalog | V0.3 | P0 | CONTENT,MEDIA,FIELDS,TAX |
| [BLOG](modules/BLOG.md) | Blog and Posts | V0.3 | P0 | CONTENT,MEDIA,TAX |
| [PAGE](modules/PAGE.md) | Pages and Landing Pages | V0.3 | P0 | CONTENT,MEDIA,FIELDS |
| [ROUTE](modules/ROUTE.md) | URL Registry, Redirects, 404 | V0.4 | P0 | CONTENT,TAX |
| [SEO](modules/SEO.md) | SEO Engine and Discovery | V0.4 | P0 | ROUTE,CONTENT,MEDIA |
| [THEME](modules/THEME.md) | Theme Manager, SDK and Design Tokens | V0.5 | P0 | CORE,SET,MEDIA |
| [LAYOUT](modules/LAYOUT.md) | Layout and Template Assignment | V0.5 | P0 | THEME,CONTENT,ROUTE |
| [WIDGET](modules/WIDGET.md) | Widgets, Sidebar, Display Conditions | V0.5 | P0 | LAYOUT,THEME,CORE |
| [MENU](modules/MENU.md) | Menu, Mega Menu, Navigation | V0.5 | P0 | THEME,ROUTE,WIDGET |
| [QUERY](modules/QUERY.md) | Content Listing and Query Engine | V0.6 | P0 | CONTENT,FIELDS,TAX,ROUTE |
| [RENDER](modules/RENDER.md) | Editor, Shortcode, Reusable Blocks, Rendering | V0.6 | P0 | MEDIA,QUERY,WIDGET,THEME |
| [BUILDER](modules/BUILDER.md) | Page Builder, Template Builder and Dynamic Binding | V0.6 | P0 | RENDER,LAYOUT,QUERY |
| [SLIDER](modules/SLIDER.md) | Slider and Banner Engine | V0.6 | P0 | RENDER,QUERY,MEDIA,THEME |
| [SEARCH](modules/SEARCH.md) | Search, Filters, Localization | V0.7 | P1 | QUERY,ROUTE,SEO |
| [FORMS](modules/FORMS.md) | Forms, Leads, Notification, Webhooks/API | V0.7 | P1 | CORE,ADMIN,CONTENT,RENDER |
| [CUSTOM](modules/CUSTOM.md) | Custom Content Types and Plugin SDK | V0.8 | P1 | CONTENT,FIELDS,TAX,QUERY,RENDER |
| [IMPORT](modules/IMPORT.md) | Import, Export, Migration | V0.8 | P1 | CONTENT,MEDIA,ROUTE,SET |
| [MKT](modules/MKT.md) | Marketing, Conversion and Navigation extras | V0.8 | P1 | FORMS,RENDER,SEO,SET |
| [PRIV](modules/PRIV.md) | Privacy and Security hardening | V0.9 | P0 | ADMIN,FORMS,MEDIA,RENDER |
| [OPS](modules/OPS.md) | Backup, Health, Performance and Update | V0.9 | P0 | CORE,SET,STORAGE,CONTENT,ROUTE |
| [RELEASE](modules/RELEASE.md) | Stable V1 Release | V1.0 | P0 | OPS,PRIV,IMPORT,CUSTOM,SEARCH,MKT,SLIDER,BUILDER |

Dependencies denote required capabilities; future references in scope are feature-gated until their assigned phase. CORE/ADMIN/SET boot contracts can be registered before concrete media/content adapters. MEDIA upload uses local StorageAdapter from V0.2 slice before profile management; no circular boot dependency.

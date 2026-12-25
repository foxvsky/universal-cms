# Implementation reference: defaults and UI contracts
All values are proposed, editable and bounded. Use specs as design authority with ADRs for changes.

## Default thumbnail presets
| Key | Width × height | Mode | Format |
|---|---|---|---|
| admin-thumb | 150 × 150 | cover | webp |
| product-thumb | 300 × 300 | cover | webp |
| product-card | 600 × 600 | cover | webp |
| product-detail | 1200 × 1200 | contain | webp |
| product-zoom | 2000 × 2000 | contain | webp |
| blog-card | 600 × 400 | cover | webp |
| blog-cover | 1200 × 630 | cover | webp |
| og-image | 1200 × 630 | cover | jpg |
| banner-desktop | 1920 × 700 | cover | webp |
| banner-mobile | 768 × 960 | cover | webp |
| avatar | 200 × 200 | cover | webp |
| gallery | 800 × 600 | cover | webp |
Quality default 85; no upscale except explicitly configured. Auto only assigned presets; uncommon preset on demand via whitelist; never arbitrary W/H URLs. Versioned object path: media/YYYY/MM/{uuid}/v{mediaVersion}/original.ext and variants/{preset}/v{presetVersion}.ext. CDN mapping applies origin path exactly once. Use responsive picture/srcset; dimensions and alt; first hero eager/preload optional; lazy remaining images. AVIF only if encoder verified.

## Settings schema examples (not Laravel built-ins)
site.name:string; site.logo:MediaRef; site.canonical_host:validated host; site.locale:enum; site.timezone:IANA; product.per_page:int 1..100; media.default_storage:profile reference; media.cdn.enabled:bool; seo.default_title:string; seo.robots:allowlist; mail.password:secret; performance.page_cache.enabled:bool. Settings group access permission. APP_KEY and MySQL bootstrap from env, not settings DB.
Storage form: provider, endpoint, region, bucket/zone, prefix, path-style, credential source, default/private profile, test. CDN form: provider, storage profile, distribution id if applicable, base URL, origin path mapping, cache policy hint, signing credential reference (private only), invalidation capability. Cache TTL in CMS hints does not configure actual distribution by itself; operator config separate.

## Shortcode registry starter list
Use typed schemas; optional args defaults validated; all component-backed. Syntax examples:
```text
[products category="hoa-cuoi" limit="8" columns="4" order="latest"]
[product id="123"]
[product_categories limit="10"]
[featured_products limit="8"]
[related_products limit="4"]
[latest_posts limit="5"]
[related_posts limit="4"]
[posts limit="12"]
[image id="123" preset="blog-cover"]
[gallery ids="12,15,18" columns="3"]
[slider name="homepage-slider"]
[banner id="5"]
[video id="12"]
[contact_form id="1"]
[menu name="footer-menu"]
[widget id="10"]
[widget_area name="after-header"]
[sidebar name="product-sidebar"]
[button url="/lien-he" style="primary"]Liên hệ[/button]
[accordion id="1"]
[faq id="1"]
[tabs id="1"]
[map id="1"]
[breadcrumb]
[site_setting key="site.hotline"]
[block name="company-introduction"]
[template name="product-grid"]
[zalo]
[hotline]
```
Dependent sources (form/search/advanced tabs/map) only enable when corresponding provider ready. [site_setting] allowlist public keys, never arbitrary settings. Use lexical parser; shortcode in text node only, not attribute or source code; escape unknown, validate arguments, bracket literal escape and bounded nested tags. In editor a shortcode node stores key and props; shortcode string import round-trips through parser. Content blocks revisioned and dependency tracked.

## UI resource navigation
Dashboard; Content (Products, Posts, Pages, Content Types, Fields, Taxonomies, Blocks); Media (Library, Presets, Storage, CDN); Appearance (Themes, Layouts, Templates, Menus, Widgets, Sidebars, Sliders, Banners); SEO (Metadata audit, URL patterns, Redirects, 404, Sitemap); Marketing (Forms, Leads, Popups, Tracking); Admin (Users, Roles, Logs); System (Settings, integrations, Module status, Backup, Queue, Health).
Page tabs: General (title/slug/parent/excerpt), Content (Editor or Builder), Media (hero desktop/tablet/mobile, featured, background, gallery, OG), Layout (inherit/full/boxed/left/right/both/blank, width, sidebar, header/footer, breadcrumb/title), Widgets, SEO, URL, Publishing, Revisions, Advanced. Product additionally SKU, variants, price, specifications, taxonomy, related; Blog author, category/tag/TOC. Media Picker search folder/mime/type, grid thumbnail, upload, selection preview, alt/preset, multiple order, server permission. Slider editor basic and advanced (layer builder P2); preview desktop/tablet/mobile and config validation. Sidebar builder reorder, reusable widgets; menu tree keyboard and drag/drop alternative.

## Permissions matrix baseline
| Capability | Super Admin | Admin | Editor | SEO Manager |
|---|---|---|---|---|
| users.manage limited | yes | yes, non-escalation | no | no |
| roles/secret/settings/deploy/restore | yes (reauth & operator where relevant) | no | no | no |
| content.write/media.upload | yes | yes | yes | no |
| content.publish | yes | yes | explicit grant | no |
| seo.write/url.write | yes | yes | no | yes |
| appearance.manage | yes | yes | no | no |
| leads.view/export | yes | explicit grant | no | no |
| logs.view redacted | yes | yes | no | no |
Permissions resource-action names e.g. product.view, product.create, product.update, product.delete, product.publish, media.upload, media.private.read, route.manage, seo.audit, settings.general.manage, storage.secret.rotate, backup.restore. Scope by content type and sensitive fields. Superadmin does not bypass data invariants; restore/deploy still require operator safeguards.

## Slider settings defaults
Effect slide, speed 600ms, autoplay off default (allow user enable 5000ms), loop false unless enough slides, pause on hover/focus, arrows/dots, touch keyboard enabled, reduced-motion disables autoplay/animation. Breakpoints mobile 1, tablet 2, desktop 4 for product; hero always 1. Desktop height 450px or aspect ratio, responsive overrides; per-item image fallback tablet→desktop/mobile→desktop; safe text overlay and CTA. Effects fade/cube/flip/coverflow/creative/cards only verified Swiper capabilities and compatible configurations. Support manual, latest/featured/related products/posts, category/tags, gallery, brands/testimonials and custom registered source. Video only allowed embed/provider or media with validated MIME. Advanced layering (position, dimensions, z-index, animation timing, device variants), analytics, preset revision/export P2.

## Consistency review / exclusions
- Category/Tag/Brand are term taxonomies, not separate CRUD engines.
- Product/Post/Page/Custom content share identity/revisions; typed product projection for price/SKU.
- Content relationships and QuerySpec used by related content, listing, search/filter and slider.
- Media Library vs Storage/CDN vs Thumbnail vs Picker = authority vs adapter vs jobs vs UI; no duplicated media tables.
- Layout = structure, Template = registered presentation, Widget = reusable instances, Page Builder = main content composition, Shortcode = representation, Slider = component + config manager; shared renderer.
- SEO landing uses Page + Query + template; no duplicate SEO page module.
- Admin widget (dashboard) separate from public widget but no separate permissions engine.
- Privacy/security and workflow cross-cutting; not optional page plugins.
- Advanced analytics/A/B, layer visual editor, external provider breadth, WordPress/Woo adapters, marketplace are capability-gated or deferred. No actual credentials/configuration or package version verified.

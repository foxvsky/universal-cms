# Core ownership and project boundaries

Universal CMS `v0.5-RC1` ships a trusted `core-manifest.json`. In derived projects, paths covered by that manifest are upstream-owned CORE files. Do not patch them locally to implement project behavior. Submit a core fix upstream and consume an approved release. The list below mirrors the manifest's `protected_paths`; the manifest is the checksum authority.

## Protected CORE paths

| Manifest path | Ownership |
| --- | --- |
| `app/Cms` | CMS engines and shared domain services |
| `app/Filament` | Core administration resources and UI |
| `app/Http` | Core HTTP controllers, middleware, and requests |
| `app/Jobs` | Core queued jobs |
| `app/Models` | Core persistence models |
| `app/Policies` | Core authorization policies |
| `app/Providers` | Core and extension bootstrap providers |
| `database/migrations` | Core schema migrations |
| `resources/css` | Core styles and build inputs |
| `resources/js` | Core JavaScript and build inputs |
| `resources/views/cms` | Core storefront views |
| `resources/views/filament` | Core Filament views |
| `routes/web.php` | Core web routes |
| `routes/console.php` | Core Artisan commands and schedule |
| `config/cms.php` | CMS configuration |
| `bootstrap/app.php` | Laravel application bootstrap |
| `bootstrap/providers.php` | Provider registration |
| `composer.json` | PHP dependency contract |
| `artisan` | Artisan entry point |
| `public/index.php` | HTTP entry point |
| `public/favicon.svg` | Bundled CMS fallback browser icon |

Manifest directory entries cover their protected descendants according to the manifest's checksums and verifier rules. Do not infer that unlisted neighboring paths are protected.

## Editable project paths

| Project path | Supported use |
| --- | --- |
| `app/Project` | Project-owned PHP source; not auto-discovered by the provider |
| `config/project.php` | Project configuration merged under the `project` key |
| `routes/project.php` | Project routes loaded by the provider |
| `database/project-migrations` | Project migrations registered with Laravel's migrator |
| `database/project-seeders` | Project-owned seeder files; not auto-run by the provider |
| `resources/themes/<theme>` | Trusted project Blade views exposed as `theme::` |
| `tests/Project` | Project regression tests |

`ProjectExtensionServiceProvider` is registered in protected `bootstrap/providers.php`. At boot, it loads only the four extension points described above: config, routes, migrations, and the configured theme directory. `project.theme` defaults to `default` and is limited to letters, numbers, `_`, and `-`. A minimal working project setup is in [PROJECT_SETUP.md](PROJECT_SETUP.md).

## Verify against the trusted release manifest

Run from the project root:

```bash
php artisan cms:core:verify
```

This command reads `core-manifest.json` and reports modified, missing, unexpected protected files, or manifest errors. It does not change files. A non-zero result blocks release packaging or deployment until the cause is resolved. Project-owned additions and `config/project.php` / `routes/project.php` are outside the protected checksum inventory.

Treat a manifest as trusted only when it comes from the approved upstream release source/commit. For an upgrade, verify against that approved release manifest. Never regenerate a derived project's manifest to bless local core changes. `php artisan cms:core:manifest` is a maintainer operation for local/testing work or an approved clean release snapshot; it is not an upgrade or repair command for derived sites. Do not change the release manifest as part of project customization.

## Customization boundary

Supported project customization is limited to the documented paths and provider behavior above. The project provider does not offer arbitrary provider discovery, module/plugin loading, a core class replacement registry, automatic project seeder execution, or project route/controller replacement. Set `project.theme` in `config/project.php` to one directory name and place trusted templates at `resources/themes/<theme>/<view>.blade.php`; allowed view names are exactly `home`, `detail`, `catalog`, `term`, and `search`. Theme names must match `[A-Za-z0-9_-]+` and cannot contain paths or namespace syntax. Missing directories, missing individual views, or invalid names never block application bootstrap: the resolver uses the matching `cms.<view>` core template. The five view keys resolve independently. The view data and response headers remain the core contract. Theme templates should extend/include core partials where appropriate and must preserve escaping, media URL authorization, SEO/schema output, canonical URLs, and form authorization. A theme does not override routes or CMS services. A published page assigned as homepage owns the single locale canonical in UrlRegistry: `/` for `vi` and `/en` for `en`. Its slug paths and prior aliases redirect directly to that root while retaining query parameters. Replacing a homepage restores the prior page's published detail path as canonical and assigns the root to the replacement. Breadcrumbs, canonical metadata, hreflang, and sitemap entries read those same registry paths. Ordinary content does not require project routes.

Core and the five storefront theme views receive `$siteBranding` with `name`, `alt`, `logo`, `dark_logo`, and `favicon`. Branding image settings are public Media Library IDs validated server-side; URL resolution uses the shared `MediaUrl` service and rejects private, inactive, or unsupported media. Uploaded media records use the `active` status. URLs include the media version for browser cache busting when an image is replaced. Use the shared `cms.branding` partial in trusted project layouts. Empty logo settings render the configured site name; empty favicon settings use the bundled, manifest-protected `public/favicon.svg`. Admin branding is driven by the same settings. Branding resolution reads settings directly, so replacements and removals are visible on the next render without a stale application cache.

Project PHP, routes, migration code, and Blade templates are trusted deployed code reviewed by the project team. Admin-entered PHP, Blade, JavaScript, or SQL is not a supported extension mechanism. Keep authorization server-side and use existing CMS workflows and services where they meet the project need.

For upstream installation and upgrade procedure, see [CORE_UPGRADE.md](CORE_UPGRADE.md). For deployment gates, see [DEPLOYMENT.md](DEPLOYMENT.md).

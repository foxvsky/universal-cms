# Universal CMS core ownership and project extensions

## Ownership classes

| Class | Current paths | Rule |
|---|---|---|
| CORE | `app/Cms`, `app/Models`, `app/Http`, `app/Filament`, `app/Providers`, `bootstrap`, `config/cms.php`, `database/migrations`, `routes/web.php`, `routes/console.php`, `resources/views/cms`, `resources/views/filament`, `resources/js`, `resources/css`, `composer.json` | Shared engine and contracts. Changes belong in Universal CMS and are checksum-protected. |
| PROJECT | `app/Project`, `config/project.php`, `routes/project.php`, `database/project-migrations`, `database/project-seeders`, `resources/themes/<theme>`, `tests/Project` | Project-owned paths loaded by `ProjectExtensionServiceProvider` where supported. Project providers/seeders remain explicitly registered/run by the project. |
| SHARED CONTRACT | `app/Cms/Extension/TrustedExtension.php`, `app/Cms/Extension/ExtensionRegistry.php`, `app/Cms/Rendering/ComponentRegistry.php`, `app/Cms/Core/ModuleManifest.php`, `config/cms.php` extension/module keys, Laravel provider/event APIs | Stable integration boundary only to the extent implemented by those interfaces. Contract changes require a core release. |
| GENERATED/LOCAL | `.env*` except `.env.example`, `.agents`, `.codex`, `vendor`, `node_modules`, `public/build`, `bootstrap/cache`, `storage` runtime content, logs, backups, QA/restore data, `core-manifest.json` | Never include secrets, runtime data, local tooling, or generated artifacts in protected checksums or release ZIP. |

The table classifies the current repository. It is not an automatic ownership detector; `core-manifest.json` is the concrete protected-file inventory.

## Supported extension points

- Trusted PHP extensions implement `App\Cms\Extension\TrustedExtension`, are listed in `config('cms.extensions')`, and expose named callable components through `ExtensionRegistry`. They are deployed code, never admin-authored code.
- Module declarations in `config/cms.php` are validated by `ModuleManifest` for enabled state, dependencies and cycles. They do not currently discover or boot arbitrary module providers.
- `ComponentRegistry` is the supported rendering seam for built-in and trusted extension components.
- Laravel service providers and events are available. Register a project provider through Laravel's provider configuration; use framework events/interfaces actually present in the codebase. Core publication audit hooks are synchronous listeners in `AppServiceProvider`; do not assume all events are after-commit.
- `ProjectExtensionServiceProvider` merges `config/project.php` under the `project` config key, loads `routes/project.php`, registers `database/project-migrations`, and exposes the configured theme directory under the `theme::` Blade namespace. `project.theme` selects the directory and defaults to `default`. Theme files are trusted deployed Blade code; this is not a user-authored template facility.
- `database/project-seeders` is not auto-run. Projects must invoke or register their seeders explicitly.

Do not override a core class by shadowing its namespace or copying core views into project paths. Such overrides are not supported.

## Protected manifest

`core-manifest.json` contains `core_version`, `release_commit`, protected relative paths and SHA-256 checksums. It excludes itself and generated/local paths. `cms:core:verify` is read-only and reports modified, missing and unexpected files under protected paths. It exits non-zero on drift. It never writes, overwrites or deletes files.

`cms:core:manifest` is restricted to `local` and `testing`. Generate it only after producing a clean release snapshot. In a derived site, keep the upstream manifest unchanged and use project-owned paths for customizations.

## Upgrade workflow

1. Record the current Universal CMS commit/tag and verify its manifest. Back up database and media; verify backup checksums and rehearse restoration in isolated staging.
2. Build an isolated staging install from the approved upstream tag. Preserve the project's configuration, extension code and data separately.
3. Fetch the approved upstream release/tag; inspect the release diff and resolve conflicts manually. Never auto-overwrite project changes.
4. Compare the current manifest and project diff. Move industry code to project extension paths; submit core fixes upstream.
5. Apply reviewed migrations to staging, run the full suite and project tests, verify the new manifest, and check public/admin workflows.
6. Deploy only after owner approval. Retain the old release and tested backup. Roll back code to the previous tag and restore data only using the rehearsed plan; do not assume down migrations are safe.

## Release check

Run `php artisan cms:core:verify` from the exact release snapshot before packaging. A non-zero exit blocks the release check.

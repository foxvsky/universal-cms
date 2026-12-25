# Coding standards
- PSR-4, strict types for new domain code, Laravel conventions, PHP enums for state, DTOs typed, DI via ServiceProvider. Use small action/service classes and scoped repositories only when useful, no generic repository over every Eloquent model.
- Filament resource split schema/table/action by domain where beneficial; localization keys, policy checks, responsive accessible forms, no secrets in public Livewire state.
- Validation FormRequest/Filament + domain invariants reused by CLI/API. Database constraints for uniqueness and integrity, transactions with proper row/version locks. Never user-defined raw SQL.
- Eager load relationships, paginate, select required fields, N+1 check. Store money decimals and UTC timestamps, display locale timezone/currency. Stable UUID public refs, stable morph map, keys snake_case, class PascalCase.
- Use versioned JSON schemas for editor, component props, settings, theme and condition rules; migrate at read/write only through tested migrator. Reject unknown properties or explicitly preserve with compatible schema.
- Blade escaped output default; raw output only SafeHtml renderer. JS modules Vite; initialize each component once, dispose on navigation, reduced motion, no dynamic script from DB. Tailwind global tokens mapped to validated CSS vars.
- Jobs idempotent, timeout shorter than retry window, bounded retry/exponential backoff; structured redacted logs and correlation IDs. No remote I/O in DB transaction. Test failure recovery.
- Pint formatting, Pest tests, PHPStan/Larastan baseline tracked without blindly suppressing errors. Commit small coherent changes, avoid unrelated formatting. Update docs/test evidence for every changed contract.
- Dependency selection: inspect package official docs/source and composer constraints; pin lockfile after resolution; license/audit review; verify PHP GD/Imagick, intl, mbstring, PDO, fileinfo and required codecs; optional FFmpeg/PDF tools capability gate.

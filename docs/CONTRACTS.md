# Contracts (logical API; names proposed, not implemented)
All DTOs immutable or versioned and validated, use DI, exceptions mapped to consistent validation/404/403/409. PHP signatures below conceptual, align with actual implementation. No raw Request in domain services. Use enums for status.

| Contract / interface | Methods / essential behavior |
|---|---|
| ModuleProvider | manifest(): ModuleManifest; register(Registry): void; boot(): void; dependency graph and capabilities |
| SettingsRepository | get(key, default), set(key, value, actor, expectedVersion), group(name), reset(key), exportPublicConfig(); secret read separate authorized service |
| ContentService | create(type, locale, data, actor); saveDraft(id,locale,expectedVersion, data); publish(id,locale,revision,expectedVersion); archive; restoreDraft; publishedView(id,locale) |
| ContentTypeRegistry | register(type, capabilities, fields, projectionAdapter), resolve(type); alias fixed in code/schema |
| FieldRegistry | define(type, validator, serializer, projector, editorSchema); validate & normalize field values |
| TaxonomyService | assign(revision, terms), moveTerm(term,parent), termsFor(publishedContext) |
| RelationshipService | link(revision,target,kind), resolve(context,QuerySpec), exclude private and self |
| QueryEngine | execute(QuerySpec,PublicContext): PaginatedResult; validate limits, filters, order; adapters only registered |
| MediaManager | upload(stream,UploadSpec,actor): MediaRef; replace(id,stream,expectedVersion); attach(ref,owner,role); trash/restore |
| StorageAdapter | capabilities(); write(key,stream,metadata), read(key), exists(key), delete(key), checksum(key), temporaryUrl(key,expiry) optional |
| CdnAdapter | publicUrl(objectKey,profile), invalidate(paths) optional, signedUrl(key,expiry) optional; no implicit public fallback for private |
| MediaUrlResolver | resolve(MediaRef,preset?,context): MediaView; signed(ref,actor,expiry); fallback known placeholder or original only when safe |
| ThumbnailService | enqueue(mediaId,presetId,version); regenerate; variant status/read; idempotent job key |
| UrlRegistry | normalize(path), reserve(TargetRef,path), changeCanonical(target,path), resolve(path): RouteResolution, generate(target,locale), audit() |
| SeoResolver | resolve(PublicContext): SeoView; sitemap chunks from canonical published routes; JSON-LD whitelist |
| ComponentRegistry | register(key, schema, renderer, allowedContexts, dependencies); render(ComponentSpec,RenderContext): SafeHtml |
| ShortcodeParser | parse(text): AST, validate(AST), render via ComponentRegistry; unknown tokens escaped; depth/length capped |
| BindingResolver | resolve(allowedPath,RenderContext): scalar/MediaRef/TargetRef; no method invocation or arbitrary property traversal |
| ThemeRegistry | register(manifest), active(), template(key), declaredAreas(), tokens(); allowlist known views |
| LayoutResolver / TemplateResolver | resolve(context, theme): ResolvedLayout/Template; per-property inheritance; deterministic tie-breaking |
| ConditionsEvaluator | evaluate(rule, context): bool; bounded AST, deny unknown; no raw code |
| SliderDataProvider | resolve(registered source, QuerySpec, context): iterable SlideView; uses QueryEngine |
| SearchAdapter | upsert(PublicProjection), remove(id,locale), search(QuerySpec); enforce public results recheck |
| FormService | render(version), submit(version,validatedInput,idempotencyKey,context); confirm consent, throttling, private upload |
| NotificationChannel | deliver(NotificationEnvelope): DeliveryResult; idempotency/retry, redaction |
| ImportAdapter | validate(mapping,source), dryRun(), importBatch(checkpoint), rollback(run) where safe |
| BackupAdapter | create(manifest), verify(checksum), restore(stagedTarget); operator authorization |

## DTO shapes & constraints
- TargetRef {type: stable alias, id: UUID or internal ID, locale}; no FQCN in database or public payload.
- QuerySpec {source registered type, terms[], fieldFilters[], ids[], relationKind?, search?, priceRange?, order enum, direction, limit<=100, page>=1}; allowlisted filter fields/ops, AND/OR bounded (max 20 predicates), stable secondary id sort. No raw SQL, arbitrary sort column, unlimited query or unbounded random. Public context independent of user form input. Listing uses typed fields and published projections.
- MediaRef {id, preset?, altOverride?}; MediaView {url nullable, width,height,alt,srcset,visibility,status}. Only ready variants; if pending show authorized fallback and optionally enqueue deduped job.
- ComponentSpec {key, schemaVersion, props, slots[]}; no raw view path. RenderContext {target?, publishedRevision?, locale, previewGrant?, roleVisibility, themeKey, layoutKey, conditions, dependencyCollector}. SafeHtml must originate from escaping/sanitizing trusted renderer, not arbitrary string.
- RouteResolution {kind canonical|redirect|not_found|gone, target?, location?, status}; 301/302/307/308 explicit support by policy, default 301 for permanent rename, 410 only intentional. Avoid open redirects; external target explicit privileged allowlisted scheme/host.
- SeoView {title,description,canonical,robots,og,twitter,schema[],hreflang[],breadcrumbs[]}; absolute URLs canonical host validated; no fabricated ratings/offers.
- EventEnvelope {id,type,version,occurredAt,actorId?,target,revision?,correlationId}; no secrets/PII in payload by default. At-least-once processing, unique event id per consumer.
- Error body API {code,message,errors?,correlation_id}; pagination {data,meta,links}; version /api/v1; never expose draft by public route.

## Events
ContentDraftSaved, ContentPublished, ContentUnpublished, ContentTrashed, ContentRestored, UrlCanonicalChanged, MediaUploaded, MediaVersionChanged, MediaVariantReady, MediaMigrated, SettingsChanged, ThemeActivated, ComponentChanged, TaxonomyChanged, FormSubmitted, LeadStateChanged. Domain transaction persists outbox event; queue consumer uses idempotency, retry/backoff and dead-letter/failed_jobs. Events are not a replacement for synchronous authorization or projection integrity.

## Example public API
GET /api/v1/products, /posts, /pages, /content/{type}/{id}, /search, /terms/{taxonomy}; public scope/pagination. POST /api/v1/forms/{key}/submissions rate limited. Authorized admin management API deferred until explicit permission matrix and tests; Sanctum tokens scoped, revocable. /admin, /api, /storage, /build, /health, /login, /logout, /install, /.well-known, /sitemap.xml, /robots.txt reserved; route prefixes configurable only via deployment.

## V0.3-dev current content write contract
ContentService::saveDraft signature unchanged, returns Content identity; ContentDetails::read(Content) supplies authoritative detail attributes for authorized edit/read use, ContentDetails::write is internal to the locked save transaction. No writes to legacy subtype columns. Revision snapshot format remains flat, retaining prior keys including nullable SKU/price for nonproducts. PublishedContent is the only public content source. Do not serialize draft detail values into public endpoints.

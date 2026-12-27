# Database logical schema
Chưa có migration. MySQL 8 target; InnoDB, utf8mb4, UTC timestamps. BIGINT unsigned PK trừ UUID public/media key; exact normalized route key binary collation. Foreign keys where concrete; polymorphic morph map stable alias, explicit existence/type check. JSON for configuration/versioned nodes, never only JSON for sortable/filterable values. Decimal(19,4) prices, currency char(3), no floats. Index and FK naming explicit. Every mutable table timestamps; soft delete where specified. PII retention governed by settings.

## Core / operations
| Table | Main columns (besides id/timestamps) | Constraints/index |
|---|---|---|
| users | name,email,password,active,locale,avatar_media_id,lock_version | unique email; sensitive hidden |
| roles,permissions,model_has_roles,model_has_permissions,role_has_permissions | package schema verified at implementation | guard and pivot uniqueness |
| settings | key,group,type,value_json,encrypted_value,is_secret,version | unique key; secret never in value_json |
| setting_revisions | setting_id,actor_id,redacted_diff,version | unique setting/version |
| modules | key,version,enabled,config_json | unique key |
| feature_flags | key,enabled,config_json | unique key |
| activity_log,login_logs | actor,action,subject_alias/id,outcome,redacted_context | actor/date, subject/date |
| outbox_events | event_key,type,payload,occurred_at,processed_at,attempts,next_attempt_at | unique event_key; status/time |
| jobs,failed_jobs,job_batches,cache,cache_locks,sessions,personal_access_tokens | framework/package schema | verify versions |
| backup_records | storage_profile_id,key,checksum,manifest,status,expires_at | status/time |
| health_checks | key,status,details_redacted,checked_at | key/time |
| import_runs,import_rows | type,source_hash,status,checkpoint,errors,actor_id,source_key,target_id | unique run/source_key |
| notifications,notification_logs,webhook_endpoints,webhook_deliveries | channel,recipient redacted,template,endpoint,encrypted_secret,event_id,status,attempt | delivery idempotency, retry index |

## Content
| Table | Main columns | Constraints/index |
|---|---|---|
| content_types | key,label,capabilities_json,schema_version,enabled | unique key; reserved built-ins |
| contents | type_id,uuid,author_id,parent_id,lock_version,deleted_at | unique uuid; type,parent |
| content_locales | content_id,locale,draft_revision_id,published_revision_id,state,publish_at,unpublish_at,lock_version | unique content/locale; state/date |
| content_revisions | content_locale_id,revision_no,title,slug,excerpt,body_json,seo_json,layout_json,type_data_json,author_id,schema_version | unique locale/revision_no; immutable |
| published_contents | content_locale_id,content_id,type_id,locale,revision_id,title,slug,excerpt,body_json,featured_media_id,featured,published_at | unique content_locale; type/locale/published_at, title |
| products | content_id,sku | unique content; unique normalized SKU |
| published_products | content_locale_id,sku,price,sale_price,currency,availability,brand_term_id | unique locale; price,SKU |
| product_variants | content_id,variant_key,sku,options_json,price,availability,revision_id | unique revision/variant_key; validate SKU scope |
| taxonomy_definitions | key,hierarchical,content_types_json | unique key |
| terms | taxonomy_id,parent_id,key,deleted_at | unique taxonomy/key; ancestor validation |
| term_locales | term_id,locale,title,slug,description,media_id,seo_json,layout_json | unique term/locale |
| revision_terms | revision_id,term_id,is_primary | unique revision/term; one primary per relevant taxonomy enforced transaction |
| published_terms | content_locale_id,term_id,is_primary | unique locale/term; term/locale |
| field_groups | key,label,conditions_json,sort_order | unique key |
| field_definitions | group_id,key,type,validation_json,options_json,flags_json,version | unique group/key; stable field ID |
| revision_field_values | revision_id,field_id,value_json | unique revision/field |
| published_field_values | content_locale_id,field_id,ordinal,type,value_text,value_number,value_date,value_bool,reference_id | index field+typed value+locale; unique locale/field/ordinal |
| content_relations | revision_id,target_content_id,kind,sort_order,reciprocal | unique revision/target/kind |
| content_blocks | key,content_id | unique key, content revision workflow |
| content_dependencies | owner_alias/id/revision,dependency_alias/id,kind | indexes both directions; deduplicate |
| editor_profiles | key,allowed_nodes_json,allowed_components_json | unique key |
Draft revision captures all fields, terms, links and SEO. Publish copies typed projections transactionally. Product variant stock here catalog metadata, not transactional inventory. Primary term deterministic for breadcrumb & path. Categories/tags/brands are taxonomies, not separate overlapping engines. Page/post use contents with type-specific validated metadata; page parent immutable relationship rules (no cycles). Revision pointers must belong to matching locale. Restore creates a new draft from old revision; no overwrite history.

## Media
| Table | Main columns | Constraints/index |
|---|---|---|
| storage_profiles | key,driver,config_json,encrypted_credentials,visibility,active | unique key; immutable origin identity when used |
| cdn_profiles | key,storage_profile_id,driver,base_url,config_json,encrypted_credentials,active | unique key |
| media_folders | parent_id,name,sort_order | tree cycle check |
| media | uuid,folder_id,storage_profile_id,object_key,original_name,mime,size,sha256,width,height,visibility,alt,caption,focal_x,focal_y,version,status,deleted_at | unique uuid; profile/key unique; checksum index |
| media_presets | key,width,height,mode,format,quality,watermark_media_id,version,auto | unique key |
| media_preset_assignments | scope_type,scope_key,preset_id | unique scope/preset |
| media_variants | media_id,media_version,preset_id,preset_version,storage_profile_id,object_key,status,width,height,checksum | unique media/version/preset/version |
| media_usages | media_id,owner_alias,owner_id,revision_id,role,sort_order | owner/role; media index; stable uniqueness incl nullable scope normalization |
| media_processing_jobs,media_migration_jobs,cdn_invalidation_logs | subject_id,idempotency_key,state,attempts,error_redacted,checkpoint | unique idempotency_key |
Use media_usages as common content_media relation, not redundant pivot. Media replacement stage new object before atomically switching pointer; retain old version until grace/cleanup. Migration copy+checksum before update, then cleanup asynchronously. Private signed path never materialized in public rich text.

## URL / SEO
| Table | Main columns | Constraints/index |
|---|---|---|
| url_patterns | scope_type,scope_key,locale,pattern,version | unique scope/locale |
| url_registry | normalized_path,kind,target_alias,target_id,locale,redirect_target_id,external_target,status_code,active,created_by | unique normalized_path globally; canonical identity unique via dedicated canonical binding |
| canonical_urls | target_alias,target_id,locale,route_id | unique target/locale and route_id |
| url_history | target_alias,target_id,locale,old_route_id,new_route_id,reason | target/date |
| url_404_logs | normalized_path,day,hits,last_seen_at,referrer_host | unique path/day; no raw sensitive query |
| seo_templates | scope_type,scope_key,locale,meta_json | unique scope/locale |
| seo_meta | owner_alias/id,locale,public_revision_id,meta_json | derived published SEO for content, explicit for terms; unique owner/locale |
| seo_audits | target_alias/id,check_key,severity,status,result_json | target/check |
Redirect old URL points to stable target canonical or allowed explicit URL; flatten chains, reject loops and reserved paths. Wildcards separate bounded rules evaluated after exact path, no regex user code. Public routes only for published entities. Path rename transaction includes registry/history and invalidation event. DB uniqueness handles races; return conflict instead of overwriting.

## Appearance, marketing
| Tables | Columns and constraints |
|---|---|
| themes,theme_settings | key/version/manifest, active theme singleton setting; typed tokens JSON |
| layouts,templates,layout_assignments,template_assignments | registry keys, scoped target/locale/priority, versioned validated config; unique scope/target/locale; deterministic precedence |
| widgets,widget_areas,widget_placements,sidebars | key/type/config JSON, area/sidebar reference, order, conditions; unique location keys |
| menus,menu_items,menu_assignments | key/locale, parent_id, linked target alias/id or validated custom URL, flags, sort, schedule; no parent cycle; unique location/locale |
| display_conditions | owner alias/id, versioned rule JSON, priority; allowlisted predicates |
| sliders,slider_items,slider_item_layers,slider_presets | unique slider key/locale, source/config JSON; items reference media roles or linked content, position, schedule; layers typed bounded |
| forms,form_versions,form_fields | unique key, immutable version, field key/type/rules/conditions, validated DAG |
| form_submissions,submission_files,leads,lead_events | form version, encrypted sensitive values, consent+UTM, state, actor, expiry; private files; idempotency token |
| consent_events | pseudonymous identifier, policy version, choices, timestamp, expiry; no unnecessary personal data |
| search_events,conversion_events | minimized event data, aggregated counts, TTL |
| popups,announcement_bars,experiment_configs | validated component config, schedule, conditions; P2 experiments |
| email_templates | key/locale, safe variable schema, body/version |
No DB-stored executable templates. Shortcode definitions are code registry; only optional presets and dependency usage persisted. Widget areas/menu locations declared by theme, DB stores assignments. Slider analytics, advanced video/PDF, experiment tables deferred until capability enabled. Notifications may use framework table.

## Integrity / migration order
Foundation accounts/settings/outbox → media profiles & media → content identity/revisions → terms/fields/relations/projections → URL registry/SEO → appearance → form/leads/consent → derived search/analytics/ops. Avoid circular FK by adding nullable revision pointers after revisions table exists. Migration batches tested on clean and upgrade fixtures; never drop customer columns without expand/contract and explicit migration plan. Seed only demo or required default records idempotently. Private content storage and production data not embedded in fixtures.

## Actual V0.3-dev schema override
The preceding tables are the V1 target, not current deployed schema. V0.3 implements an additive hybrid schema on the V0.2 migrations. For exact authoritative columns, compatibility constraints, backup and cutover see UPGRADE_V0.3.md. Each detail table uses content_id as PK/FK, no secondary ID. Published price remains in published_contents, copied from revision. Legacy subtype columns are frozen, not authoritative. No separate published_products table yet.

## Actual V0.4 URL/taxonomy extension (ADR-025)

`2026_01_18_000001_extend_url_registry_targets.php` extends the existing `url_registry` and `canonical_urls` tables. `url_registry.content_id` and `canonical_urls.content_id` remain nullable compatibility columns; new `target_kind`, `target_id`, and `locale` identify `content`, taxonomy, or archive targets. `url_registry.path` remains globally unique. `redirect_path` and `status_code` support flattened one-hop aliases. Existing rows are backfilled as content targets with their current paths intact. Default VI archive routes are registered only when their paths are free; English archive routes are reserved during explicit route-pattern apply. `2026_01_18_000002_add_term_landing_metadata.php` adds term description, public image media ID, SEO title and description. No migration was run against the shared dev database during this task. Rollback refuses while non-content target rows exist; export or migrate those rows first.

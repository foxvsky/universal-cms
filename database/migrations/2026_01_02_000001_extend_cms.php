<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
    Schema::create('content_types',function(Blueprint $t){$t->id();$t->string('key',64)->unique();$t->string('name',100);$t->string('pattern',240);$t->boolean('enabled')->default(true);$t->timestamps();});
    Schema::create('field_definitions',function(Blueprint $t){$t->id();$t->string('content_type',64);$t->string('key',64);$t->string('label',150);$t->string('field_type',24);$t->json('choices')->nullable();$t->boolean('required')->default(false);$t->boolean('is_public')->default(true);$t->unsignedInteger('sort')->default(0);$t->timestamps();$t->unique(['content_type','key']);});
    Schema::create('cms_templates',function(Blueprint $t){$t->id();$t->string('key',64)->unique();$t->string('name',100);$t->json('blocks');$t->timestamps();});
    Schema::create('cms_roles',function(Blueprint $t){$t->id();$t->string('key',64)->unique();$t->string('name',100);$t->json('permissions');$t->timestamps();});
    Schema::table('users',fn(Blueprint $t)=>$t->foreignId('cms_role_id')->nullable()->constrained('cms_roles')->restrictOnDelete());
    Schema::table('contents',function(Blueprint $t){$t->json('custom_fields')->nullable();$t->json('blocks')->nullable();$t->json('term_ids')->nullable();$t->string('template_key',64)->nullable();$t->string('locale',8)->default('vi');$t->uuid('translation_group')->nullable();$t->timestamp('schedule_at')->nullable();$t->unsignedBigInteger('scheduled_revision_id')->nullable();$t->unsignedBigInteger('scheduled_by')->nullable();$t->string('workflow',24)->default('draft');$t->unique(['translation_group','locale']);$t->index('schedule_at');});
    Schema::table('published_contents',function(Blueprint $t){$t->string('locale',8)->default('vi');$t->uuid('translation_group')->nullable();$t->index(['translation_group','locale']);});
    Schema::create('published_field_values',function(Blueprint $t){$t->id();$t->foreignId('published_content_id')->constrained('published_contents')->cascadeOnDelete();$t->string('field_key',64);$t->string('value_text',191)->nullable();$t->decimal('value_number',20,4)->nullable();$t->unique(['published_content_id','field_key']);$t->index(['field_key','value_text']);$t->index(['field_key','value_number']);});
    Schema::create('published_term_links',function(Blueprint $t){$t->foreignId('published_content_id')->constrained('published_contents')->cascadeOnDelete();$t->foreignId('term_id')->constrained('terms')->restrictOnDelete();$t->primary(['published_content_id','term_id']);});
    Schema::table('media',function(Blueprint $t){$t->boolean('is_private')->default(false);$t->unsignedBigInteger('owner_id')->nullable()->index();});
    Schema::table('widgets',fn(Blueprint $t)=>$t->json('conditions')->nullable());
    Schema::table('sliders',fn(Blueprint $t)=>$t->json('display_config')->nullable());
    Schema::create('cms_forms',function(Blueprint $t){$t->id();$t->string('key',64)->unique();$t->string('name',150);$t->json('fields');$t->boolean('enabled')->default(false);$t->string('consent_label',500);$t->unsignedSmallInteger('retention_days')->default(90);$t->timestamps();});
    Schema::create('cms_leads',function(Blueprint $t){$t->id();$t->foreignId('form_id')->constrained('cms_forms')->restrictOnDelete();$t->longText('payload');$t->string('status',20)->default('new');$t->timestamp('consented_at');$t->string('consent_text',500);$t->timestamp('expires_at')->index();$t->timestamps();});
    Schema::create('cms_404_logs',function(Blueprint $t){$t->id();$t->string('path',240)->unique();$t->unsignedBigInteger('hits')->default(1);$t->timestamp('last_seen_at');});
 }
 public function down():void {
    foreach(['cms_404_logs','cms_leads','cms_forms','published_term_links','published_field_values'] as $table)Schema::dropIfExists($table);
    Schema::table('sliders',fn(Blueprint $t)=>$t->dropColumn('display_config'));
    Schema::table('widgets',fn(Blueprint $t)=>$t->dropColumn('conditions'));
    Schema::table('media',fn(Blueprint $t)=>$t->dropColumn(['is_private','owner_id']));
    Schema::table('published_contents',function(Blueprint $t){$t->dropIndex(['translation_group','locale']);$t->dropColumn(['locale','translation_group']);});
    Schema::table('contents',function(Blueprint $t){$t->dropUnique(['translation_group','locale']);$t->dropIndex(['schedule_at']);$t->dropColumn(['custom_fields','blocks','term_ids','template_key','locale','translation_group','schedule_at','scheduled_revision_id','scheduled_by','workflow']);});
    Schema::table('users',fn(Blueprint $t)=>$t->dropConstrainedForeignId('cms_role_id'));
    foreach(['cms_roles','cms_templates','field_definitions','content_types'] as $table)Schema::dropIfExists($table);
 }
};

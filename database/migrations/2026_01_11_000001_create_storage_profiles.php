<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('storage_profiles',function(Blueprint $t){
   $t->id();
   $t->string('key',64)->unique();
   $t->string('driver',32); // local|s3|s3-compatible
   $t->json('config_json')->nullable();
   $t->text('encrypted_credentials')->nullable();
   $t->string('visibility',16)->default('private');
   $t->string('assigned_module',64)->nullable()->index();
   $t->boolean('active')->default(true);
   $t->timestamps();
  });
  Schema::create('cdn_profiles',function(Blueprint $t){
   $t->id();
   $t->string('key',64)->unique();
   $t->foreignId('storage_profile_id')->constrained('storage_profiles')->cascadeOnDelete();
   $t->string('driver',32)->default('cloudfront'); // cloudfront|custom|bunny
   $t->string('base_url');
   $t->json('config_json')->nullable();
   $t->text('encrypted_credentials')->nullable();
   $t->boolean('active')->default(true);
   $t->timestamps();
  });
  Schema::create('cdn_invalidation_logs',function(Blueprint $t){
   $t->id();
   $t->string('subject_type',32);
   $t->unsignedBigInteger('subject_id');
   $t->string('cdn_profile_key',64)->nullable();
   $t->json('paths')->nullable();
   $t->string('state',16)->default('pending');
   $t->unsignedInteger('attempts')->default(0);
   $t->text('error_redacted')->nullable();
   $t->timestamps();
   $t->index(['subject_type','subject_id']);
  });
  Schema::table('media',function(Blueprint $t){
   $t->foreignId('storage_profile_id')->nullable()->constrained('storage_profiles')->nullOnDelete();
  });
 }
 public function down(): void {
  Schema::table('media',function(Blueprint $t){$t->dropForeign(['storage_profile_id']);$t->dropColumn('storage_profile_id');});
  Schema::dropIfExists('cdn_invalidation_logs');
  Schema::dropIfExists('cdn_profiles');
  Schema::dropIfExists('storage_profiles');
 }
};

<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('media_presets',function(Blueprint $t){
   $t->string('format',16)->default('auto');
   $t->unsignedBigInteger('watermark_media_id')->nullable();
   $t->unsignedInteger('version')->default(1);
   $t->boolean('auto')->default(true);
  });
  Schema::table('media_presets',function(Blueprint $t){
   $t->foreign('watermark_media_id')->references('id')->on('media')->nullOnDelete();
  });
  Schema::table('media_variants',function(Blueprint $t){
   $t->string('checksum',64)->nullable();
  });
  Schema::create('media_preset_assignments',function(Blueprint $t){
   $t->id();
   $t->string('scope_type',64);
   $t->string('scope_key',128);
   $t->foreignId('preset_id')->constrained('media_presets')->cascadeOnDelete();
   $t->timestamps();
   $t->unique(['scope_type','scope_key','preset_id'],'preset_assignment_unique');
  });
 }
 public function down(): void {
  Schema::dropIfExists('media_preset_assignments');
  Schema::table('media_variants',function(Blueprint $t){$t->dropColumn('checksum');});
  Schema::table('media_presets',function(Blueprint $t){
   $t->dropForeign(['watermark_media_id']);
   $t->dropColumn(['format','watermark_media_id','version','auto']);
  });
 }
};

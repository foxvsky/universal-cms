<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('media_folders',function(Blueprint $t){
   $t->id();
   $t->unsignedBigInteger('parent_id')->nullable();
   $t->string('name',120);
   $t->unsignedInteger('sort_order')->default(0);
   $t->timestamps();
   $t->foreign('parent_id')->references('id')->on('media_folders')->nullOnDelete();
  });
  Schema::table('media',function(Blueprint $t){
   $t->foreignId('folder_id')->nullable()->constrained('media_folders')->nullOnDelete();
   $t->string('title')->nullable();
   $t->string('caption')->nullable();
   $t->unsignedSmallInteger('focal_x')->nullable();
   $t->unsignedSmallInteger('focal_y')->nullable();
   $t->unsignedInteger('version')->default(1);
   $t->string('status')->default('active');
   $t->timestamp('deleted_at')->nullable();
   $t->index('sha256','media_sha256_index');
  });
 }
 public function down(): void {
  Schema::table('media',function(Blueprint $t){
   $t->dropForeign(['folder_id']);
   $t->dropIndex('media_sha256_index');
   $t->dropColumn(['folder_id','title','caption','focal_x','focal_y','version','status','deleted_at']);
  });
  Schema::dropIfExists('media_folders');
 }
};

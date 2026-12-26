<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('menus',function(Blueprint $t){$t->string('locale')->default('vi');});
  Schema::create('menu_items',function(Blueprint $t){
   $t->id();
   $t->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
   $t->unsignedBigInteger('parent_id')->nullable()->constrained('menu_items','id')->nullOnDelete();
   $t->string('target');
   $t->json('flags')->nullable();
   $t->unsignedInteger('sort')->default(0);
   $t->timestamp('schedule')->nullable();
   $t->timestamps();
  });
  Schema::create('menu_assignments',function(Blueprint $t){
   $t->id();
   $t->string('location');
   $t->string('locale')->default('vi');
   $t->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
   $t->timestamps();
   $t->unique(['location','locale']);
  });
 }
 public function down(): void {
  Schema::dropIfExists('menu_assignments');
  Schema::dropIfExists('menu_items');
  Schema::table('menus',function(Blueprint $t){$t->dropColumn('locale');});
 }
};

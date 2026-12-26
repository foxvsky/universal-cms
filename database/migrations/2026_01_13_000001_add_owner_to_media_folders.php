<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  if (!Schema::hasColumn('media_folders','owner_id')) {
   Schema::table('media_folders',function(Blueprint $t){
    $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
   });
  }
 }
 public function down(): void {
  Schema::table('media_folders',function(Blueprint $t){$t->dropForeign(['owner_id']);$t->dropColumn('owner_id');});
 }
};

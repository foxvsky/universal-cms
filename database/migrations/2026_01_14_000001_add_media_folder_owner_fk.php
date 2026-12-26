<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};
return new class extends Migration {
 public function up(): void {
  // Repair: an earlier partially-applied run left the column without its FK on MySQL.
  if (DB::getDriverName() !== 'mysql') return;
  $exists = DB::selectOne("SELECT COUNT(*) AS c FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'media_folders' AND COLUMN_NAME = 'owner_id' AND REFERENCED_TABLE_NAME IS NOT NULL");
  if ((int)($exists->c ?? 0) === 0) {
   Schema::table('media_folders',function(Blueprint $t){
    $t->foreign('owner_id')->references('id')->on('users')->nullOnDelete();
   });
  }
 }
 public function down(): void {
  if (DB::getDriverName() === 'mysql') {
   Schema::table('media_folders',function(Blueprint $t){$t->dropForeign(['owner_id']);});
  }
 }
};

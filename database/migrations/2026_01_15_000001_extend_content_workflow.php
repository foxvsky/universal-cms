<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('contents',function(Blueprint $t){
   $t->timestamp('unpublish_at')->nullable();
   $t->timestamp('archived_at')->nullable();
   $t->timestamp('trashed_at')->nullable();
  });
  Schema::create('content_preview_grants',function(Blueprint $t){
   $t->id();
   $t->foreignId('content_id')->constrained()->cascadeOnDelete();
   $t->foreignId('revision_id')->constrained('content_revisions')->cascadeOnDelete();
   $t->string('token_hash',64)->unique();
   $t->foreignId('actor_id')->constrained('users')->cascadeOnDelete();
   $t->timestamp('expires_at');
   $t->timestamps();
   $t->index('expires_at');
  });
 }
 public function down(): void {
  Schema::dropIfExists('content_preview_grants');
  Schema::table('contents',function(Blueprint $t){$t->dropColumn(['unpublish_at','archived_at','trashed_at']);});
 }
};

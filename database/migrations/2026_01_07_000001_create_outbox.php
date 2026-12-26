<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('cms_outbox',function(Blueprint $t){$t->id();$t->string('event');$t->json('payload');$t->string('status')->default('pending');$t->unsignedInteger('attempts')->default(0);$t->timestamp('last_attempt_at')->nullable();$t->timestamps();});
 }
 public function down(): void {Schema::dropIfExists('cms_outbox');}
};

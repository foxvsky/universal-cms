<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('login_histories',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained('users')->cascadeOnDelete();$t->string('ip_address',45)->nullable();$t->text('user_agent')->nullable();$t->timestamps();});
 }
 public function down(): void {Schema::dropIfExists('login_histories');}
};

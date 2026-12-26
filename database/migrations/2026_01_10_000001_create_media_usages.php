<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('media_usages',function(Blueprint $t){
   $t->id();
   $t->foreignId('media_id')->constrained('media')->cascadeOnDelete();
   $t->string('owner_alias',64);
   $t->unsignedBigInteger('owner_id');
   $t->unsignedBigInteger('revision_id')->nullable();
   $t->string('role',32)->default('representative');
   $t->unsignedInteger('sort_order')->default(0);
   $t->timestamps();
   $t->index(['owner_alias','owner_id']);
   $t->unique(['media_id','owner_alias','owner_id','revision_id','role'],'media_usages_unique');
  });
 }
 public function down(): void {Schema::dropIfExists('media_usages');}
};

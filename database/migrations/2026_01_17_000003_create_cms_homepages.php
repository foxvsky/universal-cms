<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_homepages', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 8)->unique();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_homepages');
    }
};

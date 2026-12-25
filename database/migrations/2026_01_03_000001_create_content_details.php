<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Separate schema and data migrations: MySQL DDL is not transactional.
        foreach (['products', 'posts', 'pages', 'custom_entries'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->foreignId('content_id')->primary()->constrained('contents')->cascadeOnDelete();
                $t->text('excerpt')->nullable();
                $t->longText('body')->nullable();
                $t->string('layout')->default('boxed');
                $t->json('custom_fields')->nullable();
                $t->json('blocks')->nullable();
                $t->string('template_key', 64)->nullable();
                $t->foreignId('hero_media_id')->nullable()->constrained('media')->restrictOnDelete();
                $t->foreignId('hero_mobile_media_id')->nullable()->constrained('media')->restrictOnDelete();
                if ($table === 'products') {
                    $t->string('sku')->nullable()->unique();
                    $t->decimal('price', 19, 4)->nullable()->index();
                }
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Old columns are frozen after cutover; rollback would lose newer drafts.
        throw new \RuntimeException('Hybrid migration is forward-only. Restore a verified pre-upgrade backup instead.');
    }
};

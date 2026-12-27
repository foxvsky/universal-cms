<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('url_registry', function (Blueprint $table): void {
            $table->foreignId('content_id')->nullable()->change();
            $table->string('target_kind', 24)->default('content')->after('content_id');
            $table->unsignedBigInteger('target_id')->nullable()->after('target_kind');
            $table->string('locale', 8)->default('vi')->after('target_id');
            $table->string('redirect_path', 240)->nullable()->after('canonical');
            $table->unsignedSmallInteger('status_code')->default(301)->after('redirect_path');
            $table->index(['target_kind', 'target_id', 'locale'], 'url_registry_target_locale_index');
        });

        DB::table('url_registry')->whereNull('target_id')->update([
            'target_kind' => 'content',
            'target_id' => DB::raw('content_id'),
        ]);
        foreach (DB::table('url_registry')->whereNotNull('content_id')->get(['id', 'content_id']) as $route) {
            $locale = DB::table('contents')->where('id', $route->content_id)->value('locale') ?? 'vi';
            DB::table('url_registry')->where('id', $route->id)->update(['locale' => $locale]);
        }

        Schema::table('canonical_urls', function (Blueprint $table): void {
            $table->foreignId('content_id')->nullable()->change();
            $table->string('target_kind', 24)->default('content')->after('content_id');
            $table->unsignedBigInteger('target_id')->nullable()->after('target_kind');
            $table->string('locale', 8)->default('vi')->after('target_id');
            $table->unique(['target_kind', 'target_id', 'locale'], 'canonical_target_locale_unique');
        });
        DB::table('canonical_urls')->update([
            'target_kind' => 'content',
            'target_id' => DB::raw('content_id'),
        ]);
        foreach (DB::table('canonical_urls')->whereNotNull('content_id')->get(['id', 'content_id']) as $canonical) {
            $locale = DB::table('contents')->where('id', $canonical->content_id)->value('locale') ?? 'vi';
            DB::table('canonical_urls')->where('id', $canonical->id)->update(['locale' => $locale]);
        }

        foreach ([['post_archive', 1, '/tin-tuc'], ['product_archive', 2, '/san-pham']] as [$kind, $id, $path]) {
            if (DB::table('url_registry')->where('path', $path)->exists()) {
                continue;
            }
            $routeId = DB::table('url_registry')->insertGetId([
                'path' => $path, 'content_id' => null, 'target_kind' => $kind, 'target_id' => $id,
                'locale' => 'vi', 'canonical' => true, 'status_code' => 301,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('canonical_urls')->insert([
                'content_id' => null, 'target_kind' => $kind, 'target_id' => $id,
                'locale' => 'vi', 'route_id' => $routeId,
            ]);
        }
    }

    public function down(): void
    {
        if (DB::table('url_registry')->where('target_kind', '!=', 'content')->exists()
            || DB::table('canonical_urls')->where('target_kind', '!=', 'content')->exists()) {
            throw new RuntimeException('URL target mới tồn tại; cần export/migrate taxonomy và archive routes trước khi rollback.');
        }
        Schema::table('canonical_urls', function (Blueprint $table): void {
            $table->dropUnique('canonical_target_locale_unique');
            $table->dropColumn(['target_kind', 'target_id', 'locale']);
        });
        Schema::table('url_registry', function (Blueprint $table): void {
            $table->dropIndex('url_registry_target_locale_index');
            $table->dropColumn(['target_kind', 'target_id', 'locale', 'redirect_path', 'status_code']);
        });
        Schema::table('canonical_urls', fn (Blueprint $table) => $table->foreignId('content_id')->nullable(false)->change());
        Schema::table('url_registry', fn (Blueprint $table) => $table->foreignId('content_id')->nullable(false)->change());
    }
};

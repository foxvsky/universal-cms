<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $fields = ['excerpt', 'body', 'layout', 'custom_fields', 'blocks', 'template_key',
            'hero_media_id', 'hero_mobile_media_id', 'created_at', 'updated_at'];

        DB::transaction(function () use ($fields) {
            DB::table('contents')->orderBy('id')->chunkById(200, function ($rows) use ($fields) {
                foreach ($rows as $row) {
                    $table = match ($row->type) {
                        'product' => 'products',
                        'post' => 'posts',
                        'page' => 'pages',
                        default => 'custom_entries',
                    };
                    $columns = $table === 'products' ? [...$fields, 'sku', 'price'] : $fields;
                    // Copy raw database values including JSON. Never overwrite a newer detail row.
                    if (!DB::table($table)->where('content_id', $row->id)->exists()) {
                        DB::table($table)->insert(['content_id' => $row->id] +
                            array_intersect_key((array) $row, array_flip($columns)));
                    }
                }
            });

            foreach (['products' => 'product', 'posts' => 'post', 'pages' => 'page', 'custom_entries' => null] as $table => $type) {
                $expected = DB::table('contents')->when($type !== null,
                    fn ($q) => $q->where('type', $type),
                    fn ($q) => $q->whereNotIn('type', ['product', 'post', 'page']));
                $missing = (clone $expected)->whereNotExists(fn ($q) =>
                    $q->selectRaw('1')->from($table)->whereColumn("$table.content_id", 'contents.id'))->exists();
                if ($missing || $expected->count() !== DB::table($table)->count()) {
                    throw new \RuntimeException("Hybrid backfill integrity check failed for $table");
                }
            }
        });
    }

    public function down(): void
    {
        throw new \RuntimeException('Hybrid backfill is forward-only. Restore a verified pre-upgrade backup instead.');
    }
};

<?php

use App\Cms\Routing\UrlRegistry;
use App\Models\{Content, PublishedContent};
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('cms_homepages')->orderBy('locale')->get(['locale', 'content_id']) as $assignment) {
            $content = Content::query()->find((int) $assignment->content_id);
            $published = PublishedContent::query()->where('content_id', (int) $assignment->content_id)->where('type', 'page')->first();
            if (! $content || ! $published || (string) $published->locale !== (string) $assignment->locale) {
                continue;
            }

            app(UrlRegistry::class)->assignHomepage($content, (string) $assignment->locale);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Homepage UrlRegistry canonicalization is forward-only; restore the matching pre-upgrade database backup to roll back.');
    }
};

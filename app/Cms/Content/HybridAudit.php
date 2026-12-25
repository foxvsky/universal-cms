<?php

namespace App\Cms\Content;

use Illuminate\Support\Facades\DB;

final class HybridAudit
{
    /** Read-only; audit with writers stopped for a consistent count. */
    public function report(): array
    {
        $report = [];
        foreach (['products' => 'product', 'posts' => 'post', 'pages' => 'page', 'custom_entries' => null] as $table => $type) {
            $expected = DB::table('contents')->when($type !== null,
                fn ($q) => $q->where('type', $type),
                fn ($q) => $q->whereNotIn('type', ['product', 'post', 'page']));
            $missing = (clone $expected)->whereNotExists(fn ($q) =>
                $q->selectRaw('1')->from($table)->whereColumn("$table.content_id", 'contents.id'))->count();
            $matched = $expected->whereExists(fn ($q) =>
                $q->selectRaw('1')->from($table)->whereColumn("$table.content_id", 'contents.id'))->count();
            $actual = DB::table($table)->count();
            $report[$table] = ['expected' => $matched + $missing, 'actual' => $actual,
                'missing' => $missing, 'unexpected' => $actual - $matched];
        }
        return $report;
    }
}

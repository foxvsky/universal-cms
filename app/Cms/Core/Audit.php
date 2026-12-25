<?php
namespace App\Cms\Core;
use Illuminate\Support\Facades\DB;
final class Audit {
    public static function record(string $action, string $subject, int|string $id, ?int $actor=null): void {
        DB::table('cms_audit')->insert(['action'=>$action,'subject'=>$subject,'subject_id'=>(string)$id,'actor_id'=>$actor,'created_at'=>now()]);
    }
}

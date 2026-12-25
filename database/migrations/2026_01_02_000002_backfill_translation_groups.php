<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
return new class extends Migration {
 public function up():void {
    DB::table('contents')->whereNull('translation_group')->orderBy('id')->chunkById(100,function($rows){
        foreach($rows as $row){
            $group=(string)Str::uuid();
            DB::table('contents')->where('id',$row->id)->update(['translation_group'=>$group,'locale'=>'vi','workflow'=>$row->published_revision_id?'published':'draft']);
            DB::table('published_contents')->where('content_id',$row->id)->update(['translation_group'=>$group,'locale'=>'vi']);
        }
    });
 }
 public function down():void {} // Cannot distinguish generated groups from legitimate later edits; next down drops columns.
};

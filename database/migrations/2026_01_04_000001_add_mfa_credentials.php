<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
    public function up():void {
        Schema::table('users',function(Blueprint $t){
            $t->text('app_authentication_secret')->nullable();
            $t->text('app_authentication_recovery_codes')->nullable();
        });
    }
    public function down():void {
        if(DB::table('users')->whereNotNull('app_authentication_secret')->orWhereNotNull('app_authentication_recovery_codes')->exists())
            throw new \RuntimeException('MFA credentials exist; rollback requires a verified recovery plan.');
        Schema::table('users',fn(Blueprint $t)=>$t->dropColumn(['app_authentication_secret','app_authentication_recovery_codes']));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('field_definitions', function (Blueprint $table) {
            $table->string('group_name', 100)->nullable()->after('label');
            $table->text('default_value')->nullable()->after('conditions');
            $table->boolean('is_translatable')->default(true)->after('default_value');
            $table->boolean('is_filterable')->default(true)->after('is_translatable');
            $table->boolean('is_searchable')->default(false)->after('is_filterable');
            $table->boolean('show_in_listing')->default(false)->after('is_searchable');
            $table->boolean('show_in_detail')->default(true)->after('show_in_listing');
        });
    }

    public function down(): void
    {
        Schema::table('field_definitions', function (Blueprint $table) {
            $table->dropColumn([
                'group_name',
                'default_value',
                'is_translatable',
                'is_filterable',
                'is_searchable',
                'show_in_listing',
                'show_in_detail',
            ]);
        });
    }
};

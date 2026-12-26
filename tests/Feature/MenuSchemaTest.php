<?php
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
uses(RefreshDatabase::class);
it('adds menu schema tables',function(){
    expect(Schema::hasTable('menu_items'))->toBeTrue();
    expect(Schema::hasTable('menu_assignments'))->toBeTrue();
    $cols=\Illuminate\Support\Facades\Schema::getColumnListing('menus');
    expect($cols)->toContain('locale');
});

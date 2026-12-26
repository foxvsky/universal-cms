<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the admin sidebar without group/item icon conflicts', function () {
    $admin = User::create([
        'name' => 'Sidebar Admin',
        'email' => 'sidebar-admin@example.test',
        'password' => 'FixtureOnly_123!',
        'role' => 'super_admin',
        'active' => true,
    ]);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Nội dung');
});

<?php

use App\Filament\Resources\CmsRoleResource\Pages\CreateRecord;
use App\Filament\Resources\CmsRoleResource\Pages\ListRecords;
use App\Models\{CmsRole, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function roleAdmin(string $role = 'super_admin'): User
{
    return User::create([
        'name' => ucfirst($role),
        'email' => $role . '-' . uniqid() . '@example.test',
        'password' => 'FixtureOnly_123!',
        'role' => $role,
        'active' => true,
    ]);
}

it('ADMIN-F02: super admin can create custom role with assignable permissions', function () {
    $admin = roleAdmin('super_admin');
    $this->actingAs($admin);

    $this->get('/admin/cms-roles')->assertOk();

    Livewire::test(CreateRecord::class)
        ->fillForm([
            'key' => 'content-editor',
            'name' => 'Content Editor',
            'permissions' => ['content.read', 'content.write'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $role = CmsRole::where('key', 'content-editor')->first();
    expect($role)->not->toBeNull();
    expect($role->permissions)->toBe(['content.read', 'content.write']);
});

it('ADMIN-F02: editor cannot access role management', function () {
    $editor = roleAdmin('editor');
    $this->actingAs($editor);
    $response = $this->get('/admin/cms-roles');
    expect($response->status())->toBeIn([403, 404]);
});

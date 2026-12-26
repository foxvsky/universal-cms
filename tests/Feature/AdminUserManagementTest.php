<?php

use App\Filament\Resources\UserResource\Pages\CreateRecord;
use App\Filament\Resources\UserResource\Pages\EditRecord;
use App\Filament\Resources\UserResource\Pages\ListRecords;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function adminUser(string $role = 'super_admin', bool $active = true, string $email = null): User
{
    return User::create([
        'name' => ucfirst($role),
        'email' => $email ?? ($role . '-' . uniqid() . '@example.test'),
        'password' => 'FixtureOnly_123!',
        'role' => $role,
        'active' => $active,
    ]);
}

it('ADMIN-F01: super admin can access user list and create pages', function () {
    $admin = adminUser('super_admin');
    $this->actingAs($admin);
    $this->get('/admin/users')->assertOk();
    $this->get('/admin/users/create')->assertOk();
});

it('ADMIN-F01: editor is denied user management pages', function () {
    $editor = adminUser('editor');
    $this->actingAs($editor);
    $this->get('/admin/users')->assertForbidden();
    $this->get('/admin/users/create')->assertForbidden();
});

it('ADMIN-F01: super admin can create a user through Filament create page', function () {
    $admin = adminUser('super_admin');
    $this->actingAs($admin);

    Livewire::test(CreateRecord::class)
        ->fillForm([
            'name' => 'New Editor',
            'email' => 'new-editor@example.test',
            'password' => 'StrongPass123!',
            'role' => 'editor',
            'active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('users', [
        'email' => 'new-editor@example.test',
        'role' => 'editor',
        'active' => true,
    ]);
});

it('ADMIN-F01: user create rejects weak password and invalid role', function () {
    $admin = adminUser('super_admin');
    $this->actingAs($admin);

    Livewire::test(CreateRecord::class)
        ->fillForm([
            'name' => 'Bad',
            'email' => 'bad@example.test',
            'password' => 'short',
            'role' => 'hacker',
            'active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['password', 'role']);

    $this->assertDatabaseMissing('users', ['email' => 'bad@example.test']);
});

it('ADMIN-F08: super admin can lock a user and locked user loses admin access', function () {
    $admin = adminUser('super_admin');
    $target = adminUser('editor', true, 'lockme@example.test');
    DB::table('sessions')->insert([
        'id' => 'sess-lockme',
        'user_id' => $target->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
        'payload' => 'p',
        'last_activity' => time(),
    ]);

    $this->actingAs($admin);
    Livewire::test(EditRecord::class, ['record' => $target->getKey()])
        ->fillForm([
            'name' => $target->name,
            'email' => $target->email,
            'password' => '',
            'role' => 'editor',
            'active' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $target->refresh();
    expect($target->active)->toBeFalse();
    expect(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0);
    expect(DB::table('cms_audit')->where('action', 'security.user_updated')->where('subject_id', $target->id)->exists())->toBeTrue();

    $this->actingAs($target)->get('/admin')->assertForbidden();
});

it('ADMIN-F08: super admin can unlock a user and user regains admin access', function () {
    $admin = adminUser('super_admin');
    $target = adminUser('editor', false, 'unlockme@example.test');

    $this->actingAs($admin);
    Livewire::test(EditRecord::class, ['record' => $target->getKey()])
        ->fillForm([
            'name' => $target->name,
            'email' => $target->email,
            'password' => '',
            'role' => 'editor',
            'active' => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $target->refresh();
    expect($target->active)->toBeTrue();
    $this->actingAs($target)->get('/admin')->assertOk();
});

it('ADMIN-F01: super admin cannot edit own record through user resource', function () {
    $admin = adminUser('super_admin');
    $this->actingAs($admin);
    $this->get('/admin/users/' . $admin->id . '/edit')->assertForbidden();
});

<?php

use App\Cms\Core\Audit;
use App\Filament\Resources\AuditResource\Pages\ListRecords;
use App\Models\{AuditEntry, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function auditUser(string $role): User
{
    return User::create([
        'name' => ucfirst($role),
        'email' => $role . '-' . uniqid() . '@example.test',
        'password' => 'FixtureOnly_123!',
        'role' => $role,
        'active' => true,
    ]);
}

it('ADMIN-F10: super admin can view audit log and entries are listed', function () {
    $admin = auditUser('super_admin');
    Audit::record('user.updated', 'user', 55, $admin->id);

    $this->actingAs($admin);
    $this->get('/admin/audits')->assertOk();

    Livewire::test(ListRecords::class)
        ->assertCanSeeTableRecords(AuditEntry::all());
});

it('ADMIN-F10: editor cannot access audit log', function () {
    $editor = auditUser('editor');
    $this->actingAs($editor);
    $response = $this->get('/admin/audits');
    expect($response->status())->toBeIn([403, 404]);
});

it('ADMIN-F10: audit resource is read-only (no create page/actions)', function () {
    $admin = auditUser('super_admin');
    $this->actingAs($admin);

    // List page has no create action.
    Livewire::test(ListRecords::class)
        ->assertActionDoesNotExist('create');

    expect(\App\Filament\Resources\AuditResource::canCreate())->toBeFalse();
});

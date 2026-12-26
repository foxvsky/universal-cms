<?php

use App\Filament\Widgets\CmsHealth;
use App\Filament\Widgets\SecurityHealth;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function dashUser(string $role, bool $active = true): User
{
    return User::create([
        'name' => ucfirst($role),
        'email' => $role . '-' . uniqid() . '@example.test',
        'password' => 'FixtureOnly_123!',
        'role' => $role,
        'active' => $active,
    ]);
}

it('ADMIN-F04: dashboard is accessible for active admin users', function () {
    $admin = dashUser('super_admin');
    $this->actingAs($admin);
    $this->get('/admin')->assertOk();
});

it('ADMIN-F04: dashboard widgets respect permissions', function () {
    $super = dashUser('super_admin');
    $editor = dashUser('editor');

    $this->actingAs($super);
    expect(CmsHealth::canView())->toBeTrue();
    expect(SecurityHealth::canView())->toBeTrue();
    Livewire::test(CmsHealth::class)->assertOk();
    Livewire::test(SecurityHealth::class)->assertOk();

    $this->actingAs($editor);
    expect(CmsHealth::canView())->toBeFalse();
    expect(SecurityHealth::canView())->toBeFalse();
});

it('ADMIN-F04: inactive user cannot access dashboard', function () {
    $inactive = dashUser('super_admin', false);
    $this->actingAs($inactive);
    $this->get('/admin')->assertForbidden();
});

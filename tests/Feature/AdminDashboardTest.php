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

it('shows task links only for capabilities available to the signed-in user', function () {
    $super = dashUser('super_admin');
    $editor = dashUser('editor');

    $this->actingAs($super)->get('/admin')->assertOk()
        ->assertSee('Lối tắt công việc')
        ->assertSee('Tạo trang')
        ->assertSee('Thêm sản phẩm')
        ->assertSee('Mở thư viện media')
        ->assertSee('Quản lý biểu mẫu')
        ->assertSee('Xử lý khách hàng tiềm năng')
        ->assertSee('SEO và URL')
        ->assertSee('Cài đặt website');

    $this->flushSession();
    $this->actingAs($editor)->get('/admin')->assertOk()
        ->assertSee('Tạo trang')
        ->assertSee('Mở thư viện media')
        ->assertDontSee('Quản lý biểu mẫu')
        ->assertDontSee('Xử lý khách hàng tiềm năng')
        ->assertSee('Cài đặt website');
});

it('ADMIN-F04: inactive user cannot access dashboard', function () {
    $inactive = dashUser('super_admin', false);
    $this->actingAs($inactive);
    $this->get('/admin')->assertForbidden();
});

<?php

use App\Models\{FieldDefinition, User};
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function fieldAdmin(): User
{
    return User::create(['name' => 'Admin', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
}

it('renders field definition admin pages for super admin', function () {
    $admin = fieldAdmin();
    $this->actingAs($admin)->get('/admin/field-definitions')->assertOk();
    $this->actingAs($admin)->get('/admin/field-definitions/create')->assertOk();
});

it('normalizes empty conditions and keeps valid required_when conditions', function () {
    $empty = FieldDefinition::create([
        'content_type' => 'page', 'key' => 'a', 'label' => 'A', 'field_type' => 'text',
        'conditions' => ['required_when' => ['field' => null, 'operator' => null, 'value' => null]],
    ]);
    expect($empty->fresh()->conditions)->toBeNull();

    $valid = FieldDefinition::create([
        'content_type' => 'page', 'key' => 'b', 'label' => 'B', 'field_type' => 'text',
        'conditions' => ['required_when' => ['field' => 'a', 'operator' => 'equals', 'value' => 'x']],
    ]);
    expect($valid->fresh()->conditions['required_when'])->toMatchArray(['field' => 'a', 'operator' => 'equals', 'value' => 'x']);
});

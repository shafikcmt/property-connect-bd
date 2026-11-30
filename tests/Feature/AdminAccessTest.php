<?php

use App\Enums\RoleName;
use App\Models\User;

it('redirects guests from /admin to the admin login', function () {
    $this->get('/admin')->assertRedirect();
});

it('lets every staff role into the admin panel', function (RoleName $role) {
    $this->actingAs(userWithRole($role))->get('/admin')->assertOk();
})->with([
    RoleName::SuperAdmin, RoleName::Admin, RoleName::PropertyManager,
    RoleName::SalesManager, RoleName::SalesAgent, RoleName::ContentManager,
]);

it('denies buyers and role-less users', function () {
    $this->actingAs(userWithRole(RoleName::Buyer))->get('/admin')->assertForbidden();
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
});

it('denies staff with unverified email or a suspended account', function () {
    $this->actingAs(userWithRole(RoleName::Admin, ['email_verified_at' => null]))->get('/admin')->assertForbidden();
    $this->actingAs(userWithRole(RoleName::Admin, ['status' => 'suspended']))->get('/admin')->assertForbidden();
});

it('forces admins to set up two-factor authentication when required', function () {
    config(['pcbd.admin_mfa_required' => true]);

    $this->actingAs(userWithRole(RoleName::Admin))->get('/admin')->assertRedirect();
    $this->actingAs(userWithRole(RoleName::ContentManager))->get('/admin')->assertOk();
});

it('does not block un-enrolled admins in the default soft mode but reminds them once', function () {
    config(['pcbd.admin_mfa_required' => false]);
    $admin = userWithRole(RoleName::Admin);

    $this->actingAs($admin)->get('/admin')->assertOk();
    expect(session('mfa_reminded'))->toBeTrue();      // the reminder was queued for the notification bell
    $this->get('/admin/users')->assertOk();            // and it never blocks navigation

    expect(userWithRole(RoleName::ContentManager)->shouldUseMfa())->toBeFalse()->and($admin->shouldUseMfa())->toBeTrue(); // only privileged roles are nagged
});

it('blocks un-enrolled admins only when the server setting is on, and explains why', function () {
    config(['pcbd.admin_mfa_required' => true]);
    $admin = userWithRole(RoleName::Admin);

    $this->actingAs($admin)->get('/admin/users')->assertRedirect(route('filament.admin.auth.profile'));
    $this->get('/admin/profile')->assertOk();

    config(['pcbd.admin_mfa_required' => false]);
    $this->get('/admin/users')->assertOk();
});

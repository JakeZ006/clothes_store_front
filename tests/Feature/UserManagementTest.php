<?php

use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

describe('admin users page', function () {
    test('lists accounts with their roles and order counts', function () {
        $me = asAdmin();
        $customer = User::factory()->create(['name' => 'Alex']);

        $this->get('/admin/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users')
                ->where('users.total', 2)
                ->where('users.data.0.name', 'Alex')
                ->where('users.data.0.role', 'customer')
                ->where('users.data.0.orders_count', 0)
                ->missing('users.data.0.password')
                ->where('roles', ['customer', 'picker', 'admin']));
    });

    test('searches by name or email', function () {
        asAdmin();
        User::factory()->create(['name' => 'Alex', 'email' => 'alex@example.com']);
        User::factory()->create(['name' => 'Sam', 'email' => 'sam@shop.test']);

        $this->get('/admin/users?search=shop.test')->assertInertia(fn (Assert $page) => $page
            ->where('users.total', 1)
            ->where('users.data.0.name', 'Sam')
            ->where('search', 'shop.test'));
    });

    test('an admin can promote a customer and demote them again', function () {
        asAdmin();
        $user = User::factory()->create();

        $this->patch("/admin/users/{$user->id}/role", ['role' => 'admin'])->assertRedirect();
        expect($user->fresh()->role)->toBe(UserRole::Admin);

        $this->patch("/admin/users/{$user->id}/role", ['role' => 'customer'])->assertRedirect();
        expect($user->fresh()->role)->toBe(UserRole::Customer);
    });

    test('an admin cannot change their own role', function () {
        $me = asAdmin();

        $this->patch("/admin/users/{$me->id}/role", ['role' => 'customer'])->assertSessionHasErrors('role');

        expect($me->fresh()->role)->toBe(UserRole::Admin);
    });

    test('rejects unknown roles', function () {
        asAdmin();
        $user = User::factory()->create();

        $this->patch("/admin/users/{$user->id}/role", ['role' => 'superuser'])->assertSessionHasErrors('role');

        expect($user->fresh()->role)->toBe(UserRole::Customer);
    });

    test('a customer cannot promote themselves', function () {
        $me = asCustomer();

        $this->patch("/admin/users/{$me->id}/role", ['role' => 'admin'])->assertNotFound();

        expect($me->fresh()->role)->toBe(UserRole::Customer);
    });
});

describe('user:role command', function () {
    test('makes an account an admin, and back', function () {
        $user = User::factory()->create(['email' => 'sam@example.com']);

        $this->artisan('user:role', ['email' => 'sam@example.com', 'role' => 'admin'])
            ->expectsOutput('sam@example.com is now an admin.')
            ->assertSuccessful();
        expect($user->fresh()->role)->toBe(UserRole::Admin);

        $this->artisan('user:role', ['email' => 'sam@example.com', 'role' => 'customer'])->assertSuccessful();
        expect($user->fresh()->role)->toBe(UserRole::Customer);
    });

    test('fails for an unknown email or role', function () {
        User::factory()->create(['email' => 'sam@example.com']);

        $this->artisan('user:role', ['email' => 'nobody@example.com', 'role' => 'admin'])->assertFailed();
        $this->artisan('user:role', ['email' => 'sam@example.com', 'role' => 'superuser'])->assertFailed();

        expect(User::sole()->role)->toBe(UserRole::Customer);
    });
});

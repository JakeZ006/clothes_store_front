<?php

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

describe('sign up', function () {
    test('the page renders for guests', function () {
        $this->get('/register')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));
    });

    test('creates a customer and logs them in', function () {
        $this->post('/register', [
            'name' => 'Alex Example',
            'email' => 'alex@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertRedirect('/products');

        $user = User::sole();
        expect($user->name)->toBe('Alex Example')
            ->and($user->role)->toBe(UserRole::Customer);
        $this->assertAuthenticatedAs($user);
    });

    test('can never make a picker or admin', function () {
        $this->post('/register', [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'role' => 'admin',
        ]);

        expect(User::sole()->role)->toBe(UserRole::Customer);
    });

    test('rejects invalid details', function (array $overrides, string $field) {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', [
            'name' => 'Alex',
            'email' => 'alex@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            ...$overrides,
        ])->assertSessionHasErrors($field);

        $this->assertGuest();
    })->with([
        'missing name' => [['name' => ''], 'name'],
        'bad email' => [['email' => 'not-an-email'], 'email'],
        'email taken' => [['email' => 'taken@example.com'], 'email'],
        'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
        'unconfirmed password' => [['password_confirmation' => 'different-password'], 'password'],
    ]);

    test('keeps the guest cart and returns to checkout', function () {
        $product = Product::factory()->inStock(5)->create();
        $this->post("/cart/{$product->id}", ['quantity' => 2]);

        // A guest who tries to check out is sent to log in, which remembers where they were going.
        $this->get('/checkout')->assertRedirect('/login');

        $this->post('/register', [
            'name' => 'Alex',
            'email' => 'alex@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertRedirect('/checkout');

        $this->get('/checkout')->assertInertia(fn (Assert $page) => $page
            ->where('cart.count', 2)
            ->where('cart.items.0.id', $product->id));
    });
});

describe('from the basket pop-up', function () {
    // The pop-up links to /register?checkout=1 and /login?checkout=1: the guest never visited /checkout.
    test('signing up goes on to checkout, with the basket', function () {
        $product = Product::factory()->inStock(5)->create();
        $this->post("/cart/{$product->id}", ['quantity' => 2]);

        $this->get('/register?checkout=1')->assertOk();
        $this->post('/register', [
            'name' => 'Alex',
            'email' => 'alex@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertRedirect('/checkout');

        $this->get('/checkout')->assertOk()->assertInertia(fn (Assert $page) => $page->where('cart.count', 2));
    });

    test('logging in goes on to checkout', function () {
        User::factory()->create(['email' => 'alex@example.com']);

        $this->get('/login?checkout=1')->assertOk();
        $this->post('/login', ['email' => 'alex@example.com', 'password' => 'password'])
            ->assertRedirect('/checkout');
    });

    test('switching from sign up to log in still goes on to checkout', function () {
        User::factory()->create(['email' => 'alex@example.com']);

        $this->get('/register?checkout=1');
        $this->get('/login');
        $this->post('/login', ['email' => 'alex@example.com', 'password' => 'password'])
            ->assertRedirect('/checkout');
    });

    test('only the flag is read, never a redirect address', function () {
        User::factory()->create(['email' => 'alex@example.com']);

        $this->get('/login?checkout=https://evil.example');
        $this->post('/login', ['email' => 'alex@example.com', 'password' => 'password'])
            ->assertRedirect('/products');
    });
});

describe('log in', function () {
    test('the page renders for guests', function () {
        $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
    });

    test('logged-in visitors are sent to the shop', function () {
        asCustomer();

        $this->get('/login')->assertRedirect('/products');
        $this->get('/register')->assertRedirect('/products');
    });

    test('works with the right password', function () {
        $user = User::factory()->create(['email' => 'alex@example.com']);

        $this->post('/login', ['email' => 'alex@example.com', 'password' => 'password'])
            ->assertRedirect('/products');

        $this->assertAuthenticatedAs($user);
    });

    test('fails with the wrong password', function () {
        User::factory()->create(['email' => 'alex@example.com']);

        $this->post('/login', ['email' => 'alex@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    });

    test('keeps the guest cart', function () {
        User::factory()->create(['email' => 'alex@example.com']);
        $product = Product::factory()->inStock(5)->create();
        $this->post("/cart/{$product->id}", ['quantity' => 3]);

        $this->post('/login', ['email' => 'alex@example.com', 'password' => 'password']);

        $this->get('/checkout')->assertOk()->assertInertia(fn (Assert $page) => $page->where('cart.count', 3));
    });

    test('is rate limited', function () {
        User::factory()->create(['email' => 'alex@example.com']);

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => 'alex@example.com', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'alex@example.com', 'password' => 'password'])
            ->assertTooManyRequests();
        $this->assertGuest();
    });
});

describe('log out', function () {
    test('logs out and empties the cart', function () {
        asCustomer();
        $product = Product::factory()->inStock(5)->create();
        $this->post("/cart/{$product->id}");

        $this->post('/logout')->assertRedirect('/products');

        $this->assertGuest();
        $this->get('/products')->assertInertia(fn (Assert $page) => $page->where('cart.count', 0));
    });

    test('needs a login', function () {
        $this->post('/logout')->assertRedirect('/login');
    });
});

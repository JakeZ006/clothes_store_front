<?php

use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

// Admin pages need two things: an admin account, and a request from an allowed IP. Pickers only get picking.
// Test requests come from 127.0.0.1 unless REMOTE_ADDR is overridden.

describe('admin routes', function () {
    test('are reachable by an admin from an allowed IP', function (string $uri) {
        config(['admin.allowed_ips' => ['127.0.0.1']]);
        asAdmin();

        $this->get($uri)->assertOk();
    })->with(['/products/create', '/analytics', '/picking', '/admin/users']);

    test('send a guest on an allowed IP to log in', function (string $uri) {
        config(['admin.allowed_ips' => ['127.0.0.1']]);

        $this->get($uri)->assertRedirect('/login');
    })->with(['/products/create', '/analytics', '/picking', '/admin/users']);

    test('return 404 to a customer, even from an allowed IP', function (string $method, string $uri) {
        config(['admin.allowed_ips' => ['127.0.0.1']]);
        asCustomer();

        $this->call($method, $uri)->assertNotFound();
    })->with([
        'GET /products/create' => ['GET', '/products/create'],
        'POST /products' => ['POST', '/products'],
        'GET /analytics' => ['GET', '/analytics'],
        'GET /picking' => ['GET', '/picking'],
        'GET /admin/users' => ['GET', '/admin/users'],
    ]);

    test('return 404 to any other IP, for admins and guests alike', function (bool $admin, string $method, string $uri) {
        config(['admin.allowed_ips' => ['10.0.0.5']]);
        if ($admin) {
            asAdmin();
        }

        // Not a redirect to log in: that would show the page exists.
        $this->call($method, $uri)->assertNotFound();
    })->with(['admin' => true, 'guest' => false])->with([
        'GET /products/create' => ['GET', '/products/create'],
        'POST /products' => ['POST', '/products'],
        'GET /analytics' => ['GET', '/analytics'],
        'GET /admin/users' => ['GET', '/admin/users'],
    ]);

    test('a customer cannot create a product', function () {
        asCustomer();

        $this->post('/products', [
            'name' => 'Alpine Jacket',
            'colour' => 'navy',
            'size' => 'L',
            'price' => '12.40',
            'weight' => 350,
            'manufacturer_id' => Manufacturer::factory()->create()->id,
            'material_id' => Material::factory()->create()->id,
        ])->assertNotFound();

        expect(Product::count())->toBe(0);
    });

    test('nobody gets in when the allowlist is empty', function () {
        config(['admin.allowed_ips' => []]);
        asAdmin();

        $this->get('/products/create')->assertNotFound();
    });

    test('CIDR ranges and IPv6 addresses are supported', function (string $ip, array $allowed, bool $ok) {
        config(['admin.allowed_ips' => $allowed]);
        asAdmin();

        $response = $this->withServerVariables(['REMOTE_ADDR' => $ip])->get('/analytics');

        $ok ? $response->assertOk() : $response->assertNotFound();
    })->with([
        'inside a range' => ['192.168.1.42', ['192.168.1.0/24'], true],
        'outside a range' => ['192.168.2.42', ['192.168.1.0/24'], false],
        'one of several' => ['203.0.113.7', ['127.0.0.1', '203.0.113.7'], true],
        'IPv6 localhost' => ['::1', ['127.0.0.1', '::1'], true],
        'IPv6 not listed' => ['::1', ['127.0.0.1'], false],
    ]);

    test('shop pages stay open to every IP', function () {
        config(['admin.allowed_ips' => ['10.0.0.5']]);
        $product = Product::factory()->create();

        $this->get('/products')->assertOk();
        $this->get("/products/{$product->id}")->assertOk();

        asCustomer();
        $this->get('/checkout')->assertOk();
    });
});

describe('roles', function () {
    test('a picker can use picking, but no other staff page', function () {
        asPicker();

        $this->get('/picking')->assertOk();

        // Hidden, like every staff page a role can't use.
        $this->get('/products/create')->assertNotFound();
        $this->post('/products', ['name' => 'Alpine Jacket'])->assertNotFound();
        $this->get('/analytics')->assertNotFound();
        $this->get('/admin/users')->assertNotFound();
        $this->patch('/admin/users/'.User::factory()->create()->id.'/role', ['role' => 'admin'])->assertNotFound();

        expect(Product::count())->toBe(0);
    });

    test('a picker cannot see other people\'s receipts', function () {
        $order = Order::factory()->create();
        asPicker();

        $this->get("/orders/{$order->reference}")->assertNotFound();
    });

    test('an admin can use every staff page', function (string $uri) {
        asAdmin();

        $this->get($uri)->assertOk();
    })->with(['/picking', '/products/create', '/analytics', '/admin/users']);

    test('a customer can use no staff page', function (string $uri) {
        asCustomer();

        $this->get($uri)->assertNotFound();
    })->with(['/picking', '/products/create', '/analytics', '/admin/users']);
});

describe('staff menu shared props', function () {
    test('a picker sees the staff menu with only picking; an admin sees all of it', function (string $role, bool $isStaff, bool $isAdmin) {
        config(['admin.allowed_ips' => ['127.0.0.1']]);
        $role === 'picker' ? asPicker() : asAdmin();

        $this->get('/products')->assertInertia(fn (Assert $page) => $page
            ->where('isStaff', $isStaff)
            ->where('isAdmin', $isAdmin));
    })->with([
        'picker' => ['picker', true, false],
        'admin' => ['admin', true, true],
    ]);

    test('isStaff is false off the allowed IPs', function () {
        config(['admin.allowed_ips' => ['10.0.0.5']]);
        asPicker();

        $this->get('/products')->assertInertia(fn (Assert $page) => $page->where('isStaff', false));
    });
});

describe('isAdmin shared prop', function () {
    test('is true for an admin on an allowed IP', function () {
        config(['admin.allowed_ips' => ['127.0.0.1']]);
        asAdmin();

        $this->get('/products')->assertInertia(fn (Assert $page) => $page->where('isAdmin', true));
    });

    test('is false for an admin on any other IP', function () {
        config(['admin.allowed_ips' => ['10.0.0.5']]);
        asAdmin();

        $this->get('/products')->assertInertia(fn (Assert $page) => $page->where('isAdmin', false));
    });

    test('is false for customers and guests, even on an allowed IP', function (bool $customer) {
        config(['admin.allowed_ips' => ['127.0.0.1']]);
        if ($customer) {
            asCustomer();
        }

        $this->get('/products')->assertInertia(fn (Assert $page) => $page->where('isAdmin', false));
    })->with(['customer' => true, 'guest' => false]);
});

describe('auth shared prop', function () {
    test('is null for a guest', function () {
        $this->get('/products')->assertInertia(fn (Assert $page) => $page->where('auth.user', null));
    });

    test('has the account, without its password', function () {
        $user = User::factory()->admin()->create(['name' => 'Sam']);
        $this->actingAs($user);

        $this->get('/products')->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', ['id' => $user->id, 'name' => 'Sam', 'email' => $user->email, 'role' => 'admin']));
    });
});

describe('config/admin.php', function () {
    test('parses the comma-separated env value, ignoring spaces and blanks', function () {
        putenv('ADMIN_ALLOWED_IPS= 127.0.0.1 , ::1,,192.168.1.0/24 ');
        $_ENV['ADMIN_ALLOWED_IPS'] = $_SERVER['ADMIN_ALLOWED_IPS'] = getenv('ADMIN_ALLOWED_IPS');

        try {
            expect(require config_path('admin.php'))
                ->toBe(['allowed_ips' => ['127.0.0.1', '::1', '192.168.1.0/24']]);
        } finally {
            putenv('ADMIN_ALLOWED_IPS=127.0.0.1');
            $_ENV['ADMIN_ALLOWED_IPS'] = $_SERVER['ADMIN_ALLOWED_IPS'] = '127.0.0.1';
        }
    });
});

<?php

use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

// Test requests come from 127.0.0.1 unless REMOTE_ADDR is overridden.

describe('admin routes', function () {
    test('are reachable from an allowed IP', function (string $uri) {
        config(['admin.allowed_ips' => ['127.0.0.1']]);

        $this->get($uri)->assertOk();
    })->with(['/products/create', '/analytics']);

    test('return 404 to any other IP', function (string $method, string $uri) {
        config(['admin.allowed_ips' => ['10.0.0.5']]);

        $this->call($method, $uri)->assertNotFound();
    })->with([
        'GET /products/create' => ['GET', '/products/create'],
        'POST /products' => ['POST', '/products'],
        'GET /analytics' => ['GET', '/analytics'],
    ]);

    test('a blocked IP cannot create a product', function () {
        config(['admin.allowed_ips' => ['10.0.0.5']]);

        $this->post('/products', [
            'name' => 'Alpine Jacket',
            'colour' => 'navy',
            'size' => 'L',
            'price' => '12.40',
            'manufacturer_id' => Manufacturer::factory()->create()->id,
            'material_id' => Material::factory()->create()->id,
        ])->assertNotFound();

        expect(Product::count())->toBe(0);
    });

    test('nobody gets in when the allowlist is empty', function () {
        config(['admin.allowed_ips' => []]);

        $this->get('/products/create')->assertNotFound();
    });

    test('CIDR ranges and IPv6 addresses are supported', function (string $ip, array $allowed, bool $ok) {
        config(['admin.allowed_ips' => $allowed]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => $ip])->get('/analytics');

        $ok ? $response->assertOk() : $response->assertNotFound();
    })->with([
        'inside a range' => ['192.168.1.42', ['192.168.1.0/24'], true],
        'outside a range' => ['192.168.2.42', ['192.168.1.0/24'], false],
        'one of several' => ['203.0.113.7', ['127.0.0.1', '203.0.113.7'], true],
        'IPv6 localhost' => ['::1', ['127.0.0.1', '::1'], true],
        'IPv6 not listed' => ['::1', ['127.0.0.1'], false],
    ]);

    test('public pages stay open to every IP', function () {
        config(['admin.allowed_ips' => ['10.0.0.5']]);
        $product = Product::factory()->create();

        $this->get('/products')->assertOk();
        $this->get("/products/{$product->id}")->assertOk();
        $this->get('/checkout')->assertOk();
    });
});

describe('isAdmin shared prop', function () {
    test('is true for an allowed IP', function () {
        config(['admin.allowed_ips' => ['127.0.0.1']]);

        $this->get('/products')->assertInertia(fn (Assert $page) => $page->where('isAdmin', true));
    });

    test('is false for any other IP', function () {
        config(['admin.allowed_ips' => ['10.0.0.5']]);

        $this->get('/products')->assertInertia(fn (Assert $page) => $page->where('isAdmin', false));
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

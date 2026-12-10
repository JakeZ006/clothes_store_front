<?php

use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Product;
use App\Models\SearchLog;
use App\Services\SearchLogger;
use App\Support\DeviceType;

beforeEach(function () {
    // One shared material: MaterialFactory only has three unique names.
    $material = Material::factory()->create(['name' => 'Wool']);
    $acme = Manufacturer::factory()->create(['name' => 'Acme']);

    $this->hoodie = Product::factory()->for($acme)->for($material)->inStock()->create(['name' => 'Classic Hoodie', 'colour' => 'navy']);
    Product::factory()->for($acme)->for($material)->inStock()->create(['name' => 'Relaxed Hoodie', 'colour' => 'black']);
    Product::factory()->for($acme)->for($material)->inStock()->create(['name' => 'Slim Fit Jeans', 'colour' => 'navy']);
});

test('a search is logged with its term, result count and context', function () {
    $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Mobile/15E148')
        ->get('/products?search=%20%20Hoodie%20%20')
        ->assertOk();

    expect(SearchLog::sole())
        ->term->toBe('Hoodie')
        ->normalised_term->toBe('hoodie')
        ->results_count->toBe(2)
        ->filters->toBeNull()
        ->device_type->toBe('mobile')
        ->user_agent->toContain('iPhone')
        ->session_id->not->toBeEmpty()
        ->searched_at->not->toBeNull();
});

test('the result count includes the other filters', function () {
    $this->get('/products?search=navy&colour=navy&manufacturer=&max_price=1000');

    expect(SearchLog::sole())
        ->results_count->toBe(2)
        ->filters->toBe(['colour' => 'navy', 'max_price' => '1000']);
});

test('searches with no results are logged with a count of 0', function () {
    $this->get('/products?search=kilt');

    expect(SearchLog::sole()->results_count)->toBe(0);
});

test('browsing without a search term logs nothing', function (string $url) {
    $this->get($url)->assertOk();

    expect(SearchLog::count())->toBe(0);
})->with([
    'no query' => ['/products'],
    'blank search' => ['/products?search=%20%20'],
    'filters only' => ['/products?colour=navy'],
]);

test('the same search again in the same session is only logged once', function () {
    $this->get('/products?search=hoodie');

    // Reloads that keep the search: refreshing, adding to cart, changing a filter, different case or spacing.
    $this->get('/products?search=hoodie');
    $this->from('/products?search=hoodie')->post("/cart/{$this->hoodie->id}")->assertRedirect('/products?search=hoodie');
    $this->followingRedirects()->from('/products?search=hoodie')->post("/cart/{$this->hoodie->id}");
    $this->get('/products?search=hoodie&colour=navy');
    $this->get('/products?search=HOODIE%20%20');

    expect(SearchLog::count())->toBe(1);
});

test('the same search is logged again after the repeat window', function () {
    $this->get('/products?search=hoodie');

    $this->travel(SearchLogger::REPEAT_MINUTES + 1)->minutes();
    $this->get('/products?search=hoodie');

    expect(SearchLog::count())->toBe(2);
});

test('a different search is logged, and so is going back to an earlier one', function () {
    $this->get('/products?search=hoodie');
    $this->get('/products?search=jeans');
    $this->get('/products?search=hoodie');

    expect(SearchLog::orderBy('id')->pluck('normalised_term')->all())->toBe(['hoodie', 'jeans', 'hoodie']);
});

test('different sessions are logged separately', function () {
    $this->get('/products?search=hoodie');
    $this->flushSession();
    $this->get('/products?search=hoodie');

    expect(SearchLog::count())->toBe(2);
});

test('very long search terms are cut to 255 characters', function () {
    $this->get('/products?search='.str_repeat('a', 300))->assertOk();

    expect(mb_strlen(SearchLog::sole()->term))->toBe(255);
});

test('search terms are normalised to lower case with single spaces', function (string $term, string $normalised) {
    expect(SearchLog::normalise($term))->toBe($normalised);
})->with([
    ['Navy  Hoodie', 'navy hoodie'],
    ["  T-Shirt\t", 't-shirt'],
    ['ÉCRU', 'écru'],
    ["\u{00A0}Hoodie\u{00A0}", 'hoodie'],
]);

test('device type comes from the user agent', function (?string $userAgent, string $device) {
    expect(DeviceType::fromUserAgent($userAgent))->toBe($device);
})->with([
    'desktop' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0', 'desktop'],
    'phone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Mobile/15E148', 'mobile'],
    'tablet' => ['Mozilla/5.0 (iPad; CPU OS 17_0) Mobile/15E148', 'tablet'],
    'missing' => [null, 'desktop'],
]);

test('the factory makes searches whose normalised term matches the term', function () {
    $log = SearchLog::factory()->term('Navy Hoodie', 3)->create();

    expect($log)->normalised_term->toBe('navy hoodie')->results_count->toBe(3);
});

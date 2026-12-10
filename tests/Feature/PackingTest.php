<?php

use App\Models\Order;
use App\Models\Packaging;
use App\Models\Pigeonhole;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Services\Consolidation;
use App\Services\Packing;
use App\Services\Picking;
use App\Services\ShippingLabel;
use Database\Seeders\PackagingSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Labels are written to the local disk when an order is packed.
    Storage::fake('local');

    $this->packing = app(Packing::class);
    $this->picker = User::factory()->picker()->create();
    $shelf = shelfAt('A', 1, 1);

    $this->tee = Product::factory()->create(['name' => 'Tee', 'weight' => 200]);
    $this->coat = Product::factory()->create(['name' => 'Coat', 'weight' => 1200]);
    stockUp($this->tee, $shelf, 50);
    stockUp($this->coat, $shelf, 50);

    // Mailer bag (2 units, 1000 g), Small box (5, 5000), Large box (15, 15000).
    $this->seed(PackagingSeeder::class);

    Pigeonhole::factory()->create(['code' => 'PH-01']);
    Pigeonhole::factory()->create(['code' => 'PH-02']);
});

describe('recommending packaging', function () {
    test('the smallest that holds the number of units', function () {
        expect($this->packing->recommend(1, 200)->name)->toBe('Mailer bag')
            ->and($this->packing->recommend(3, 600)->name)->toBe('Small box')
            ->and($this->packing->recommend(6, 1200)->name)->toBe('Large box');
    });

    test('the smallest that takes the weight', function () {
        expect($this->packing->recommend(1, 1200)->name)->toBe('Small box')
            ->and($this->packing->recommend(2, 6000)->name)->toBe('Large box');
    });

    test('an exact fit counts', function () {
        expect($this->packing->recommend(2, 1000)->name)->toBe('Mailer bag');
    });

    test('nothing when no packaging is big enough', function () {
        expect($this->packing->recommend(16, 100))->toBeNull()
            ->and($this->packing->recommend(1, 15001))->toBeNull();
    });
});

describe('preparing an order', function () {
    test('gives its garments, expected weight and recommended packaging', function () {
        $order = paidOrder([[$this->tee, 2], [$this->coat, 1]]);
        packReady($this->picker);

        $prepared = $this->packing->prepare($order->id);

        expect($prepared)->toMatchArray([
            'id' => $order->id,
            'reference' => $order->reference,
            'pigeonhole' => 'PH-01',
            'unit_count' => 3,
            'expected_weight' => 1600, // 2 × 200 + 1200
            'unknown_weight_units' => 0,
            'min_weight' => 1440, // ±10%
            'max_weight' => 1760,
        ])
            ->and($prepared['packaging']['name'])->toBe('Small box')
            ->and($prepared['units'])->toHaveCount(3)
            ->and($prepared['units']->pluck('product_name')->sort()->values()->all())->toBe(['Coat', 'Tee', 'Tee'])
            ->and($prepared['address_lines'])->toBe($order->addressLines())
            ->and($prepared['address_lines'])->toContain($order->postcode)
            // Every option, smallest first; the page works out which fit as the weight is typed.
            ->and(collect($prepared['packaging_options'])->pluck('name')->all())->toBe(['Mailer bag', 'Small box', 'Large box']);
    });

    test('a single garment comes from the packing bench', function () {
        $order = paidOrder([[$this->tee, 1]]);
        packReady($this->picker);

        expect($this->packing->prepare($order->id))
            ->toMatchArray(['pigeonhole' => null, 'expected_weight' => 200])
            ->and($this->packing->prepare($order->id)['packaging']['name'])->toBe('Mailer bag');
    });

    test('uses the weight as bought, even after the product is deleted', function () {
        $order = paidOrder([[$this->coat, 2]]);
        packReady($this->picker);

        $this->coat->delete();

        expect($this->packing->prepare($order->id)['expected_weight'])->toBe(2400);
    });

    test('flags garments with no weight on record', function () {
        $order = paidOrder([[$this->tee, 1], [$this->coat, 1]]);
        packReady($this->picker);
        $order->items()->where('product_name', 'Coat')->update(['weight' => null]);

        expect($this->packing->prepare($order->id))
            ->toMatchArray(['expected_weight' => 200, 'unknown_weight_units' => 1]);
    });

    test('refuses an order that is not ready', function (string $status, string $message) {
        $order = paidOrder([[$this->tee, 2]]);
        packReady($this->picker);
        $order->units()->first()->update(['status' => 'picked']);
        $order->update(['status' => $status]);

        expect(fn () => $this->packing->prepare($order->id))
            ->toThrow(ValidationException::class, str_replace(':id', (string) $order->id, $message));
    })->with([
        'still picking' => ['picking', "Order :id isn't ready to pack: 1 of 2 garments are in."],
        'already packed' => ['packed', 'Order :id has already been packed.'],
        'dispatched' => ['dispatched', 'Order :id has already been packed.'],
        'cancelled' => ['cancelled', 'Order :id was cancelled'],
    ]);

    test('refuses an unknown order', function () {
        expect(fn () => $this->packing->prepare(999999))
            ->toThrow(ValidationException::class, 'No order has the ID 999999.');
    });
});

test('only consolidated orders are ready, oldest paid first, with where to collect them', function () {
    $newer = paidOrder([[$this->tee, 1]], minutesAgo: 5);
    $older = paidOrder([[$this->tee, 2]], minutesAgo: 60);
    packReady($this->picker);
    paidOrder([[$this->coat, 1]]); // not picked yet

    expect($this->packing->ready()->all())->toBe([
        ['id' => $older->id, 'reference' => $older->reference, 'customer_name' => $older->customer_name, 'units' => 2, 'pigeonhole' => 'PH-01'],
        ['id' => $newer->id, 'reference' => $newer->reference, 'customer_name' => $newer->customer_name, 'units' => 1, 'pigeonhole' => null],
    ]);
});

describe('packing routes', function () {
    beforeEach(fn () => $this->actingAs($this->picker));

    test('the page lists orders ready to pack', function () {
        $order = paidOrder([[$this->tee, 1]]);
        packReady($this->picker);

        $this->get('/packing')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Packing')
                ->where('ready.0.id', $order->id)
                ->where('order', null)
                ->where('error', null));
    });

    test('looking an order up shows it', function () {
        $order = paidOrder([[$this->tee, 2]]);
        packReady($this->picker);

        $this->get("/packing?order={$order->id}")->assertInertia(fn (Assert $page) => $page
            ->where('order.id', $order->id)
            ->where('order.expected_weight', 400)
            ->where('order.packaging.name', 'Mailer bag')
            ->where('error', null));
    });

    test('a refused lookup says why', function (string $lookup, string $error) {
        $this->get('/packing?order='.urlencode($lookup))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('order', null)
            ->where('error', $error));
    })->with([
        'unknown order' => ['999999', 'No order has the ID 999999.'],
        'not a number' => ['ORD-123', 'An order ID is a number.'],
    ]);

    test('an order still being picked is not ready', function () {
        $order = paidOrder([[$this->tee, 1]]);

        $this->get("/packing?order={$order->id}")->assertInertia(fn (Assert $page) => $page
            ->where('error', "Order {$order->id} isn't ready to pack: 0 of 1 garments are in."));
    });

    test('packing is hidden from other IPs, even for pickers', function () {
        config(['admin.allowed_ips' => ['10.0.0.5']]);

        $this->get('/packing')->assertNotFound();
    });

    test('customers cannot use packing', function () {
        $this->actingAs(User::factory()->create());

        $this->get('/packing')->assertNotFound();
    });
});

describe('packing an order', function () {
    test('packs it, frees its pigeonhole and stores its label', function () {
        $order = paidOrder([[$this->tee, 2], [$this->coat, 1]]); // 1,600 g expected
        packReady($this->picker);
        $pigeonhole = Pigeonhole::where('order_id', $order->id)->sole();

        $packed = $this->packing->pack($order->id, 1620);

        expect($packed->status)->toBe('packed')
            ->and($packed->packed_at)->not->toBeNull()
            ->and($packed->packed_weight)->toBe(1620)
            ->and($packed->packaging->name)->toBe('Small box')
            ->and($order->units()->where('status', '!=', Unit::PACKED)->exists())->toBeFalse()
            ->and($order->units()->whereNotNull('pigeonhole_id')->exists())->toBeFalse()
            ->and($pigeonhole->fresh()->order_id)->toBeNull()
            ->and($packed->label_path)->toBe("labels/order-{$order->id}.pdf");

        Storage::disk('local')->assertExists($packed->label_path);
        expect(Storage::disk('local')->get($packed->label_path))->toStartWith('%PDF');
    });

    test('the packaging follows the weighed weight, not the expected one', function () {
        $shirt = Product::factory()->create(['weight' => 490]);
        stockUp($shirt, shelfAt('A', 2, 1), 10);
        $order = paidOrder([[$shirt, 2]]); // 980 g expected: a Mailer bag holds 1,000 g
        packReady($this->picker);

        // Within the 98 g tolerance, but too heavy for the bag.
        expect($this->packing->pack($order->id, 1020)->packaging->name)->toBe('Small box');
    });

    test('refuses a weight far from expected, and changes nothing', function (int $weighed, string $message) {
        $order = paidOrder([[$this->tee, 2], [$this->coat, 1]]); // 1,600 g, ±160 g
        packReady($this->picker);

        expect(fn () => $this->packing->pack($order->id, $weighed))
            ->toThrow(ValidationException::class, $message);

        expect($order->fresh()->status)->toBe('consolidated')
            ->and(Pigeonhole::where('order_id', $order->id)->exists())->toBeTrue();
        Storage::disk('local')->assertMissing("labels/order-{$order->id}.pdf");
    })->with([
        'a garment missing' => [1400, 'Weighs 1,400 g, expected about 1,600 g: check for a missing garment.'],
        'a garment extra' => [1800, 'Weighs 1,800 g, expected about 1,600 g: check for an extra garment.'],
    ]);

    test('packs in bigger packaging when the packer chooses it', function () {
        $order = paidOrder([[$this->tee, 1]]); // a Mailer bag would do
        packReady($this->picker);
        $largeBox = Packaging::where('name', 'Large box')->sole();

        expect($this->packing->pack($order->id, 200, $largeBox->id)->packaging->name)->toBe('Large box');
    });

    test('refuses packaging too small for the garments or their weight', function (int $weighed, string $message) {
        $order = paidOrder([[$this->tee, 3]]); // 3 garments, 600 g: too many for a Mailer bag
        packReady($this->picker);
        $bag = Packaging::where('name', 'Mailer bag')->sole();

        expect(fn () => $this->packing->pack($order->id, $weighed, $bag->id))
            ->toThrow(ValidationException::class, $message);

        expect($order->fresh()->status)->toBe('consolidated');
    })->with([
        'too many garments' => [600, "A Mailer bag can't take this: it holds 2 garments up to 1,000 g, and this is 3 at 600 g."],
    ]);

    test('refuses packaging that does not exist', function () {
        $order = paidOrder([[$this->tee, 1]]);
        packReady($this->picker);

        expect(fn () => $this->packing->pack($order->id, 200, 999999))
            ->toThrow(ValidationException::class, 'Choose packaging from the list.');
    });

    test('the tolerance is 10%, but never under 50 g', function () {
        expect(Packing::tolerance(1600))->toBe(160)
            ->and(Packing::tolerance(200))->toBe(50)
            ->and(Packing::tolerance(0))->toBe(50);
    });

    test('with a weight unknown, only a parcel too light is refused', function () {
        $order = paidOrder([[$this->tee, 1], [$this->coat, 1]]);
        packReady($this->picker);
        $order->items()->where('product_name', 'Coat')->update(['weight' => null]); // expected: 200 g

        expect(fn () => $this->packing->pack($order->id, 100))
            ->toThrow(ValidationException::class, 'check for a missing garment');

        expect($this->packing->pack($order->id, 1400)->status)->toBe('packed');
    });

    test('refuses a parcel too heavy for any packaging', function () {
        $anvil = Product::factory()->create(['weight' => 16000]);
        stockUp($anvil, shelfAt('A', 3, 1), 5);
        $order = paidOrder([[$anvil, 1]]);
        packReady($this->picker);

        expect(fn () => $this->packing->pack($order->id, 16000))
            ->toThrow(ValidationException::class, 'Too heavy for any packaging (16,000 g): split the parcel.');
    });

    test('refuses an order that is not ready, or packed already', function () {
        $order = paidOrder([[$this->tee, 1]]);

        expect(fn () => $this->packing->pack($order->id, 200))
            ->toThrow(ValidationException::class, "isn't ready to pack");

        packReady($this->picker);
        $this->packing->pack($order->id, 200);

        expect(fn () => $this->packing->pack($order->id, 200))
            ->toThrow(ValidationException::class, 'has already been packed');
    });

    test('a freed pigeonhole is used again, and counts only the new order', function () {
        $first = paidOrder([[$this->tee, 2]], minutesAgo: 10);
        packReady($this->picker);
        $this->packing->pack($first->id, 400);

        // Fill PH-02 so the next order must reuse PH-01.
        Pigeonhole::where('code', 'PH-02')->update(['order_id' => paidOrder([])->id]);
        $next = paidOrder([[$this->tee, 3]]);
        $picking = app(Picking::class);
        $unit = $picking->start($this->picker)->units->first();
        $picking->pick($unit);

        $result = app(Consolidation::class)->scan($unit->id);
        $grid = app(Consolidation::class)->pigeonholes()->firstWhere('code', 'PH-01');

        expect($result['pigeonhole'])->toBe('PH-01')
            ->and($grid['order_reference'])->toBe($next->reference)
            ->and($grid['units_in'])->toBe(1)
            ->and($grid['units_total'])->toBe(3);
    });
});

describe('the shipping label', function () {
    test('shows the address and a barcode of the order ID', function () {
        $order = paidOrder([[$this->tee, 1]]);
        packReady($this->picker);
        $packed = $this->packing->pack($order->id, 200);

        $data = app(ShippingLabel::class)->data($packed);
        $html = view('labels.shipping', $data)->render();

        expect($html)
            ->toContain(e($order->customer_name))
            ->toContain(e($order->address_line_1))
            ->toContain(e($order->postcode))
            ->toContain('Mailer bag')
            ->toContain('200 g')
            ->toContain('<p class="order-id">'.$order->id.'</p>')
            ->and($data['barcode'])->toStartWith('data:image/svg+xml;base64,');

        // The barcode encodes the order ID: Code 128 of "42" differs from that of "43".
        $other = app(ShippingLabel::class)->data(Order::factory()->create())['barcode'];
        expect($data['barcode'])->not->toBe($other);
    });
});

describe('packing and label routes', function () {
    beforeEach(fn () => $this->actingAs($this->picker));

    test('packing goes back to the page with the label to print', function () {
        $order = paidOrder([[$this->tee, 1]]);
        packReady($this->picker);

        $this->post("/packing/{$order->id}/pack", ['weight' => 205])
            ->assertRedirect('/packing')
            ->assertSessionHasNoErrors();

        $this->get('/packing')->assertInertia(fn (Assert $page) => $page
            ->where('packed.id', $order->id)
            ->where('packed.packaging', 'Mailer bag')
            ->where('packed.weight', 205)
            ->where('packed.label_url', route('packing.label', ['order' => $order->id]))
            ->where('ready', []));
    });

    test('a bad weight is refused with a reason', function (mixed $weight, string $message) {
        $order = paidOrder([[$this->tee, 1]]);
        packReady($this->picker);

        $this->from("/packing?order={$order->id}")
            ->post("/packing/{$order->id}/pack", ['weight' => $weight])
            ->assertRedirect("/packing?order={$order->id}")
            ->assertSessionHasErrors(['weight' => $message]);

        expect($order->fresh()->status)->toBe('consolidated');
    })->with([
        'missing' => ['', 'Weigh the garments and enter the weight.'],
        'not whole grams' => ['1.5', 'Enter the weight in whole grams.'],
        'far off' => [900, 'Weighs 900 g, expected about 200 g: check for an extra garment.'],
    ]);

    test('the chosen packaging goes through the route, and a too-small one is refused', function () {
        $heavy = Product::factory()->create(['weight' => 1100]);
        stockUp($heavy, shelfAt('A', 4, 1), 5);
        $order = paidOrder([[$heavy, 1]]); // 1,100 g: over the Mailer bag's 1,000 g
        packReady($this->picker);
        $bag = Packaging::where('name', 'Mailer bag')->sole();
        $largeBox = Packaging::where('name', 'Large box')->sole();

        $this->from("/packing?order={$order->id}")
            ->post("/packing/{$order->id}/pack", ['weight' => 1100, 'packaging_id' => $bag->id])
            ->assertSessionHasErrors(['packaging' => "A Mailer bag can't take this: it holds 2 garments up to 1,000 g, and this is 1 at 1,100 g."]);

        $this->post("/packing/{$order->id}/pack", ['weight' => 1100, 'packaging_id' => $largeBox->id])
            ->assertRedirect('/packing');

        expect($order->fresh()->packaging->name)->toBe('Large box');
    });

    test('the label opens as a PDF', function () {
        $order = paidOrder([[$this->tee, 1]]);
        packReady($this->picker);
        $this->packing->pack($order->id, 200);

        $this->get("/packing/{$order->id}/label")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    });

    test('a missing label file is made again', function () {
        $order = paidOrder([[$this->tee, 1]]);
        packReady($this->picker);
        $packed = $this->packing->pack($order->id, 200);
        Storage::disk('local')->delete($packed->label_path);

        $this->get("/packing/{$order->id}/label")->assertOk();
        Storage::disk('local')->assertExists($packed->label_path);
    });

    test('an order not yet packed has no label', function () {
        $order = paidOrder([[$this->tee, 1]]);

        $this->get("/packing/{$order->id}/label")->assertNotFound();
    });

    test('looking up a packed order offers its label again', function () {
        $order = paidOrder([[$this->tee, 1]]);
        packReady($this->picker);
        $this->packing->pack($order->id, 200);

        $this->get("/packing?order={$order->id}")->assertInertia(fn (Assert $page) => $page
            ->where('error', "Order {$order->id} has already been packed.")
            ->where('reprint', route('packing.label', ['order' => $order->id])));
    });

    test('packing and labels are hidden from other IPs and from customers', function () {
        $order = paidOrder([[$this->tee, 1]]);

        config(['admin.allowed_ips' => ['10.0.0.5']]);
        $this->post("/packing/{$order->id}/pack", ['weight' => 200])->assertNotFound();
        $this->get("/packing/{$order->id}/label")->assertNotFound();

        config(['admin.allowed_ips' => ['127.0.0.1']]);
        $this->actingAs(User::factory()->create());
        $this->post("/packing/{$order->id}/pack", ['weight' => 200])->assertNotFound();
        $this->get("/packing/{$order->id}/label")->assertNotFound();
    });
});

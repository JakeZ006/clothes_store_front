<?php

use App\Models\Order;
use App\Models\PickList;
use App\Models\Pigeonhole;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\PackagingSeeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/*
 * People at the same station acting at the same moment: pickers asking for lists (stretch goal 1),
 * operators scanning in, packers packing.
 *
 * The other tests run in one process on an in-memory database, where two requests can't overlap.
 * These start separate PHP processes against one database file, hold them all until the same
 * instant, then let each act (tests/Support/race-station.php), as several requests would arrive on
 * the server together.
 */

const RACERS = 4;

beforeEach(function () {
    $this->file = storage_path('framework/testing/race-'.bin2hex(random_bytes(4)).'.sqlite');
    $this->labels = storage_path('framework/testing/race-labels-'.bin2hex(random_bytes(4)));
    @mkdir(dirname($this->file), 0777, true);
    touch($this->file);

    // The same settings as the app's sqlite connection (WAL, busy timeout, transaction mode),
    // on the shared file.
    config(['database.connections.race' => [
        ...config('database.connections.sqlite'),
        'database' => $this->file,
    ]]);

    Artisan::call('migrate', ['--database' => 'race', '--force' => true]);

    // Set up on the shared file from here on (the processes use it too).
    config(['database.default' => 'race']);

    $this->product = Product::factory()->create(['weight' => 300]);
    stockUp($this->product, shelfAt('A', 1, 1), 1000);
});

afterEach(function () {
    config(['database.default' => 'sqlite']);
    DB::purge('race');

    foreach (['', '-wal', '-shm'] as $suffix) {
        @unlink($this->file.$suffix);
    }

    File::deleteDirectory($this->labels);
});

/**
 * Run one process per [action, id], all released at the same instant, and return what each printed.
 *
 * @param  list<array{0: string, 1: int}>  $actions
 * @return Collection<int, array<string, mixed>>
 */
function race(string $file, string $labels, array $actions): Collection
{
    // Every process boots, then waits for the same instant before acting.
    $releaseAt = microtime(true) + 5;

    $processes = collect($actions)->map(function (array $action) use ($file, $labels, $releaseAt) {
        $process = new Process(
            [PHP_BINARY, base_path('tests/Support/race-station.php'), $action[0], (string) $action[1], sprintf('%.6f', $releaseAt)],
            base_path(),
            ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $file, 'DB_URL' => '', 'RACE_STORAGE' => $labels],
            timeout: 60,
        );
        $process->start();

        return $process;
    });

    $results = $processes->map(function (Process $process) {
        $process->wait();

        return json_decode(trim($process->getOutput()), true)
            ?? ['ok' => false, 'error' => trim($process->getErrorOutput()), 'started_at' => 0, 'finished_at' => 0];
    });

    // They really did overlap: the last to start began before the first had finished.
    expect($results->max('started_at'))->toBeLessThan($results->min('finished_at'));

    // Nobody got an error: losing a race means waiting a moment, not a failed request.
    foreach ($results as $result) {
        expect($result['ok'])->toBeTrue($result['error'] ?? '');
    }

    return $results;
}

test('pickers asking at the same moment never get the same unit', function () {
    foreach (range(1, RACERS * 10) as $minutesAgo) {
        paidOrder([[$this->product, 1]], minutesAgo: $minutesAgo);
    }
    $pickers = User::factory()->picker()->count(RACERS)->create();

    $results = race($this->file, $this->labels, $pickers->map(fn (User $picker) => ['start', $picker->id])->all());

    // No unit is on two lists.
    $handedOut = $results->pluck('units')->flatten();
    expect($handedOut)->toHaveCount(RACERS * 10)
        ->and($handedOut->unique())->toHaveCount(RACERS * 10);

    // The database agrees: one list each, ten units on each, every unit on exactly one.
    expect(PickList::count())->toBe(RACERS)
        ->and(PickList::withCount('units')->pluck('units_count')->unique()->all())->toBe([10])
        ->and(Unit::whereNull('pick_list_id')->count())->toBe(0);
});

test('operators scanning at the same moment never share a pigeonhole', function () {
    // RACERS orders of 2 garments, all picked; one garment of each is scanned in at once.
    $orders = collect(range(1, RACERS))->map(fn (int $i) => paidOrder([[$this->product, 2]], minutesAgo: $i));
    foreach (range(1, RACERS) as $i) {
        Pigeonhole::factory()->create(['code' => sprintf('PH-%02d', $i)]);
    }
    pickEverything(User::factory()->picker()->create());

    $results = race($this->file, $this->labels, $orders->map(fn (Order $order) => ['scan', $order->units()->first()->id])->all());

    // Each order got a pigeonhole of its own.
    expect($results->pluck('pigeonhole')->unique())->toHaveCount(RACERS)
        ->and(Pigeonhole::whereNotNull('order_id')->distinct()->count('order_id'))->toBe(RACERS)
        ->and(Unit::where('status', 'consolidated')->count())->toBe(RACERS);
});

test('packers packing at the same moment each pack their own order', function () {
    // RACERS orders of 2 garments, picked and scanned in: all ready to pack.
    $this->seed(PackagingSeeder::class);
    $orders = collect(range(1, RACERS))->map(fn (int $i) => paidOrder([[$this->product, 2]], minutesAgo: $i));
    foreach (range(1, RACERS) as $i) {
        Pigeonhole::factory()->create(['code' => sprintf('PH-%02d', $i)]);
    }
    packReady(User::factory()->picker()->create());

    race($this->file, $this->labels, $orders->map(fn (Order $order) => ['pack', $order->id])->all());

    // Every order packed, every pigeonhole free again, every label written.
    expect(Order::where('status', 'packed')->count())->toBe(RACERS)
        ->and(Pigeonhole::whereNotNull('order_id')->count())->toBe(0)
        ->and(glob($this->labels.'/labels/*.pdf'))->toHaveCount(RACERS);
});

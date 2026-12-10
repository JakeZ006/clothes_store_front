<?php

/*
 * One person at a station doing one thing, run as its own PHP process by
 * tests/Feature/StationConcurrencyTest.php so several really do it at the same moment.
 *
 *     php tests/Support/race-station.php <action> <id> <release at (unix time, float)>
 *
 *     start <picker id>   ask for a pick list (Picking::start)
 *     scan  <unit id>     scan a picked garment in at consolidation (Consolidation::scan)
 *     pack  <order id>    pack a consolidated order at its expected weight (Packing::pack)
 *
 * The database comes from DB_CONNECTION / DB_DATABASE in the environment; labels are written under
 * RACE_STORAGE (never the real storage folder). Boots the app, waits until the release time (so
 * every process starts together, whatever its boot time), does the action and prints one line of
 * JSON.
 */

use App\Models\User;
use App\Services\Consolidation;
use App\Services\Packing;
use App\Services\Picking;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if ($storage = getenv('RACE_STORAGE')) {
    config(['filesystems.disks.local.root' => $storage]);
}

[, $action, $id, $releaseAt] = $argv;
$id = (int) $id;

// Anything slow to load (the picker) is loaded before the release, so only the action races.
$picker = $action === 'start' ? User::findOrFail($id) : null;
$weight = $action === 'pack' ? app(Packing::class)->prepare($id)['expected_weight'] : null;

while (microtime(true) < (float) $releaseAt) {
    usleep(200);
}

$startedAt = microtime(true);

try {
    $result = match ($action) {
        'start' => ['units' => app(Picking::class)->start($picker)->units()->pluck('units.id')->all()],
        'scan' => app(Consolidation::class)->scan($id),
        'pack' => ['order' => app(Packing::class)->pack($id, $weight)->only(['id', 'status', 'label_path'])],
    };

    $result = ['ok' => true, ...$result];
} catch (Throwable $exception) {
    $result = ['ok' => false, 'error' => $exception::class.': '.$exception->getMessage()];
}

echo json_encode([...$result, 'started_at' => $startedAt, 'finished_at' => microtime(true)]), PHP_EOL;

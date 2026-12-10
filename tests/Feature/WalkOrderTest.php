<?php

use App\Models\Location;
use App\Models\Unit;
use App\Support\WalkOrder;

// Pickers walk aisles in order, each from bay 1 up, unless they leave one aisle past halfway and
// the next aisle's first stop is past halfway too: then that aisle is walked from the far end.

beforeEach(function () {
    // Aisles A to D, 5 bays each, 4 shelves per bay, like the seeded warehouse.
    // "Past halfway" means bays 3, 4 and 5.
    foreach (['A', 'B', 'C', 'D'] as $aisle) {
        foreach (range(1, 5) as $bay) {
            foreach (range(1, 4) as $shelf) {
                Location::factory()->create(['aisle' => $aisle, 'bay' => $bay, 'shelf' => $shelf]);
            }
        }
    }
});

/**
 * Walk order for units at these shelf codes (e.g. "A-05-1"), given in any order, as codes.
 *
 * @param  list<string>  $codes
 * @return list<string>
 */
function walk(array $codes): array
{
    $units = collect($codes)->map(function (string $code, int $index) {
        [$aisle, $bay, $shelf] = explode('-', $code);

        $unit = new Unit;
        $unit->id = $index + 1;

        return $unit->setRelation('location', Location::where(['aisle' => $aisle, 'bay' => (int) $bay, 'shelf' => (int) $shelf])->sole());
    });

    return WalkOrder::sort($units->shuffle())
        ->map(fn (Unit $unit) => sprintf('%s-%02d-%d', $unit->location->aisle, $unit->location->bay, $unit->location->shelf))
        ->all();
}

test('the next aisle is walked from the far end when both ends of the hop are past halfway', function () {
    expect(walk(['A-05-1', 'B-04-1', 'B-05-1']))->toBe(['A-05-1', 'B-05-1', 'B-04-1']);
});

test('the next aisle is walked from the start when the picker left the last one before halfway', function () {
    expect(walk(['A-02-1', 'B-04-1', 'B-05-1']))->toBe(['A-02-1', 'B-04-1', 'B-05-1']);
});

test('the next aisle is walked from the far end even when it also has stops near its start', function () {
    // Pick list 2: from A-05, cross at the far end and walk B back down, not back to B-01 and up again.
    expect(walk(['A-01-2', 'A-04-3', 'A-05-1', 'B-01-4', 'B-02-2', 'B-03-3', 'B-05-1']))
        ->toBe(['A-01-2', 'A-04-3', 'A-05-1', 'B-05-1', 'B-03-3', 'B-02-2', 'B-01-4']);
});

test('the next aisle is walked from the start when all its stops are in its near half', function () {
    expect(walk(['A-05-1', 'B-01-1', 'B-02-1']))->toBe(['A-05-1', 'B-01-1', 'B-02-1']);
});

test('the middle bay counts as past halfway: carrying on to the far end is no longer than walking back', function () {
    // Leaving A from its middle bay.
    expect(walk(['A-03-1', 'B-04-1', 'B-05-1']))->toBe(['A-03-1', 'B-05-1', 'B-04-1'])
        // B's furthest stop is its middle bay.
        ->and(walk(['A-05-1', 'B-01-1', 'B-03-1']))->toBe(['A-05-1', 'B-03-1', 'B-01-1']);
});

test('the bay before the middle does not count', function () {
    expect(walk(['A-02-1', 'B-04-1', 'B-05-1']))->toBe(['A-02-1', 'B-04-1', 'B-05-1'])
        ->and(walk(['A-05-1', 'B-01-1', 'B-02-1']))->toBe(['A-05-1', 'B-01-1', 'B-02-1']);
});

test('with an even number of bays, the far half counts', function () {
    expect(WalkOrder::pastHalfway(2, 4))->toBeFalse()
        ->and(WalkOrder::pastHalfway(3, 4))->toBeTrue();
});

test('each hop is judged from where the picker actually finished the aisle before', function () {
    // B is reversed and ends at B-04, still past halfway, so C is reversed too.
    expect(walk(['A-05-1', 'B-04-1', 'B-05-1', 'C-04-1', 'C-05-1']))
        ->toBe(['A-05-1', 'B-05-1', 'B-04-1', 'C-05-1', 'C-04-1']);

    // B is reversed and ends at B-01, back at the start, so C goes forwards.
    expect(walk(['A-05-1', 'B-01-1', 'B-05-1', 'C-04-1', 'C-05-1']))
        ->toBe(['A-05-1', 'B-05-1', 'B-01-1', 'C-04-1', 'C-05-1']);

    // B goes forwards and ends at B-02, near the start, so C goes forwards too.
    expect(walk(['A-05-1', 'B-01-1', 'B-02-1', 'C-04-1', 'C-05-1']))
        ->toBe(['A-05-1', 'B-01-1', 'B-02-1', 'C-04-1', 'C-05-1']);
});

test('an aisle walked from the far end puts the picker back at the start for the next one', function () {
    // A ends at A-05: B is reversed and ends at B-02, near the start, so C goes forwards again.
    expect(walk(['A-01-1', 'A-05-1', 'B-02-1', 'B-05-1', 'C-01-1', 'C-05-1']))
        ->toBe(['A-01-1', 'A-05-1', 'B-05-1', 'B-02-1', 'C-01-1', 'C-05-1']);

    // Snaking through four aisles: forwards, back, forwards, back.
    expect(walk(['A-01-1', 'A-05-1', 'B-01-1', 'B-05-1', 'C-01-1', 'C-05-1', 'D-01-1', 'D-05-1']))
        ->toBe(['A-01-1', 'A-05-1', 'B-05-1', 'B-01-1', 'C-01-1', 'C-05-1', 'D-05-1', 'D-01-1']);
});

test('the first aisle is always walked from the start', function () {
    expect(walk(['A-05-1', 'A-04-1']))->toBe(['A-04-1', 'A-05-1']);
});

test('shelves in a bay stay in order, and units on the same shelf keep id order, when reversed', function () {
    expect(walk(['A-05-1', 'B-04-2', 'B-04-1', 'B-05-2', 'B-05-1']))
        ->toBe(['A-05-1', 'B-05-1', 'B-05-2', 'B-04-1', 'B-04-2']);
});

<?php

use Spatie\Period\Boundaries;
use Spatie\Period\Exceptions\CannotComparePeriods;
use Spatie\Period\Period;
use Spatie\Period\PeriodCollection;
use Spatie\Period\Precision;

it('can determine if two periods overlap with each other', function (Period $a, Period $b) {
    expect($a->overlapsWith($b))->toBeTrue();
})->with('overlapping_dates');

/**
 * A        [===========]
 * B            [============]
 *
 * OVERLAP      [=======]
 */
it('can determine an overlap period between two other periods', function () {
    $a = Period::make('2018-01-01', '2018-01-15');

    $b = Period::make('2018-01-10', '2018-01-30');

    $overlapPeriod = Period::make('2018-01-10', '2018-01-15');

    expect($a->overlap($b)->equals($overlapPeriod))->toBeTrue();
});

/**
 * A       [========]
 * B                   [==]
 * C                           [=====]
 * D              [===============]
 *
 * OVERLAP        [=]   [==]   [==]
 */
it('can determine multiple overlap periods between two other periods', function () {
    $a = Period::make('2018-01-01', '2018-01-31');
    $b = Period::make('2018-02-10', '2018-02-20');
    $c = Period::make('2018-03-01', '2018-03-31');
    $d = Period::make('2018-01-20', '2018-03-10');

    $overlapPeriods = $d->overlapAny($a, $b, $c);

    expect($overlapPeriods)->toHaveCount(3);

    expect($overlapPeriods[0]->equals(Period::make('2018-01-20', '2018-01-31')))->toBeTrue();
    expect($overlapPeriods[1]->equals(Period::make('2018-02-10', '2018-02-20')))->toBeTrue();
    expect($overlapPeriods[2]->equals(Period::make('2018-03-01', '2018-03-10')))->toBeTrue();
});

/**
 * A              [============]
 * B                   [==]
 * C                   [=======]
 *
 * OVERLAP             [==]
 */
it('can determine the overlap between multiple periods', function () {
    $a = Period::make('2018-01-01', '2018-01-31');
    $b = Period::make('2018-01-10', '2018-01-15');
    $c = Period::make('2018-01-10', '2018-01-31');

    $overlap = $a->overlap($b, $c);

    expect($overlap->equals(Period::make('2018-01-10', '2018-01-15')))->toBeTrue();
});

/**
 * A              [============]
 * B                                    [==]
 * C                   [=======]
 *
 * OVERLAP             /
 */
it('overlap all returns null when no overlaps', function () {
    $a = Period::make('2018-01-01', '2018-02-01');
    $b = Period::make('2018-05-10', '2018-06-01');
    $c = Period::make('2018-01-10', '2018-02-01');

    $overlap = $a->overlap($b, $c);

    expect($overlap)->toBeNull();
});

it('non overlapping dates return an empty collection', function () {
    $a = Period::make('2019-01-01', '2019-01-31');
    $b = Period::make('2019-02-01', '2019-02-28');

    expect($a->overlapAny($b)->isEmpty())->toBeTrue();
});

it('can determine that two periods do not overlap', function () {
    $a = Period::make('2018-01-05', '2018-01-10');
    $b = Period::make('2018-01-22', '2018-01-30');

    $overlap = $a->overlap($b);

    expect($overlap)->toBeNull();
});

it('can determine that two periods do not overlap with each other', function (Period $a, Period $b) {
    expect($a->overlapsWith($b))->toBeFalse();
})->with('no_overlapping_dates');

it('passing empty period collection returns null', function () {
    $current = Period::make('2018-01-01', '2018-01-31');
    $emptyCollection = new PeriodCollection();

    $diff = $current->overlap(...$emptyCollection);

    expect($diff)->toBeNull();
});

it('rejects empty periods inside a window in either order', function () {
    $window = Period::make('2024-01-01', '2024-01-31');
    $empty = Period::make('2024-01-10', '2024-01-11', boundaries: Boundaries::EXCLUDE_ALL());

    expect($window->overlap($empty))->toBeNull();
    expect($empty->overlap($window))->toBeNull();
});

it('keeps a shared endpoint but excludes disjoint periods on either side', function () {
    $window = Period::make('2024-01-10', '2024-01-12');
    $periods = new PeriodCollection(
        Period::make('2024-01-01', '2024-01-09'),
        Period::make('2024-01-12', '2024-01-20'),
        Period::make('2024-01-13', '2024-01-31'),
    );

    $matches = $periods->intersect($window);

    expect($matches)->toHaveCount(1);
    expect($matches[0]->equals(Period::make('2024-01-12', '2024-01-12')))->toBeTrue();
});

it('overlaps a shared endpoint only when both periods include it', function (bool $excludeEnd, bool $excludeStart) {
    $first = Period::make('2024-01-01', '2024-01-10', boundaries: $excludeEnd ? Boundaries::EXCLUDE_END() : Boundaries::EXCLUDE_NONE());
    $second = Period::make('2024-01-10', '2024-01-20', boundaries: $excludeStart ? Boundaries::EXCLUDE_START() : Boundaries::EXCLUDE_NONE());

    foreach ([$first->overlap($second), $second->overlap($first)] as $overlap) {
        if ($excludeEnd || $excludeStart) {
            expect($overlap)->toBeNull();

            continue;
        }

        expect($overlap->equals(Period::make('2024-01-10', '2024-01-10')))->toBeTrue();
    }
})->with([
    [false, false],
    [true, false],
    [false, true],
    [true, true],
]);

it('rejects mismatched precisions even for disjoint periods in either order', function (string $start, string $end) {
    $window = Period::make('2024-01-10', '2024-01-20');
    $other = Period::make($start, $end, Precision::HOUR());

    expect(fn () => $window->overlap($other))->toThrow(CannotComparePeriods::class);
    expect(fn () => $other->overlap($window))->toThrow(CannotComparePeriods::class);
})->with([
    ['2024-01-01', '2024-01-02'],
    ['2024-01-12', '2024-01-15'],
    ['2024-01-25', '2024-01-30'],
]);

it('compares overlap endpoints as instants across timezones', function (string $start, string $end, ?string $expectedStart, ?string $expectedEnd) {
    $window = Period::make(
        new DateTimeImmutable('2024-01-10 10:00:00 UTC'),
        new DateTimeImmutable('2024-01-10 12:00:00 UTC'),
        Precision::HOUR(),
    );
    $other = Period::make(new DateTimeImmutable($start), new DateTimeImmutable($end), Precision::HOUR());

    foreach ([$window->overlap($other), $other->overlap($window)] as $overlap) {
        if ($expectedStart === null) {
            expect($overlap)->toBeNull();

            continue;
        }

        expect($overlap->includedStart()->getTimestamp())->toBe((new DateTimeImmutable($expectedStart))->getTimestamp());
        expect($overlap->includedEnd()->getTimestamp())->toBe((new DateTimeImmutable($expectedEnd))->getTimestamp());
    }
})->with([
    ['2024-01-10 06:00:00 America/New_York', '2024-01-10 08:00:00 America/New_York', '2024-01-10 11:00:00 UTC', '2024-01-10 12:00:00 UTC'],
    ['2024-01-10 21:00:00 Asia/Tokyo', '2024-01-10 22:00:00 Asia/Tokyo', '2024-01-10 12:00:00 UTC', '2024-01-10 12:00:00 UTC'],
    ['2024-01-10 09:00:00 Asia/Tokyo', '2024-01-10 11:00:00 Asia/Tokyo', null, null],
    ['2024-01-10 09:00:00 America/New_York', '2024-01-10 11:00:00 America/New_York', null, null],
]);

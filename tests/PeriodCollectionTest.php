<?php

use Spatie\Period\Boundaries;
use Spatie\Period\Exceptions\CannotComparePeriods;
use Spatie\Period\Period;
use Spatie\Period\PeriodCollection;
use Spatie\Period\Precision;

it('can resume at an appended period after reaching the end of a list', function () {
    $collection = new PeriodCollection();
    expect($collection->valid())->toBeFalse();

    $first = Period::make('2024-01-01', '2024-01-02');
    $second = Period::make('2024-01-03', '2024-01-04');
    $collection[] = $first;
    $collection->next();
    expect($collection->valid())->toBeFalse();

    $collection[] = $second;
    expect($collection->valid())->toBeTrue();
    expect($collection->current())->toBe($second);
    expect(iterator_to_array($collection))->toBe([$first, $second]);
});

/**
 * A            [=====]      [===========]
 * B          [=========]          [========]
 *
 * OVERLAP      [=====]            [=====]
 */
it('can determine multiple overlaps for a single collection', function () {
    $a = new PeriodCollection(
        Period::make('2018-01-05', '2018-01-10'),
        Period::make('2018-01-20', '2018-01-25')
    );

    $b = new PeriodCollection(
        Period::make('2018-01-01', '2018-01-15'),
        Period::make('2018-01-22', '2018-01-30')
    );

    $overlapPeriods = $a->overlapAll($b);

    expect($overlapPeriods)->toHaveCount(2);

    expect($overlapPeriods[0]->equals(Period::make('2018-01-05', '2018-01-10')))->toBeTrue();
    expect($overlapPeriods[1]->equals(Period::make('2018-01-22', '2018-01-25')))->toBeTrue();
});

/**
 *
 * A            [=====]      [===========]
 * B            [=================]
 * C                [====================]
 *
 * OVERLAP          [=]      [====]
 */
it('can determine multiple overlaps for multiple collections', function () {
    $a = new PeriodCollection(
        Period::make('2018-01-01', '2018-01-07'),
        Period::make('2018-01-15', '2018-01-25')
    );

    $b = new PeriodCollection(
        Period::make('2018-01-01', '2018-01-20')
    );

    $c = new PeriodCollection(
        Period::make('2018-01-06', '2018-01-25')
    );

    $overlapPeriods = $a->overlapAll($b, $c);

    expect($overlapPeriods)->toHaveCount(2);

    expect($overlapPeriods[0]->equals(Period::make('2018-01-06', '2018-01-07')))->toBeTrue();
    expect($overlapPeriods[1]->equals(Period::make('2018-01-15', '2018-01-20')))->toBeTrue();
});

/**
 * A            [==]               [===]
 * B                              [=]
 * B           [=============================]
 * B             []
 *
 * OVERLAP      [==]               []
 * OVERLAP       []                [===]
 */
it('determines overlaps with unsorted periods in the order of both collections', function () {
    $a = new PeriodCollection(
        Period::make('2018-01-02', '2018-01-05'),
        Period::make('2018-01-21', '2018-01-25')
    );

    $b = new PeriodCollection(
        Period::make('2018-01-20', '2018-01-22'),
        Period::make('2018-01-01', '2018-01-31'),
        Period::make('2018-01-03', '2018-01-04')
    );

    $overlapPeriods = $a->overlapAll($b);

    expect($overlapPeriods)->toHaveCount(4);

    expect($overlapPeriods[0]->equals(Period::make('2018-01-02', '2018-01-05')))->toBeTrue();
    expect($overlapPeriods[1]->equals(Period::make('2018-01-03', '2018-01-04')))->toBeTrue();
    expect($overlapPeriods[2]->equals(Period::make('2018-01-21', '2018-01-22')))->toBeTrue();
    expect($overlapPeriods[3]->equals(Period::make('2018-01-21', '2018-01-25')))->toBeTrue();
});

it('cannot determine overlaps with periods of another precision', function () {
    $a = new PeriodCollection(Period::make('2018-01-01', '2018-01-05'));
    $b = new PeriodCollection(Period::make('2019-01-01', '2019-03-01', Precision::MONTH()));

    expect(fn () => $a->overlapAll($b))->toThrow(CannotComparePeriods::class);
});

it('determines no overlaps with an empty collection', function () {
    $a = new PeriodCollection(Period::make('2018-01-01', '2018-01-05'));
    $empty = new PeriodCollection();

    expect($a->overlapAll($empty))->toHaveCount(0);
    expect($empty->overlapAll($a))->toHaveCount(0);
});

it('keeps insertion order for equal starts when sorting keyed periods', function () {
    $first = Period::make('2018-01-01', '2018-01-20');
    $second = Period::make('2018-01-01', '2018-01-10');
    $collection = new PeriodCollection(z: $first, a: $second);

    expect(iterator_to_array($collection->sort()))->toBe([$first, $second]);
});

it('determines overlaps in insertion order with keyed periods', function () {
    $first = Period::make('2018-01-01', '2018-01-20');
    $second = Period::make('2018-01-01', '2018-01-10');
    $collection = new PeriodCollection(Period::make('2018-01-01', '2018-01-31'));

    $overlaps = $collection->overlapAll(new PeriodCollection(z: $first, a: $second));

    expect($overlaps)->toHaveCount(2);
    expect($overlaps[0]->equals($first))->toBeTrue();
    expect($overlaps[1]->equals($second))->toBeTrue();
});

it('determines boundaries gaps and union after the first period is removed', function () {
    $first = Period::make('2018-01-01', '2018-01-05');
    $second = Period::make('2018-01-10', '2018-01-15');
    $third = Period::make('2018-01-20', '2018-01-25');
    $collection = new PeriodCollection($first, $second, $third);

    unset($collection[0]);

    expect($collection->boundaries()->equals(Period::make('2018-01-10', '2018-01-25')))->toBeTrue();

    $gaps = $collection->gaps();

    expect($gaps)->toHaveCount(1);
    expect($gaps[0]->equals(Period::make('2018-01-16', '2018-01-19')))->toBeTrue();

    $union = $collection->union();

    expect($union)->toHaveCount(2);
    expect($union[0]->equals($second))->toBeTrue();
    expect($union[1]->equals($third))->toBeTrue();
});

it('reduces periods appended by the callback', function () {
    $period = Period::make('2018-01-01', '2018-01-05');
    $collection = new PeriodCollection($period, $period);

    $count = $collection->reduce(function (int $count) use ($collection, $period) {
        if ($count === 0) {
            $collection[] = $period;
        }

        return $count + 1;
    }, 0);

    expect($count)->toBe(3);
});

/**
 * A                   [====]
 * B                               [========]
 * C           [=====]
 * D                                             [====]
 *
 * BOUNDARIES  [=======================================]
 */
it('can determine the boundaries of a collection', function () {
    $collection = new PeriodCollection(
        Period::make('2018-01-01', '2018-01-05'),
        Period::make('2018-01-10', '2018-01-15'),
        Period::make('2018-01-20', '2018-01-25'),
        Period::make('2018-01-30', '2018-01-31')
    );

    $boundaries = $collection->boundaries();

    expect($boundaries->equals(Period::make('2018-01-01', '2018-01-31')))->toBeTrue();
});

/**
 * A                   [====]
 * B                               [========]
 * C         [=====]
 * D                                             [====]
 *
 * GAPS             [=]      [====]          [==]
 */
it('can determine the gaps of a collection', function () {
    $collection = new PeriodCollection(
        Period::make('2018-01-01', '2018-01-05'),
        Period::make('2018-01-10', '2018-01-15'),
        Period::make('2018-01-20', '2018-01-25'),
        Period::make('2018-01-30', '2018-01-31')
    );

    $gaps = $collection->gaps();

    expect($gaps)->toHaveCount(3);

    expect($gaps[0]->equals(Period::make('2018-01-06', '2018-01-09')))->toBeTrue();
    expect($gaps[1]->equals(Period::make('2018-01-16', '2018-01-19')))->toBeTrue();
    expect($gaps[2]->equals(Period::make('2018-01-26', '2018-01-29')))->toBeTrue();
});

/**
 * A         [=====)
 * B         [=====)
 * C         [=====)
 *
 * GAP
 */
it('no gaps when periods fully overlap and end excluded', function () {
    $collection = new PeriodCollection(
        Period::make('2018-01-01', '2018-01-05', boundaries: Boundaries::EXCLUDE_END()),
        Period::make('2018-01-01', '2018-01-05', boundaries: Boundaries::EXCLUDE_END()),
        Period::make('2018-01-01', '2018-01-05', boundaries: Boundaries::EXCLUDE_END())
    );

    $gaps = $collection->gaps();

    expect($gaps)->toHaveCount(0);
});

/**
 * A        [========================]
 * B    [================]
 * C                    [=====================]
 * D                                    [=====]
 *
 * LIMIT        [===============]
 *
 * A            [===============]
 * B            [========]
 * C                    [=======]
 */
it('intersect test', function () {
    $collection = new PeriodCollection(
        Period::make('2019-01-05', '2019-01-15'),
        Period::make('2019-01-01', '2019-01-10'),
        Period::make('2019-01-10', '2019-01-15'),
        Period::make('2019-02-01', '2019-02-15')
    );

    $intersect = $collection->intersect(Period::make('2019-01-09', '2019-01-11'));

    expect($intersect)->toHaveCount(3);

    expect($intersect[0]->equals(Period::make('2019-01-09', '2019-01-11')))->toBeTrue();
    expect($intersect[1]->equals(Period::make('2019-01-09', '2019-01-10')))->toBeTrue();
    expect($intersect[2]->equals(Period::make('2019-01-10', '2019-01-11')))->toBeTrue();
});

/**
 * A           [=======] [===============]
 *
 * SUBTRACT                      [=]
 *
 * RESULT      [=======] [======]   [====]
 */
it('subtract a period from period collection', function () {
    $a = new PeriodCollection(
        Period::make('1987-02-01', '1987-02-10'),
        Period::make('1987-02-11', '1987-02-28')
    );

    $subtract = Period::make('1987-02-20', '1987-02-21');

    $result = $a->subtract($subtract);

    expect(Period::make('1987-02-01', '1987-02-10')->equals($result[0]))->toBeTrue();
    expect(Period::make('1987-02-11', '1987-02-19')->equals($result[1]))->toBeTrue();
    expect(Period::make('1987-02-22', '1987-02-28')->equals($result[2]))->toBeTrue();
});

it('reuses bookings across overlapping shifts and preserves excluded bounds', function () {
    $period = fn (string $start, string $end) => Period::make(
        new DateTimeImmutable("2024-01-01 {$start} UTC"),
        new DateTimeImmutable("2024-01-01 {$end} UTC"),
        Precision::MINUTE(),
        Boundaries::EXCLUDE_END(),
    );
    $shifts = new PeriodCollection($period('09:00', '12:00'), $period('10:00', '11:00'), $period('13:00', '14:00'));
    $bookings = new PeriodCollection(
        $period('08:00', '09:00'),
        $period('09:30', '10:30'),
        $period('10:00', '10:15'),
        $period('10:45', '12:00'),
    );

    $free = $shifts->subtract($bookings);

    expect($free)->toHaveCount(4);
    foreach (['09:00-09:30', '10:30-10:45', '10:30-10:45', '13:00-14:00'] as $index => $expected) {
        expect($free[$index]->isEndExcluded())->toBeTrue();
        expect($free[$index]->start()->format('H:i') . '-' . $free[$index]->end()->format('H:i'))->toBe($expected);
    }
});

it('preserves included minutes for every boundary in collection operations', function (Boundaries $boundaries, array $subtraction, array $union, array $gaps, string $timezone) {
    $period = fn (string $start, string $end) => Period::make(
        new DateTimeImmutable("2024-01-01 {$start} {$timezone}"),
        new DateTimeImmutable("2024-01-01 {$end} {$timezone}"),
        Precision::MINUTE(),
        $boundaries,
    );
    $first = $period('10:00', '11:00');
    $bookings = new PeriodCollection($first, $first, $period('11:00', '12:00'));
    unset($bookings[0]);

    $free = (new PeriodCollection($period('09:00', '13:00')))->subtract($bookings);
    $includedMinutes = fn (PeriodCollection $collection) => array_map(
        fn (Period $period) => $period->includedStart()->format('H:i') . '-' . $period->includedEnd()->format('H:i'),
        iterator_to_array($collection),
    );

    expect($includedMinutes($free))->toBe($subtraction);
    expect($includedMinutes($bookings->union()))->toBe($union);
    expect($includedMinutes($bookings->gaps()))->toBe($gaps);

    foreach ($free as $fragment) {
        expect($fragment->isStartIncluded())->toBe($boundaries->startIncluded());
        expect($fragment->isEndIncluded())->toBe($boundaries->endIncluded());
    }
})->with([
    [Boundaries::EXCLUDE_NONE(), ['09:00-09:59', '12:01-13:00'], ['10:00-12:00'], []],
    [Boundaries::EXCLUDE_START(), ['09:01-10:00', '12:01-13:00'], ['10:01-12:00'], []],
    [Boundaries::EXCLUDE_END(), ['09:00-09:59', '12:00-12:59'], ['10:00-11:59'], []],
    [Boundaries::EXCLUDE_ALL(), ['09:01-10:00', '11:00-11:00', '12:00-12:59'], ['10:01-10:59', '11:01-11:59'], ['11:00-11:00']],
])->with(['UTC', 'Europe/Berlin']);

/**
 * A           [=======] [===============]
 *
 * SUBTRACT       [=]            [=]
 *
 * RESULT      [=]   [=] [======]   [====]
 */
it('subtract a period collection from period collection', function () {
    $a = new PeriodCollection(
        Period::make('1987-02-01', '1987-02-10'),
        Period::make('1987-02-11', '1987-02-28')
    );

    $subtract = new PeriodCollection(
        Period::make('1987-02-05', '1987-02-06'),
        Period::make('1987-02-20', '1987-02-21'),
    );

    $result = $a->subtract($subtract);

    expect(Period::make('1987-02-01', '1987-02-04')->equals($result[0]))->toBeTrue();
    expect(Period::make('1987-02-07', '1987-02-10')->equals($result[1]))->toBeTrue();
    expect(Period::make('1987-02-11', '1987-02-19')->equals($result[2]))->toBeTrue();
    expect(Period::make('1987-02-22', '1987-02-28')->equals($result[3]))->toBeTrue();
});

it('can filter', function () {
    $collection = new PeriodCollection(
        Period::make('2019-01-01', '2019-01-02'),
        Period::make('2019-02-01', '2019-02-02')
    );

    $filtered = $collection->filter(function (Period $period) {
        return $period->startsAt(new DateTime('2019-01-01'));
    });

    expect($filtered)->toHaveCount(1);
    expect($filtered[0]->equals($collection[0]))->toBeTrue();
});

it('loops after filter', function () {
    $collection = new PeriodCollection(
        Period::make('2018-01-01', '2018-01-02'),
        Period::make('2018-01-10', '2018-01-15'),
        Period::make('2018-01-20', '2018-01-25'),
        Period::make('2018-01-30', '2018-01-31')
    );

    $filtered = $collection->filter(function (Period $period) {
        return $period->length() > 2;
    });

    $items = [];
    foreach ($filtered as $item) {
        $items[] = $item;
    }
    expect(count($items))->toEqual($filtered->count());
});

it('loops over the periods after an unset one', function () {
    $collection = new PeriodCollection(
        Period::make('2018-01-01', '2018-01-05'),
        Period::make('2018-01-10', '2018-01-15'),
        Period::make('2018-01-20', '2018-01-25')
    );

    unset($collection[1]);

    expect(array_keys(iterator_to_array($collection)))->toEqual([0, 2]);
    expect($collection->boundaries()->equals(Period::make('2018-01-01', '2018-01-25')))->toBeTrue();

    $gaps = $collection->gaps();

    expect($gaps)->toHaveCount(1);
    expect($gaps[0]->equals(Period::make('2018-01-06', '2018-01-19')))->toBeTrue();
});

it('skips periods unset while looping', function () {
    $collection = new PeriodCollection(
        Period::make('2018-01-01', '2018-01-05'),
        Period::make('2018-01-10', '2018-01-15'),
        Period::make('2018-01-20', '2018-01-25')
    );

    $keys = [];

    foreach ($collection as $key => $period) {
        if ($key === 0) {
            unset($collection[1]);
        }

        $keys[] = $key;
    }

    expect($keys)->toEqual([0, 2]);
});

it('loops over periods appended while looping', function () {
    $period = Period::make('2018-01-01', '2018-01-05');
    $collection = new PeriodCollection($period, $period);

    unset($collection[0]);

    $keys = [];

    foreach ($collection as $key => $current) {
        if ($key === 1) {
            $collection[] = $period;
        }

        $keys[] = $key;
    }

    expect($keys)->toEqual([1, 2]);
});

it('is valid before a rewind when the first key was unset', function () {
    $period = Period::make('2018-01-01', '2018-01-05');
    $collection = new PeriodCollection($period, $period);

    unset($collection[0]);

    expect($collection->valid())->toBeTrue();
    expect($collection->key())->toBe(1);
    expect($collection->current())->toBe($period);
    expect($collection->boundaries()->equals($period))->toBeTrue();
    expect($collection->gaps())->toHaveCount(0);
    expect($collection->union())->toHaveCount(1);
});

it('visits remaining integer keys even when inserted out of order', function () {
    $period = Period::make('2018-01-01', '2018-01-05');
    $collection = new PeriodCollection($period);
    $collection[10] = $period;
    $collection[3] = $period;
    $collection['label'] = $period;

    expect(array_keys(iterator_to_array($collection)))->toBe([0, 3, 10]);
});

it('substracts empty period collection', function () {
    $collection = new PeriodCollection(
        Period::make('2018-01-01', '2018-01-02'),
        Period::make('2018-01-10', '2018-01-15'),
        Period::make('2018-01-20', '2018-01-25'),
        Period::make('2018-01-30', '2018-01-31')
    );

    $emptyCollection = new PeriodCollection();

    $collection->subtract($emptyCollection);

    expect($collection)->toHaveCount(4);
});

it('filters duplicate periods in collection', function () {
    $collection = new PeriodCollection(
        Period::make('2018-01-01', '2018-01-02'),
        Period::make('2018-01-01', '2018-01-02'),
        Period::make('2018-01-01', '2018-01-02'),
        Period::make('2018-01-01', '2018-01-02'),
        Period::make('2018-01-01', '2018-01-02'),
        Period::make('2018-01-30', '2018-01-31')
    );

    $unique = $collection->unique();

    expect($collection)->toHaveCount(6);
    expect($unique)->toHaveCount(2);
    expect($unique[0]->equals($collection[0]))->toBeTrue();
    expect($unique[1]->equals($collection[5]))->toBeTrue();
});

it('filters duplicate hourly periods beyond the 32-bit timestamp range', function () {
    $date = new DateTimeImmutable('2040-01-01 00:00:00 UTC');
    $first = Period::make($date, $date, Precision::HOUR());
    $second = Period::make($date, $date, Precision::HOUR());

    $unique = (new PeriodCollection($first, $second))->unique();

    expect($unique)->toHaveCount(1);
    expect($unique[0])->toBe($second);
});

it('sorts collection', function () {
    $periods = [
        3 => Period::make('2018-01-30', '2018-01-31'),
        1 => Period::make('2018-01-10', '2018-01-15'),
        2 => Period::make('2018-01-20', '2018-01-25'),
        0 => Period::make('2018-01-01', '2018-01-02'),
    ];

    $collection = new PeriodCollection(...$periods);

    $sorted = $collection->sort();

    expect($sorted[0]->equals($periods[0]))->toBeTrue();
    expect($sorted[1]->equals($periods[1]))->toBeTrue();
    expect($sorted[2]->equals($periods[2]))->toBeTrue();
    expect($sorted[3]->equals($periods[3]))->toBeTrue();
});

it('merges nested and adjacent UTC minutes and keeps a one-minute gap', function () {
    $period = fn (string $start, string $end) => Period::make(
        new DateTimeImmutable("2024-01-01 {$start} UTC"),
        new DateTimeImmutable("2024-01-01 {$end} UTC"),
        Precision::MINUTE(),
        Boundaries::EXCLUDE_END(),
    );
    $collection = new PeriodCollection(
        $period('09:00', '10:00'),
        $period('09:00', '09:15'),
        $period('09:45', '10:15'),
        $period('10:15', '11:00'),
        $period('11:01', '11:02'),
    );

    $union = $collection->union();
    $gaps = $collection->gaps();

    expect($union)->toHaveCount(2);
    expect($union[0]->start()->format('H:i'))->toBe('09:00');
    expect($union[0]->end()->format('H:i'))->toBe('10:59');
    expect($union[1]->start()->format('H:i'))->toBe('11:01');
    expect($union[1]->end()->format('H:i'))->toBe('11:01');
    expect($gaps)->toHaveCount(1);
    expect($gaps[0]->start()->format('H:i'))->toBe('11:00');
    expect($gaps[0]->end()->format('H:i'))->toBe('11:00');
});

it('preserves overridden subtraction when a collection subclass computes its union', function () {
    $start = new DateTimeImmutable('2024-01-01 09:00 UTC');
    $collection = new class (
        Period::make($start, $start->modify('+1 hour'), Precision::MINUTE()),
        Period::make($start->modify('+2 hours'), $start->modify('+3 hours'), Precision::MINUTE()),
    ) extends PeriodCollection {
        public function subtract(PeriodCollection | Period $others): static
        {
            return new static();
        }
    };

    expect($collection->union())->toBeInstanceOf($collection::class)->toHaveCount(0);
});

it('returns the gaps of a collection subclass as that subclass', function () {
    $collection = new class (
        Period::make('2018-01-01', '2018-01-05'),
        Period::make('2018-01-10', '2018-01-15'),
    ) extends PeriodCollection {
    };

    $gaps = $collection->gaps();

    expect($gaps)->toBeInstanceOf($collection::class)->toHaveCount(1);
    expect($gaps[0]->equals(Period::make('2018-01-06', '2018-01-09')))->toBeTrue();
});

it('unions collection', function () {
    $collection = new PeriodCollection(
        Period::make('2018-01-30', '2018-01-31'),
        Period::make('2018-01-30', '2018-02-2'),
        Period::make('2018-02-04', '2018-02-05'),
        Period::make('2018-02-07', '2018-02-09'),
        Period::make('2018-02-12', '2018-02-14'),
        Period::make('2018-02-08', '2018-02-13')
    );

    $unioned = $collection->union();

    expect($unioned)->toHaveCount(3);
    expect($unioned[0]->start() == $collection[0]->start())->toBeTrue();
    expect($unioned[0]->end() == $collection[1]->end())->toBeTrue();
    expect($unioned[1]->start() == $collection[2]->start())->toBeTrue();
    expect($unioned[1]->end() == $collection[2]->end())->toBeTrue();
    expect($unioned[2]->start() == $collection[3]->start())->toBeTrue();
    expect($unioned[2]->end() == $collection[4]->end())->toBeTrue();
});

it('adds periods to a copy of the collection', function () {
    $collection = new PeriodCollection(Period::make('2018-01-01', '2018-01-05'));

    $added = $collection->add(Period::make('2018-01-10', '2018-01-15'), Period::make('2018-01-20', '2018-01-25'));

    expect($collection)->toHaveCount(1);
    expect($added)->toHaveCount(3);
    expect($added[2]->equals(Period::make('2018-01-20', '2018-01-25')))->toBeTrue();
});

it('maps periods', function () {
    $collection = new PeriodCollection(
        Period::make('2018-01-01', '2018-01-05'),
        Period::make('2018-01-10', '2018-01-15')
    );

    $renewed = $collection->map(fn (Period $period) => $period->renew());

    expect($renewed[0]->equals(Period::make('2018-01-06', '2018-01-10')))->toBeTrue();
    expect($renewed[1]->equals(Period::make('2018-01-16', '2018-01-21')))->toBeTrue();
    expect($collection[0]->equals(Period::make('2018-01-01', '2018-01-05')))->toBeTrue();
});

it('reduces periods', function () {
    $collection = new PeriodCollection(
        Period::make('2018-01-01', '2018-01-05'),
        Period::make('2018-01-10', '2018-01-15')
    );

    $length = $collection->reduce(fn (int $carry, Period $period) => $carry + $period->length(), 0);

    expect($length)->toEqual(11);
});

it('can be accessed as an array', function () {
    $collection = new PeriodCollection(Period::make('2018-01-01', '2018-01-05'));

    expect(isset($collection[0]))->toBeTrue();
    expect(isset($collection[1]))->toBeFalse();
    expect($collection[1])->toBeNull();

    $collection[0] = Period::make('2018-01-10', '2018-01-15');

    expect($collection)->toHaveCount(1);
    expect($collection[0]->equals(Period::make('2018-01-10', '2018-01-15')))->toBeTrue();
});

it('has no boundaries, gaps or union when empty', function () {
    $collection = new PeriodCollection();

    expect($collection->boundaries())->toBeNull();
    expect($collection->gaps())->toHaveCount(0);
    expect($collection->union())->toHaveCount(0);
});

it('merges adjacent UTC bookings and keeps leap day free regardless of input order', function (bool $reverse) {
    $booking = fn (string $start, string $end) => Period::make(
        new DateTimeImmutable("{$start} UTC"),
        new DateTimeImmutable("{$end} UTC"),
        Precision::DAY(),
        Boundaries::EXCLUDE_END(),
    );
    $periods = [
        $booking('2024-02-24', '2024-02-27'),
        $booking('2024-02-25', '2024-02-26'),
        $booking('2024-02-27', '2024-02-29'),
        $booking('2024-03-01', '2024-03-03'),
    ];
    $bookings = new PeriodCollection(...($reverse ? array_reverse($periods) : $periods));
    $strings = fn (PeriodCollection $result) => array_map(
        fn (Period $period) => $period->asString(),
        iterator_to_array($result),
    );

    expect($strings($bookings->union()))->toBe(['[2024-02-24,2024-02-28]', '[2024-03-01,2024-03-02]']);
    expect($strings($bookings->gaps()))->toBe(['[2024-02-29,2024-02-29]']);
    expect($strings($booking('2024-02-23', '2024-03-04')->subtract(...$bookings)))->toBe([
        '[2024-02-23,2024-02-24)',
        '[2024-02-29,2024-03-01)',
        '[2024-03-03,2024-03-04)',
    ]);
})->with([false, true]);

it('keeps disjoint bookings and splits or removes covered bookings for one block', function () {
    $first = Period::make('2024-01-01', '2024-01-02');
    $bookings = new PeriodCollection(
        $first,
        Period::make('2024-01-03', '2024-01-09'),
        Period::make('2024-01-05', '2024-01-06'),
    );
    $block = Period::make('2024-01-05', '2024-01-07');

    foreach ([$block, new PeriodCollection($block)] as $other) {
        $remaining = $bookings->subtract($other);

        expect($remaining)->toHaveCount(3);
        expect($remaining[0])->toBe($first);
        expect($remaining[1]->asString())->toBe('[2024-01-03,2024-01-04]');
        expect($remaining[2]->asString())->toBe('[2024-01-08,2024-01-09]');
    }
});

it('preserves custom subtraction even for disjoint bookings', function () {
    $booking = new class (
        new DateTimeImmutable('2024-01-01'),
        new DateTimeImmutable('2024-01-02'),
        Precision::DAY(),
        Boundaries::EXCLUDE_NONE(),
    ) extends Period {
        public function subtract(Period ...$others): PeriodCollection
        {
            return new PeriodCollection();
        }
    };

    expect((new PeriodCollection($booking))->subtract(Period::make('2024-01-03', '2024-01-04')))->toHaveCount(0);
});

it('keeps distinct instants with identical local labels when deduplicating minutes', function () {
    $make = fn (string $zone) => Period::make(
        new DateTimeImmutable("2024-01-01 09:00 {$zone}"),
        new DateTimeImmutable("2024-01-01 10:00 {$zone}"),
        Precision::MINUTE(),
        Boundaries::EXCLUDE_END(),
    );
    $local = $make('Europe/Paris');
    $last = $make('UTC');
    $bookings = new PeriodCollection($make('UTC'), $local, $last);

    expect(iterator_to_array($bookings->unique()))->toBe([$last, $local]);
    expect($last->asString())->toBe('[2024-01-01 09:00,2024-01-01 10:00)');
    expect(iterator_to_array($bookings->unique()))->toBe([$last, $local]);
});

it('visits sparse integer keys in ascending order after single and consecutive removals', function () {
    $period = Period::make('2024-01-01', '2024-01-02');
    $collection = new PeriodCollection($period, $period, $period, $period);
    unset($collection[0], $collection[2], $collection[3]);
    $collection[20] = $period;
    $collection[5] = $period;
    $collection['label'] = $period;
    $collection[7] = $period;

    expect(array_keys(iterator_to_array($collection)))->toBe([1, 5, 7, 20]);

    $collection[] = $period;
    expect($collection->valid())->toBeTrue();
    expect($collection->key())->toBe(21);
});

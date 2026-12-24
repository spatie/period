<?php

use Spatie\Period\Boundaries;
use Spatie\Period\Exceptions\CannotComparePeriods;
use Spatie\Period\Period;
use Spatie\Period\Precision;

it('dates are rounded on precision', function (Precision $precision, string $expectedStart, string $expectedEnd) {
    $period = Period::make('2018-02-05 11:11:11', '2018-03-05 11:11:11', $precision);

    expect($period->start())->toEqual(DateTime::createFromFormat('Y-m-d H:i:s', $expectedStart));
    expect($period->end())->toEqual(DateTime::createFromFormat('Y-m-d H:i:s', $expectedEnd));
})->with('rounding_dates');

it('comparing two periods with different precision is not allowed', function () {
    $a = Period::make('2018-01-01', '2018-01-01', Precision::MONTH());
    $b = Period::make('2018-01-01', '2018-01-01', Precision::DAY());

    $a->overlapsWith($b);
})->throws(CannotComparePeriods::class);

it('precision with seconds', function () {
    $a = Period::make('2018-01-01 00:00:15', '2018-01-01 00:00:15', Precision::SECOND());
    $b = Period::make('2018-01-01 00:00:15', '2018-01-01 00:00:15', Precision::SECOND());
    $c = Period::make('2018-01-01 00:00:16', '2018-01-01 00:00:16', Precision::SECOND());

    expect($a->overlapsWith($b))->toBeTrue();
    expect($a->overlapsWith($c))->toBeFalse();
});

it('precision with minutes', function () {
    $a = Period::make('2018-01-01 00:15:00', '2018-01-01 00:15:00', Precision::MINUTE());
    $b = Period::make('2018-01-01 00:15:00', '2018-01-01 00:15:00', Precision::MINUTE());
    $c = Period::make('2018-01-01 00:16:00', '2018-01-01 00:16:00', Precision::MINUTE());

    expect($a->overlapsWith($b))->toBeTrue();
    expect($a->overlapsWith($c))->toBeFalse();
});

it('precision with hours', function () {
    $a = Period::make('2018-01-01 15:00:00', '2018-01-01 15:00:00', Precision::HOUR());
    $b = Period::make('2018-01-01 15:00:00', '2018-01-01 15:00:00', Precision::HOUR());
    $c = Period::make('2018-01-01 16:00:00', '2018-01-01 16:00:00', Precision::HOUR());

    expect($a->overlapsWith($b))->toBeTrue();
    expect($a->overlapsWith($c))->toBeFalse();
});

it('precision with days', function () {
    $a = Period::make('2018-01-01', '2018-01-01', Precision::DAY());
    $b = Period::make('2018-01-01', '2018-01-01', Precision::DAY());
    $c = Period::make('2018-01-02', '2018-01-02', Precision::DAY());

    expect($a->overlapsWith($b))->toBeTrue();
    expect($a->overlapsWith($c))->toBeFalse();
});

it('precision with months', function () {
    $a = Period::make('2018-01-01', '2018-01-01', Precision::MONTH());
    $b = Period::make('2018-01-01', '2018-01-01', Precision::MONTH());
    $c = Period::make('2018-02-01', '2018-02-01', Precision::MONTH());

    expect($a->overlapsWith($b))->toBeTrue();
    expect($a->overlapsWith($c))->toBeFalse();
});

it('precision with years', function () {
    $a = Period::make('2018-01-01', '2018-01-01', Precision::YEAR());
    $b = Period::make('2018-01-01', '2018-01-01', Precision::YEAR());
    $c = Period::make('2019-01-01', '2019-01-01', Precision::YEAR());

    expect($a->overlapsWith($b))->toBeTrue();
    expect($a->overlapsWith($c))->toBeFalse();
});

it('precision is kept when comparing with the ranges start', function () {
    $a = Period::make('2018-01-01 11:11:11', '2018-01-31', Precision::DAY());

    $boundaryDate = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2018-01-01 11:11:11');

    expect($a->startsAt($boundaryDate))->toBeTrue();

    $includedDate = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2018-01-02 00:00:00');

    expect($a->startsBefore($includedDate))->toBeTrue();
    expect($a->startsBeforeOrAt($includedDate))->toBeTrue();
    expect($a->startsAfter($includedDate))->toBeFalse();
    expect($a->startsAfterOrAt($includedDate))->toBeFalse();

    $excludedDate = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2017-12-31 23:59:59');

    expect($a->startsBefore($excludedDate))->toBeFalse();
    expect($a->startsBeforeOrAt($excludedDate))->toBeFalse();
    expect($a->startsAfter($excludedDate))->toBeTrue();
    expect($a->startsAfterOrAt($excludedDate))->toBeTrue();
});

it('compares a start at the period precision', function (Precision $precision, string $expectedStart, string $expectedEnd) {
    $period = Period::make($expectedStart, $expectedEnd, $precision);
    $start = new DateTime('2018-02-05 11:11:11.123456');

    expect($period->startsAt($start))->toBeTrue();
    expect($period->startsAfterOrAt($start))->toBeTrue();
    expect($period->startsBefore($start))->toBeFalse();
    expect($period->startsBeforeOrAt($start))->toBeTrue();
    expect($period->startsAfter($start))->toBeFalse();
    expect($start->format('Y-m-d H:i:s.u'))->toBe('2018-02-05 11:11:11.123456');
})->with('rounding_dates');

it('compares against the included start when the start is excluded', function (string $date, bool $before, bool $at, bool $after) {
    $period = Period::make('2018-01-01', '2018-01-31', Precision::DAY(), Boundaries::EXCLUDE_START());
    $date = new DateTimeImmutable($date);

    expect($period->startsBefore($date))->toBe($before);
    expect($period->startsBeforeOrAt($date))->toBe($before || $at);
    expect($period->startsAt($date))->toBe($at);
    expect($period->startsAfterOrAt($date))->toBe($after || $at);
    expect($period->startsAfter($date))->toBe($after);
})->with([
    'excluded day' => ['2018-01-01 23:59:59', false, false, true],
    'first included day' => ['2018-01-02 11:11:11', false, true, false],
    'following day' => ['2018-01-03 00:00:00', true, false, false],
]);

it('precision is kept when comparing with the ranges end', function () {
    $a = Period::make('2018-01-01', '2018-01-31', Precision::DAY());

    $boundaryDate = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2018-01-31 23:59:59');

    expect($a->endsAt($boundaryDate))->toBeTrue();

    $includedDate = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2018-01-30 23:59:59');

    expect($a->endsAfter($includedDate))->toBeTrue();
    expect($a->endsAfterOrAt($includedDate))->toBeTrue();
    expect($a->endsBefore($includedDate))->toBeFalse();
    expect($a->endsBeforeOrAt($includedDate))->toBeFalse();

    $excludedDate = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2018-02-01 00:00:00');

    expect($a->endsBefore($excludedDate))->toBeTrue();
    expect($a->endsBeforeOrAt($excludedDate))->toBeTrue();
    expect($a->endsAfter($excludedDate))->toBeFalse();
    expect($a->endsAfterOrAt($excludedDate))->toBeFalse();
});

it('precision is kept with subtract', function () {
    $a = Period::make('2018-01-05 00:00:00', '2018-01-10 00:00:00', Precision::MINUTE());
    $b = Period::make('2018-01-15 00:00:00', '2018-03-01 00:00:00', Precision::MINUTE());

    [$diff] = $a->subtract($b);

    expect($diff->precision())->toEqual(Precision::MINUTE());
});

it('precision is kept with overlap', function () {
    $a = Period::make('2018-01-05 00:00:00', '2018-01-10 00:00:00', Precision::MINUTE());
    $b = Period::make('2018-01-01 00:00:00', '2018-01-31 00:00:00', Precision::MINUTE());

    [$diff] = $a->overlapAny($b);

    expect($diff->precision())->toEqual(Precision::MINUTE());
});

it('precision is kept with gap', function () {
    $a = Period::make('2018-01-05 00:00:00', '2018-01-10 00:00:00', Precision::MINUTE());
    $b = Period::make('2018-01-15 00:00:00', '2018-01-31 00:00:00', Precision::MINUTE());

    $gap = $a->gap($b);

    expect($gap->precision())->toEqual(Precision::MINUTE());
});

it('precision seconds is more precise than hours', function () {
    $hours = Precision::HOUR();
    $seconds = Precision::SECOND();

    expect($seconds->higherThan($hours))->toBeTrue();
});

it('lists all precisions from year to second', function () {
    $names = array_map(fn (Precision $precision) => $precision->intervalName(), Precision::all());

    expect($names)->toEqual(['y', 'm', 'd', 'h', 'i', 's']);
});

it('rounds UTC dates without retaining fractional seconds', function (Precision $precision, string $time, string $expected) {
    $date = new DateTimeImmutable("2024-02-29 {$time}", new DateTimeZone('UTC'));
    $rounded = $precision->roundDate($date);

    expect($rounded->format('Y-m-d H:i:s.u e'))->toBe("2024-02-29 {$expected}.000000 UTC");
})->with([
    [Precision::DAY(), '23:59:59.999999', '00:00:00'],
    [Precision::MINUTE(), '10:15:00.000000', '10:15:00'],
    [Precision::MINUTE(), '10:15:00.000001', '10:15:00'],
    [Precision::MINUTE(), '10:15:59.000000', '10:15:00'],
]);

it('exports the last included UTC day at the final whole second', function () {
    $period = new Period(
        new DateTimeImmutable('2024-02-28 09:00 UTC'),
        new DateTimeImmutable('2024-03-01 00:00:00.123456 UTC'),
        Precision::MINUTE(),
        Boundaries::EXCLUDE_END(),
    );

    expect($period->ceilingEnd(Precision::DAY())->format('Y-m-d H:i:s.u e'))
        ->toBe('2024-02-29 23:59:59.000000 UTC');
});

it('rounds fractional UTC times without changing the source date', function (Precision $precision, string $expected) {
    $source = new DateTimeImmutable('2024-02-29 23:58:59.999999 UTC');
    $rounded = $precision->roundDate($source);

    expect($rounded->format('Y-m-d H:i:s.u e'))->toBe("2024-02-29 {$expected}.000000 UTC");
    expect($source->format('H:i:s.u'))->toBe('23:58:59.999999');
    expect($precision->roundDate($rounded))->toBe($rounded);
})->with([
    [Precision::HOUR(), '23:00:00'],
    [Precision::MINUTE(), '23:58:00'],
]);

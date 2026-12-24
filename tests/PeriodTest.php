<?php

use Carbon\Carbon;
use Spatie\Period\Boundaries;
use Spatie\Period\Exceptions\CannotCeilLowerPrecision;
use Spatie\Period\Exceptions\InvalidDate;
use Spatie\Period\Exceptions\InvalidPeriod;
use Spatie\Period\Period;
use Spatie\Period\Precision;

it('can determine the period length', function () {
    $period = Period::make('2018-01-01', '2018-01-15');

    expect($period->length())->toEqual(15);
});

it('returns a length of 0 for an empty period, consistent with its iterator', function (Period $period) {
    expect($period->includedStart())->toBeGreaterThan($period->includedEnd());
    expect($period->length())->toEqual(0);
    expect($period->length())->toEqual(iterator_count($period));
})->with('empty_period_lengths');

it('preserves the length of a nonempty fractional period', function (string $precisionName) {
    $precision = Precision::$precisionName();
    $start = new DateTimeImmutable('2024-01-01 00:00:00.750000 UTC');
    $end = $start->add($precision->interval())->modify('-500000 microseconds');
    $period = new Period($start, $end, $precision, Boundaries::EXCLUDE_START());

    expect(iterator_count($period))->toBe(1);
    expect($period->length())->toBe(1);
})->with(['YEAR', 'MONTH', 'DAY', 'HOUR', 'MINUTE', 'SECOND']);

it('preserves unrounded dates passed to the constructor', function (string $precisionName) {
    $precision = Precision::$precisionName();
    $start = new DateTimeImmutable('2024-01-15 12:00:00 UTC');
    $includedStart = $start->add($precision->interval());
    $end = $includedStart->add($precision->interval())->modify('+1 hour');

    $period = new Period($start, $end, $precision, Boundaries::EXCLUDE_ALL());

    expect($period->includedStart())->toEqual($includedStart);
    expect($period->includedEnd())->toEqual($includedStart->modify('+1 hour'));
})->with(['DAY', 'MONTH', 'YEAR']);

it('does not turn a fractional day across midnight into two days', function () {
    $period = new Period(
        new DateTimeImmutable('2024-01-01 23:00:00 UTC'),
        new DateTimeImmutable('2024-01-02 01:00:00 UTC'),
        Precision::DAY(),
        Boundaries::EXCLUDE_NONE(),
    );

    expect($period->length())->toBe(1);
});

it('uses the overridden iterator for month and year lengths', function (string $precisionName) {
    $period = new class (
        new DateTimeImmutable('2024-01-01 UTC'),
        new DateTimeImmutable('2024-01-01 UTC'),
        Precision::$precisionName(),
        Boundaries::EXCLUDE_ALL(),
    ) extends Period {
        public function getIterator(): DatePeriod
        {
            return new DatePeriod($this->start(), $this->precision()->interval(), 1);
        }
    };

    expect(iterator_count($period))->toBe(2);
    expect($period->length())->toBe(2);
})->with(['MONTH', 'YEAR']);

it('can renew a period', function () {
    $period = Period::make('2018-01-01', '2018-01-15');

    $renewal = $period->renew();

    expect($renewal->touchesWith($period))->toBeTrue();
    expect($period->length())->toEqual($renewal->length());
});

it('can renew a period with excluded boundaries', function (Boundaries $boundaries, string $expected) {
    $period = Period::make('2018-01-01', '2018-01-10', Precision::DAY(), $boundaries);

    $renewal = $period->renew();

    expect($renewal->asString())->toBe($expected);
    expect($renewal->touchesWith($period))->toBeTrue();
    expect($renewal->length())->toBe($period->length());
})->with([
    'exclude start' => [Boundaries::EXCLUDE_START(), '(2018-01-10,2018-01-19]'],
    'exclude end' => [Boundaries::EXCLUDE_END(), '[2018-01-10,2018-01-19)'],
    'exclude all' => [Boundaries::EXCLUDE_ALL(), '(2018-01-09,2018-01-18)'],
]);

it('has a duration', function () {
    $a = Period::make('2018-01-01', '2018-01-15');
    $b = Period::make('2018-02-01', '2018-02-15');

    expect($a->duration()->equals($b->duration()))->toBeTrue();
});

it('accepts carbon instances', function () {
    $a = Period::make(Carbon::make('2018-01-01'), Carbon::make('2018-01-02'));

    expect($a->equals(Period::make('2018-01-01', '2018-01-02')))->toBeTrue();
});

it('compares endpoints beyond the 32-bit timestamp range', function (string $date) {
    $start = new DateTimeImmutable($date);
    $end = $start->modify('+2 days');
    $period = Period::make($start, $end);

    expect($period->startsAt($start))->toBeTrue();
    expect($period->startsAt($end))->toBeFalse();
    expect($period->endsAt($end))->toBeTrue();
    expect($period->endsAt($start))->toBeFalse();
    expect($period->equals(Period::make($start, $end)))->toBeTrue();
    expect($period->equals(Period::make($start, $start)))->toBeFalse();
    expect($period->equals(Period::make($end, $end)))->toBeFalse();
})->with(['1900-01-01 UTC', '2040-01-01 UTC']);

it('compares included endpoints as instants across timezones', function () {
    $period = Period::make(
        new DateTimeImmutable('2040-01-01 10:00:00 UTC'),
        new DateTimeImmutable('2040-01-01 12:00:00 UTC'),
        Precision::SECOND(),
        Boundaries::EXCLUDE_ALL(),
    );
    $start = new DateTimeImmutable('2040-01-01 05:00:01.123456 America/New_York');
    $end = new DateTimeImmutable('2040-01-01 06:59:59.654321 America/New_York');

    expect($period->startsAt($start))->toBeTrue();
    expect($period->endsAt($end))->toBeTrue();
    expect($period->equals(Period::make($start, $end, Precision::SECOND())))->toBeTrue();
    expect($period->startsAt($period->start()))->toBeFalse();
    expect($period->endsAt($period->end()))->toBeFalse();
});

it('compares directly constructed periods at second precision', function (string $date) {
    $start = new DateTimeImmutable("{$date} 01:02:03.120000 UTC");
    $end = new DateTimeImmutable("{$date} 01:02:04.340000 UTC");
    $period = new Period($start, $end, Precision::SECOND(), Boundaries::EXCLUDE_NONE());
    $other = new Period(
        $start->modify('+1 microsecond'),
        $end->modify('+1 microsecond'),
        Precision::SECOND(),
        Boundaries::EXCLUDE_NONE(),
    );

    expect($period->startsAt($other->start()))->toBeTrue();
    expect($period->endsAt($other->end()))->toBeTrue();
    expect($period->equals($other))->toBeTrue();
    expect($period->startsAt($start->modify('-1 second')))->toBeFalse();
    expect($period->endsAt($end->modify('+1 second')))->toBeFalse();
    expect($period->equals(new Period($start, $end->modify('+1 second'), Precision::SECOND(), Boundaries::EXCLUDE_NONE())))->toBeFalse();
})->with(['1900-01-01', '2024-01-01', '2040-01-01']);

it('will preserve the time', function () {
    $period = Period::make('2018-01-01 01:02:03', '2018-01-02 04:05:06');

    expect($period->equals(Period::make(DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2018-01-01 01:02:03'), DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2018-01-02 04:05:06'))))->toBeTrue();
});

it('will use the start of day when passing strings to a period', function () {
    $period = Period::make('2018-01-01', '2018-01-02');

    expect($period->equals(Period::make(DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2018-01-01 00:00:00'), DateTimeImmutable::createFromFormat('Y-m-d H:i:s', '2018-01-02 00:00:00'))))->toBeTrue();
});

it('is iterable', function (int $expectedCount, Period $period) {
    expect(iterator_count($period))->toBe($expectedCount);
})->with('expected_period_lengths');

it('its iterator returns immutable dates', function () {
    $period = Period::make('2018-01-01', '2018-01-15');

    $current = $period->getIterator()->start;

    expect($current)->toBeInstanceOf(DateTimeImmutable::class);
});

it('keeps timezone when boundaries are timezoned', function () {
    $timeZone = new DateTimeZone('Europe/London');
    $start = new DateTimeImmutable('2000-01-01', $timeZone);
    $end = new DateTimeImmutable('2000-02-01', $timeZone);
    $period = Period::make($start, $end);
    expect($timeZone)->toEqual($period->start()->getTimezone());
    expect($timeZone)->toEqual($period->end()->getTimezone());
});

it('gets the correct ceiling of a precision', function (Period $period, ?Precision $precision, Carbon $expected) {
    expect($period->ceilingEnd($precision))->toEqual($expected->startOfSecond());
})->with('ceiling_dates');

it('throws if trying to get a ceiling of a lower precision', function () {
    $seconds = Period::make('2018-01-01 11:30:15', '2018-01-15 11:30:15', Precision::HOUR());

    $seconds->ceilingEnd(Precision::SECOND());
})->throws(CannotCeilLowerPrecision::class, "Cannot get the latest hour of a second.");

it('test from string', function () {
    expect(Period::fromString('(2021-01-01 00:00:00 , 2021-01-22 12:12:12]')->asString())->toEqual('(2021-01-01 00:00:00,2021-01-22 12:12:12]');
    expect(Period::fromString('(2021-01-01 00:00 , 2021-01-22 12:12]')->asString())->toEqual('(2021-01-01 00:00,2021-01-22 12:12]');
    expect(Period::fromString('(2021-01-01 00 , 2021-01-22 12]')->asString())->toEqual('(2021-01-01 00,2021-01-22 12]');
    expect(Period::fromString('(2021-01-01 , 2021-01-22]')->asString())->toEqual('(2021-01-01,2021-01-22]');
    expect(Period::fromString('(2021-01 , 2021-01]')->asString())->toEqual('(2021-01,2021-01]');
    expect(Period::fromString('(2021 , 2021]')->asString())->toEqual('(2021,2021]');
    expect(Period::fromString('( 2021 , 2021 )')->asString())->toEqual('(2021,2021)');
    expect(Period::fromString('[ 2021 , 2021 ]')->asString())->toEqual('[2021,2021]');
});

it('cannot end before it starts', function () {
    Period::make('2018-01-10', '2018-01-01');
})->throws(InvalidPeriod::class, 'The end time `2018-01-01 00:00:00` is before the start time `2018-01-10 00:00:00`.');

it('cannot be made from a date that does not match the format', function () {
    Period::make('2018-01-01', '01/31/2018');
})->throws(InvalidDate::class, 'Could not construct a date from `01/31/2018` with format `Y-m-d`');

it('names both precisions when the ceiling precision is higher', function (Precision $periodPrecision, Precision $ceilingPrecision, string $message) {
    expect(fn () => Period::make('2018-01-01', '2018-01-15', $periodPrecision)->ceilingEnd($ceilingPrecision))
        ->toThrow(CannotCeilLowerPrecision::class, $message);
})->with([
    [Precision::YEAR(), Precision::MONTH(), 'Cannot get the latest year of a month.'],
    [Precision::MONTH(), Precision::DAY(), 'Cannot get the latest month of a day.'],
    [Precision::DAY(), Precision::MINUTE(), 'Cannot get the latest day of a minute.'],
    [Precision::MINUTE(), Precision::SECOND(), 'Cannot get the latest minute of a second.'],
]);

it('is not equal to a period with another start or end', function () {
    $period = Period::make('2018-01-01', '2018-01-15');

    expect($period->equals(Period::make('2018-01-02', '2018-01-15')))->toBeFalse();
    expect($period->equals(Period::make('2018-01-01', '2018-01-14')))->toBeFalse();
});

it('counts whole elapsed units across a skipped hour including both endpoints', function (Precision $precision, int $expected) {
    $period = new Period(
        new DateTimeImmutable('2024-03-31 01:00:00 Europe/Berlin'),
        new DateTimeImmutable('2024-03-31 03:59:59 Europe/Berlin'),
        $precision,
        Boundaries::EXCLUDE_NONE(),
    );

    expect($period->length())->toBe($expected);
})->with([
    [Precision::HOUR(), 2],
    [Precision::MINUTE(), 120],
    [Precision::SECOND(), 7200],
]);

it('parses date-only strings at UTC midnight and keeps the original error format', function () {
    $timezone = date_default_timezone_get();
    date_default_timezone_set('UTC');

    try {
        $period = Period::make('2024-02-29', '2024-03-01', boundaries: Boundaries::EXCLUDE_END());

        expect($period->start()->format('Y-m-d H:i:s.u e'))->toBe('2024-02-29 00:00:00.000000 UTC');
        expect($period->includedEnd())->toEqual($period->start());
        expect(fn () => Period::make('2024-02-29', 'invalid'))
            ->toThrow(InvalidDate::class, 'Could not construct a date from `invalid` with format `Y-m-d`');
    } finally {
        date_default_timezone_set($timezone);
    }
});

it('compares seconds on either side of the Unix epoch without rounding fractions', function () {
    $instant = function (string $time) {
        $date = new DateTimeImmutable($time . ' UTC');

        return new Period($date, $date, Precision::SECOND(), Boundaries::EXCLUDE_NONE());
    };
    $before = $instant('1969-12-31 23:59:59.999999');

    expect($before->equals($instant('1969-12-31 23:59:59.000000')))->toBeTrue();
    expect($before->equals($instant('1970-01-01 00:00:00.000000')))->toBeFalse();
});

it('counts calendar steps like the iterator across leap years and month overflow', function (Precision $precision, string $start, string $end) {
    $period = new Period(
        new DateTimeImmutable($start . ' UTC'),
        new DateTimeImmutable($end . ' UTC'),
        $precision,
        Boundaries::EXCLUDE_NONE(),
    );

    expect($period->length())->toBe(iterator_count($period));
})->with([
    [Precision::MONTH(), '2023-12-01', '2025-02-01'],
    [Precision::YEAR(), '2020-03-01', '2024-02-01'],
    [Precision::MONTH(), '2024-01-31', '2024-04-30'],
    [Precision::YEAR(), '2020-02-29', '2024-02-29'],
]);

it('counts whole units of a half-open shift across midnight', function (Precision $precision, int $length) {
    $period = Period::make(
        new DateTimeImmutable('2024-02-29 22:00 UTC'),
        new DateTimeImmutable('2024-03-01 06:00 UTC'),
        $precision,
        Boundaries::EXCLUDE_END(),
    );

    expect($period->length())->toBe($length);
})->with([
    [Precision::DAY(), 1],
    [Precision::HOUR(), 8],
    [Precision::MINUTE(), 480],
    [Precision::SECOND(), 28800],
]);

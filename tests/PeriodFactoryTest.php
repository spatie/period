<?php

use Spatie\Period\Boundaries;
use Spatie\Period\Period;
use Spatie\Period\PeriodFactory;
use Spatie\Period\Precision;

it('make with boundaries', function () {
    $period = PeriodFactory::makeWithBoundaries(
        Period::class,
        DateTimeImmutable::createFromFormat('Y-m-d', '2021-01-01'),
        DateTimeImmutable::createFromFormat('Y-m-d', '2021-01-20'),
        Precision::DAY(),
        Boundaries::EXCLUDE_END()
    );

    expect(Period::fromString('[2021-01-01,2021-01-21)')->equals($period))->toBeTrue();
});

it('resets omitted fields when made from a string and preserves boundaries', function (string $dates, string $start, string $end, Precision $precision, int $length, string $startBoundary, string $endBoundary) {
    $string = "{$startBoundary}{$dates}{$endBoundary}";
    $period = Period::fromString($string);
    $expected = Period::make($start, $end, $precision, Boundaries::fromString($startBoundary, $endBoundary));

    expect($period->start()->format('Y-m-d H:i:s.u'))->toEqual("{$start}.000000");
    expect($period->end()->format('Y-m-d H:i:s.u'))->toEqual("{$end}.000000");
    expect($period->equals($expected))->toBeTrue();
    expect($period->asString())->toEqual($string);
    expect($period->length())->toEqual($length - (int) ($startBoundary === '(') - (int) ($endBoundary === ')'));
})->with([
    'years' => ['2019,2021', '2019-01-01 00:00:00', '2021-01-01 00:00:00', Precision::YEAR(), 3],
    'non-leap February' => ['2021-02,2021-05', '2021-02-01 00:00:00', '2021-05-01 00:00:00', Precision::MONTH(), 4],
    'leap February' => ['2020-02,2020-04', '2020-02-01 00:00:00', '2020-04-01 00:00:00', Precision::MONTH(), 3],
    'months across years' => ['2020-12,2021-02', '2020-12-01 00:00:00', '2021-02-01 00:00:00', Precision::MONTH(), 3],
    'days' => ['2020-02-28,2020-03-01', '2020-02-28 00:00:00', '2020-03-01 00:00:00', Precision::DAY(), 3],
    'hours' => ['2021-12-31 23,2022-01-01 01', '2021-12-31 23:00:00', '2022-01-01 01:00:00', Precision::HOUR(), 3],
    'minutes' => ['2021-12-31 23:59,2022-01-01 00:01', '2021-12-31 23:59:00', '2022-01-01 00:01:00', Precision::MINUTE(), 3],
    'seconds' => ['2021-12-31 23:59:59,2022-01-01 00:00:01', '2021-12-31 23:59:59', '2022-01-01 00:00:01', Precision::SECOND(), 3],
])->with([
    'inclusive' => ['[', ']'],
    'exclude start' => ['(', ']'],
    'exclude end' => ['[', ')'],
    'exclude both' => ['(', ')'],
]);

it('keeps the time of a date in a custom format', function (string $format, string $start, string $end) {
    $period = Period::make($start, $end, Precision::MINUTE(), format: $format);

    expect($period->start()->format('H:i:s.u'))->toEqual('10:30:00.000000');
    expect($period->end()->format('H:i:s.u'))->toEqual('12:00:00.000000');
    expect($period->length())->toEqual(91);
})->with([
    'date and time' => ['Y-m-d H:i:s', '2021-01-01 10:30:00', '2021-01-01 12:00:00'],
    'ISO 8601' => ['Y-m-d\TH:i:s', '2021-01-01T10:30:00', '2021-01-01T12:00:00'],
    'ISO 8601 with offset' => [DATE_ATOM, '2021-01-01T10:30:00+02:00', '2021-01-01T12:00:00+02:00'],
    'without separators' => ['YmdHis', '20210101103000', '20210101120000'],
    'timestamp' => ['U', '1609497000', '1609502400'],
    'only a time' => ['H:i', '10:30', '12:00'],
]);

it('starts at midnight when a custom format has no time', function (string $format, string $date) {
    $period = Period::make($date, $date, Precision::SECOND(), format: $format);

    expect($period->start()->format('Y-m-d H:i:s.u'))->toEqual('2021-01-02 00:00:00.000000');
    expect($period->end()->format('Y-m-d H:i:s.u'))->toEqual('2021-01-02 00:00:00.000000');
})->with([
    'without spaces' => ['d/m/Y', '02/01/2021'],
    'with spaces' => ['d M Y', '02 Jan 2021'],
]);

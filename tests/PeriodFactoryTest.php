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

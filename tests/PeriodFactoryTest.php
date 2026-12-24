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

it('starts at the first day of the month or year when made from a string', function (string $string, string $start, string $end, Precision $precision) {
    $period = Period::fromString($string);

    expect($period->start()->format('Y-m-d H:i:s'))->toEqual("{$start} 00:00:00");
    expect($period->end()->format('Y-m-d H:i:s'))->toEqual("{$end} 00:00:00");
    expect($period->equals(Period::make($start, $end, $precision)))->toBeTrue();
})->with([
    ['[2021-02,2021-04]', '2021-02-01', '2021-04-01', Precision::MONTH()],
    ['[2021,2022]', '2021-01-01', '2022-01-01', Precision::YEAR()],
]);

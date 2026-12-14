<?php

use Spatie\Period\Boundaries;
use Spatie\Period\Period;
use Spatie\Period\Precision;

it('counts calendar units like iteration across year boundaries', function (Precision $precision, string $start, string $end, Boundaries $bounds) {
    $period = new Period(new DateTimeImmutable($start), new DateTimeImmutable($end), $precision, $bounds);

    expect($period->length())->toBe(iterator_count($period));
})->with([
    [Precision::MONTH(), '2023-12-01 UTC', '2024-03-01 UTC', Boundaries::EXCLUDE_ALL()],
    [Precision::YEAR(), '2019-01-01 UTC', '2025-01-01 UTC', Boundaries::EXCLUDE_END()],
    [Precision::YEAR(), '2020-06-01 UTC', '2024-05-01 UTC', Boundaries::EXCLUDE_NONE()],
    [Precision::MONTH(), '2024-01-01 UTC', '2024-01-01 UTC', Boundaries::EXCLUDE_ALL()],
    [Precision::MONTH(), '2024-01-31 UTC', '2024-03-01 UTC', Boundaries::EXCLUDE_NONE()],
    [Precision::YEAR(), '2020-02-29 UTC', '2024-02-29 UTC', Boundaries::EXCLUDE_NONE()],
    [Precision::MONTH(), '2024-01-01 Europe/Berlin', '2024-06-01 Europe/Berlin', Boundaries::EXCLUDE_NONE()],
]);

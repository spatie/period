<?php

declare(strict_types=1);

use Spatie\Period\Period;
use Spatie\Period\PeriodDuration;
use Spatie\Period\Precision;

it('is the same as', function (Period $a, Period $b) {
    $duration = new PeriodDuration($a);
    $other = new PeriodDuration($b);

    expect($duration->equals($other))->toBeTrue();
    expect($duration->isLargerThan($other))->toBeFalse();
    expect($duration->isSmallerThan($other))->toBeFalse();
    expect($duration->compareTo($other))->toBe(0);
})->with('sames');

it('is equal but not the same', function (Period $a, Period $b) {
    $duration = new PeriodDuration($a);
    $other = new PeriodDuration($b);

    expect($duration->equals($other))->toBeTrue();
    expect($duration->isLargerThan($other))->toBeFalse();
    expect($duration->isSmallerThan($other))->toBeFalse();
    expect($duration->compareTo($other))->toBe(0);
})->with('equals');

it('is different', function (Period $a, Period $b) {
    $duration = new PeriodDuration($a);
    $other = new PeriodDuration($b);

    expect($duration->equals($other))->toBeFalse();
})->with('differents');

it('compares day periods by their number of days', function () {
    $february = Period::make('2021-02-01', '2021-03-01')->duration();
    $march = Period::make('2021-03-01', '2021-04-01')->duration();
    $january = Period::make('2021-01-01', '2021-01-31')->duration();

    expect($february->equals($march))->toBeFalse();
    expect($february->isSmallerThan($march))->toBeTrue();
    expect($february->isSmallerThan($january))->toBeTrue();
});

it('compares month periods by their number of months', function () {
    $januaryToFebruary = Period::make('2021-01-01', '2021-02-01', Precision::MONTH())->duration();
    $februaryToMarch = Period::make('2021-02-01', '2021-03-01', Precision::MONTH())->duration();
    $threeMonths = Period::make('2021-01-01', '2021-03-01', Precision::MONTH())->duration();

    expect($januaryToFebruary->equals($februaryToMarch))->toBeTrue();
    expect($januaryToFebruary->compareTo($februaryToMarch))->toBe(0);
    expect($threeMonths->isLargerThan($januaryToFebruary))->toBeTrue();
});

it('respects an overridden comparison when the day counts differ', function () {
    $duration = new class (Period::make('2024-01-01', '2024-01-02')) extends PeriodDuration {
        public function compareTo(PeriodDuration $other): int
        {
            return 0;
        }
    };
    $other = Period::make('2024-01-01', '2024-01-05')->duration();

    expect($duration->equals($other))->toBeTrue();
    expect($other->equals($duration))->toBeFalse();
});

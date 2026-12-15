<?php

declare(strict_types=1);

use Spatie\Period\Period;
use Spatie\Period\PeriodDuration;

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

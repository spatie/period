<?php

declare(strict_types=1);

namespace Spatie\Period;

use DateInterval;
use DateTimeImmutable;

class PeriodDuration
{
    public function __construct(
        private Period $period
    ) {
    }

    public function equals(PeriodDuration $other): bool
    {
        if ($this->startAndEndDatesAreTheSameAs($other) || $this->includedStartAndEndDatesAreTheSameAs($other)) {
            return true;
        }

        $here = $this->interval();
        $there = $other->interval();

        if ($this->numberOfDaysIsTheSameAs($here, $there)) {
            return true;
        }

        // Subclasses may override the public comparison.
        return static::class === self::class
            ? $this->compareIntervals($here, $there) === 0
            : $this->compareTo($other) === 0;
    }

    public function isLargerThan(PeriodDuration $other): bool
    {
        return $this->compareTo($other) === 1;
    }

    public function isSmallerThan(PeriodDuration $other): bool
    {
        return $this->compareTo($other) === -1;
    }

    public function compareTo(PeriodDuration $other): int
    {
        return $this->compareIntervals($this->interval(), $other->interval());
    }

    private function compareIntervals(DateInterval $here, DateInterval $there): int
    {
        $now = new DateTimeImmutable('@' . time());

        return $now->add($here)->getTimestamp() <=> $now->add($there)->getTimestamp();
    }

    private function interval(): DateInterval
    {
        return $this->period->precision()->diff($this->period->includedEnd(), $this->period->includedStart(), true);
    }

    private function startAndEndDatesAreTheSameAs(PeriodDuration $other): bool
    {
        return $this->period->start() == $other->period->start()
            && $this->period->end() == $other->period->end();
    }

    private function includedStartAndEndDatesAreTheSameAs(PeriodDuration $other): bool
    {
        return $this->period->includedStart() == $other->period->includedStart()
            && $this->period->includedEnd() == $other->period->includedEnd();
    }

    private function numberOfDaysIsTheSameAs(DateInterval $here, DateInterval $there): bool
    {
        // Compare total days independently of the months and years in each interval.

        return $here->format('%a') === $there->format('%a');
    }
}

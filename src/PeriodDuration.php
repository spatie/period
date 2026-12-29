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
        if ($this->startAndEndDatesAreTheSameAs($other)) {
            return true;
        }

        if ($this->includedStartAndEndDatesAreTheSameAs($other)) {
            return true;
        }

        $here = $this->interval();
        $there = $other->interval();

        if ($here->format('%a %h %i %s') === $there->format('%a %h %i %s')) {
            return true;
        }

        if (static::class !== self::class) {
            return $this->compareTo($other) === 0;
        }

        return $this->compareIntervals($here, $there, $other) === 0;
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
        return $this->compareIntervals($this->interval(), $other->interval(), $other);
    }

    private function compareIntervals(DateInterval $here, DateInterval $there, PeriodDuration $other): int
    {
        // A month has 28 to 31 days, so adding months to today's date gives an answer that depends
        // on today. Only periods with a month or year precision are counted in months.
        if (! $this->countsInMonths() || ! $other->countsInMonths()) {
            $here = $this->inDays($here);
            $there = $this->inDays($there);
        }

        $now = new DateTimeImmutable('@' . time());

        return $now->add($here)->getTimestamp() <=> $now->add($there)->getTimestamp();
    }

    private function countsInMonths(): bool
    {
        return Precision::DAY()->higherThan($this->period->precision());
    }

    private function inDays(DateInterval $interval): DateInterval
    {
        // PHP may report 24 hours next to the full number of days around a clock change.
        $hours = $interval->h % 24;

        return new DateInterval("P{$interval->days}DT{$hours}H{$interval->i}M{$interval->s}S");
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
}

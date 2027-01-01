<?php

namespace Spatie\Period;

use DateInterval;
use DatePeriod;
use DateTimeImmutable;
use DateTimeInterface;
use IteratorAggregate;
use Spatie\Period\Exceptions\CannotComparePeriods;
use Spatie\Period\Exceptions\InvalidPeriod;
use Spatie\Period\PeriodTraits\PeriodComparisons;
use Spatie\Period\PeriodTraits\PeriodGetters;
use Spatie\Period\PeriodTraits\PeriodOperations;

class Period implements IteratorAggregate
{
    use PeriodGetters;
    use PeriodComparisons;
    use PeriodOperations;

    protected PeriodDuration $duration;

    protected DateTimeImmutable $includedStart;

    protected DateTimeImmutable $includedEnd;

    protected DateInterval $interval;

    public function __construct(
        protected DateTimeImmutable $start,
        protected DateTimeImmutable $end,
        protected Precision $precision,
        protected Boundaries $boundaries
    ) {
        if ($start > $end) {
            throw InvalidPeriod::endBeforeStart($start, $end);
        }

        $this->interval = $this->precision->interval();

        $rounds = ! $precision->higherThan(Precision::DAY());

        $this->includedStart = match (true) {
            $boundaries->startIncluded() => $start,
            $rounds && $start == $precision->roundDate($start) => $precision->increment($start),
            default => $start->add($this->interval),
        };

        $this->includedEnd = match (true) {
            $boundaries->endIncluded() => $end,
            $rounds && $end == $precision->roundDate($end) => $precision->decrement($end),
            default => $end->sub($this->interval),
        };

        $this->duration = new PeriodDuration($this);
    }

    public static function make(
        DateTimeInterface | string $start,
        DateTimeInterface | string $end,
        ?Precision $precision = null,
        ?Boundaries $boundaries = null,
        ?string $format = null
    ): static {
        return PeriodFactory::make(
            periodClass: static::class,
            start: $start,
            end: $end,
            precision: $precision,
            boundaries: $boundaries,
            format: $format,
        );
    }

    public static function fromString(string $string): static
    {
        return PeriodFactory::fromString(static::class, $string);
    }

    public function getIterator(): DatePeriod
    {
        // We need to add 1 second (the smallest unit available within this package) to ensure entries are counted correctly
        $end = $this->includedEnd()->add(new DateInterval('PT1S'));

        // After a day without a midnight, DatePeriod stays at 01:00. Iterate until the end of the last day to still reach it.
        if (
            ! $this->precision->higherThan(Precision::DAY())
            && $this->includedStart() == $this->precision->roundDate($this->includedStart())
        ) {
            $end = $this->includedEnd()->setTime(23, 59, 59);
        }

        return new DatePeriod($this->includedStart(), $this->interval, $end);
    }

    protected function ensurePrecisionMatches(Period $other): void
    {
        if ($this->precision->equals($other->precision)) {
            return;
        }

        throw CannotComparePeriods::precisionDoesNotMatch();
    }
}

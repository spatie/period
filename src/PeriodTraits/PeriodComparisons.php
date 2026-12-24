<?php

namespace Spatie\Period\PeriodTraits;

use DateTimeImmutable;
use DateTimeInterface;
use Spatie\Period\Period;

/** @mixin \Spatie\Period\Period */
trait PeriodComparisons
{
    public function startsBefore(DateTimeInterface $date): bool
    {
        return $this->includedStart() < $this->precision->roundDate($date);
    }

    public function startsBeforeOrAt(DateTimeInterface $date): bool
    {
        return $this->includedStart() <= $this->precision->roundDate($date);
    }

    public function startsAfter(DateTimeInterface $date): bool
    {
        return $this->includedStart() > $this->precision->roundDate($date);
    }

    public function startsAfterOrAt(DateTimeInterface $date): bool
    {
        return $this->includedStart() >= $this->precision->roundDate($date);
    }

    public function startsAt(DateTimeInterface $date): bool
    {
        return $this->includedStart()->format('U')
            === $this->precision->roundDate($date)->format('U');
    }

    public function endsBefore(DateTimeInterface $date): bool
    {
        return $this->includedEnd() < $this->precision->roundDate($date);
    }

    public function endsBeforeOrAt(DateTimeInterface $date): bool
    {
        return $this->includedEnd() <= $this->precision->roundDate($date);
    }

    public function endsAfter(DateTimeInterface $date): bool
    {
        return $this->includedEnd() > $this->precision->roundDate($date);
    }

    public function endsAfterOrAt(DateTimeInterface $date): bool
    {
        return $this->includedEnd() >= $this->precision->roundDate($date);
    }

    public function endsAt(DateTimeInterface $date): bool
    {
        return $this->includedEnd()->format('U')
            === $this->precision->roundDate($date)->format('U');
    }

    public function overlapsWith(Period $period): bool
    {
        $this->ensurePrecisionMatches($period);

        if ($this->includedStart() > $period->includedEnd()) {
            return false;
        }

        if ($period->includedStart() > $this->includedEnd()) {
            return false;
        }

        return true;
    }

    public function touchesWith(Period $other): bool
    {
        $this->ensurePrecisionMatches($other);


        if ($this->includedEnd() < $other->includedStart()) {
            /*
             * [=======]
             *          [======]
             */
            $intervalBetween = $this->precision->roundDate($this->includedEnd()->add($this->interval))
                ->diff(
                    $other->precision->roundDate($other->includedStart())
                );
        } elseif ($this->includedStart() > $other->includedEnd()) {
            /*
             *          [=====]
             *  [======]
             */
            $intervalBetween = $other->precision->roundDate($other->includedEnd()->add($other->interval))
                ->diff(
                    $this->precision->roundDate($this->includedStart())
                );
        } else {
            return false;
        }

        foreach (['y', 'm', 'd', 'h', 'i', 's'] as $field) {
            if ($intervalBetween->{$field} === 0) {
                continue;
            }

            return false;
        }

        return true;
    }

    public function contains(DateTimeInterface | Period $other): bool
    {
        if ($other instanceof Period) {
            return $this->includedStart() <= $other->includedStart()
                && $this->includedEnd() >= $other->includedEnd();
        }

        $roundedDate = $this->precision->roundDate($other);

        return $roundedDate >= $this->includedStart() && $roundedDate <= $this->includedEnd();
    }

    public function equals(Period $period): bool
    {
        $this->ensurePrecisionMatches($period);

        return self::sameSecond($period->includedStart(), $this->includedStart())
            && self::sameSecond($period->includedEnd(), $this->includedEnd());
    }

    private static function sameSecond(DateTimeImmutable $left, DateTimeImmutable $right): bool
    {
        if (PHP_INT_SIZE === 8 && $left::class === DateTimeImmutable::class && $right::class === DateTimeImmutable::class) {
            return $left->getTimestamp() === $right->getTimestamp();
        }

        // Formatted seconds also work outside the 32-bit timestamp range.
        return $left->format('U') === $right->format('U');
    }
}

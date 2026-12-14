<?php

namespace Spatie\Period\PeriodTraits;

use DateTimeImmutable;
use Spatie\Period\Boundaries;
use Spatie\Period\Exceptions\CannotCeilLowerPrecision;
use Spatie\Period\PeriodDuration;
use Spatie\Period\Precision;

/** @mixin \Spatie\Period\Period */
trait PeriodGetters
{
    protected string $asString;

    public function isStartIncluded(): bool
    {
        return $this->boundaries->startIncluded();
    }

    public function isStartExcluded(): bool
    {
        return $this->boundaries->startExcluded();
    }

    public function isEndIncluded(): bool
    {
        return $this->boundaries->endIncluded();
    }

    public function isEndExcluded(): bool
    {
        return $this->boundaries->endExcluded();
    }

    public function start(): DateTimeImmutable
    {
        return $this->start;
    }

    public function includedStart(): DateTimeImmutable
    {
        return $this->includedStart;
    }

    public function end(): DateTimeImmutable
    {
        return $this->end;
    }

    public function includedEnd(): DateTimeImmutable
    {
        return $this->includedEnd;
    }

    public function ceilingEnd(?Precision $precision = null): DateTimeImmutable
    {
        $precision ??= $this->precision;

        if ($precision->higherThan($this->precision)) {
            throw CannotCeilLowerPrecision::precisionIsLower($this->precision, $precision);
        }

        return $this->precision->ceilDate($this->includedEnd, $precision);
    }

    public function length(): int
    {
        $unit = $this->precision->intervalName();

        if ($unit === 'm' || $unit === 'y') {
            $start = $this->includedStart();
            $end = $this->includedEnd();

            // Midnight on the first of a UTC month cannot drift when stepping
            // by months or years. Other dates can overflow or cross a clock change.
            if (
                static::class !== self::class
                || $start > $end
                || $start::class !== DateTimeImmutable::class
                || $end::class !== DateTimeImmutable::class
                || $start->format('e d H:i:s.u') !== 'UTC 01 00:00:00.000000'
                || $end->format('e d H:i:s.u') !== 'UTC 01 00:00:00.000000'
            ) {
                return iterator_count($this);
            }

            $years = (int) $end->format('Y') - (int) $start->format('Y');
            $months = $years * 12 + (int) $end->format('n') - (int) $start->format('n');

            return ($unit === 'm' ? $months : intdiv($months, 12)) + 1;
        }

        if ($this->includedStart() > $this->includedEnd()) {
            if (iterator_count($this) === 0) {
                return 0;
            }
        }

        if ($this->precision->equals(Precision::HOUR(), Precision::MINUTE(), Precision::SECOND())) {
            $length = abs($this->includedEnd()->getTimestamp() - $this->includedStart()->getTimestamp());

            if ($this->precision->equals(Precision::SECOND())) {
                return $length + 1;
            }

            $length = floor($length / 60);

            if ($this->precision->equals(Precision::MINUTE())) {
                return $length + 1;
            }

            return floor($length / 60) + 1;
        }

        return $this->precision->diff($this->includedStart(), $this->includedEnd())->days + 1;
    }

    public function duration(): PeriodDuration
    {
        return $this->duration;
    }

    public function precision(): Precision
    {
        return $this->precision;
    }

    public function boundaries(): Boundaries
    {
        return $this->boundaries;
    }

    public function asString(): string
    {
        if (! isset($this->asString)) {
            $this->asString = $this->resolveString();
        }

        return $this->asString;
    }

    private function resolveString(): string
    {
        $string = '';

        if ($this->isStartIncluded()) {
            $string .= '[';
        } else {
            $string .= '(';
        }

        $string .= $this->start()->format($this->precision->dateFormat());

        $string .= ',';

        $string .= $this->end()->format($this->precision->dateFormat());

        if ($this->isEndIncluded()) {
            $string .= ']';
        } else {
            $string .= ')';
        }

        return $string;
    }
}

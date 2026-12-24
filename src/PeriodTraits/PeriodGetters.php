<?php

namespace Spatie\Period\PeriodTraits;

use DateTimeImmutable;
use Spatie\Period\Boundaries;
use Spatie\Period\Exceptions\CannotCeilLowerPrecision;
use Spatie\Period\Period;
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
        if ($this->precision->equals(Precision::MONTH(), Precision::YEAR())) {
            // Month and year steps from the first of a month cannot overflow in UTC.
            if (
                static::class === Period::class
                && self::isUtcMonthStart($this->includedStart)
                && self::isUtcMonthStart($this->includedEnd)
            ) {
                $diff = $this->includedStart->diff($this->includedEnd);

                if ($diff->invert) {
                    return 0;
                }

                return $this->precision->intervalName() === 'm'
                    ? $diff->y * 12 + $diff->m + 1
                    : $diff->y + 1;
            }

            return iterator_count($this);
        }

        if ($this->includedStart() > $this->includedEnd()) {
            if (iterator_count($this) === 0) {
                return 0;
            }
        }

        $secondsPerUnit = match ($this->precision->intervalName()) {
            'h' => 3600,
            'i' => 60,
            's' => 1,
            default => null,
        };

        if ($secondsPerUnit !== null) {
            $seconds = abs($this->includedEnd()->getTimestamp() - $this->includedStart()->getTimestamp());

            return intdiv($seconds, $secondsPerUnit) + 1;
        }

        return $this->precision->diff($this->includedStart(), $this->includedEnd())->days + 1;
    }

    private static function isUtcMonthStart(DateTimeImmutable $date): bool
    {
        return $date::class === DateTimeImmutable::class
            && $date->getTimezone()->getName() === 'UTC'
            && $date->format('d H:i:s.u') === '01 00:00:00.000000';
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

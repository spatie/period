<?php

use Spatie\Period\Boundaries;
use Spatie\Period\Period;
use Spatie\Period\PeriodCollection;
use Spatie\Period\Precision;

/*
 * Usage: XDEBUG_MODE=off php benchmarks/run.php [path/to/src]
 *
 * The optional src path makes it possible to run the same scenarios against
 * another checkout (e.g. a git worktree of main) to compare results.
 */

$src = rtrim($argv[1] ?? __DIR__ . '/../src', '/');

spl_autoload_register(function (string $class) use ($src) {
    $prefix = 'Spatie\\Period\\';

    if (! str_starts_with($class, $prefix)) {
        return;
    }

    $file = $src . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

/** @return array<int, Period> */
function periods(int $count, int $seed = 42): array
{
    mt_srand($seed);

    $base = new DateTimeImmutable('2000-01-01');
    $periods = [];
    $offset = 0;

    for ($index = 0; $index < $count; $index++) {
        $offset += mt_rand(1, 10);
        $start = $base->modify("+{$offset} days");
        $periods[] = Period::make($start, $start->modify('+' . mt_rand(0, 8) . ' days'));
    }

    return $periods;
}

function collection(int $count, int $seed = 42): PeriodCollection
{
    return new PeriodCollection(...periods($count, $seed));
}

function bench(string $name, int $iterations, Closure $setup, Closure $run, bool $fresh = false): void
{
    $input = $setup();
    $run($input);

    $times = [];

    for ($repetition = 0; $repetition < 5; $repetition++) {
        if ($fresh) {
            $input = $setup();
        }

        $start = hrtime(true);

        for ($iteration = 0; $iteration < $iterations; $iteration++) {
            $run($input);
        }

        $times[] = (hrtime(true) - $start) / $iterations / 1e6;
    }

    sort($times);

    printf("%-40s %12.3f %12.3f\n", $name, $times[0], $times[2]);
}

printf("%-40s %12s %12s\n", 'scenario', 'min (ms)', 'median (ms)');

bench('Period::make date strings x1000', 20, function () {
    $base = new DateTimeImmutable('2024-01-01');
    $rows = [];

    for ($iteration = 0; $iteration < 1000; $iteration++) {
        $start = $base->modify("+{$iteration} days");
        $rows[] = [$start->format('Y-m-d'), $start->modify('+7 days')->format('Y-m-d')];
    }

    return $rows;
}, function (array $rows) {
    foreach ($rows as [$start, $end]) {
        Period::make($start, $end);
    }
});

foreach (['DAY', 'MINUTE'] as $unit) {
    bench("Period::length {$unit} x500", 20, function () use ($unit) {
        $base = new DateTimeImmutable('2024-01-01 09:00 UTC');
        $periods = [];

        for ($index = 0; $index < 500; $index++) {
            $start = $base->modify("+{$index} days");
            $end = $start->modify($unit === 'DAY' ? '+7 days' : '+8 hours');
            $periods[] = Period::make($start, $end, Precision::$unit(), Boundaries::EXCLUDE_END());
        }

        return $periods;
    }, function (array $periods) {
        foreach ($periods as $period) {
            $period->length();
        }
    });
}

bench('Period::ceilingEnd DAY export x500', 20, fn () => periods(500), function (array $periods) {
    $dates = [];

    foreach ($periods as $period) {
        $dates[] = $period->ceilingEnd()->format('Y-m-d H:i:s');
    }

    return $dates;
});

foreach (['HOUR', 'MINUTE'] as $unit) {
    bench("Period::make UTC events {$unit} x500", 20, function () {
        $base = new DateTimeImmutable('2024-01-01 09:12:34 UTC');
        $events = [];

        for ($index = 0; $index < 500; $index++) {
            $start = $base->modify("+{$index} minutes");
            $events[] = [$start, $start->modify('+90 minutes')];
        }

        return $events;
    }, function (array $events) use ($unit) {
        $precision = Precision::$unit();

        foreach ($events as [$start, $end]) {
            Period::make($start, $end, $precision);
        }
    });
}

bench('Period::length 12-month plans x500', 20, function () {
    $base = new DateTimeImmutable('2024-01-01 UTC');
    $plans = [];

    for ($index = 0; $index < 500; $index++) {
        $start = $base->modify("+{$index} months");
        $plans[] = Period::make($start, $start->modify('+12 months'), Precision::MONTH(), Boundaries::EXCLUDE_END());
    }

    return $plans;
}, function (array $plans) {
    foreach ($plans as $plan) {
        $plan->length();
    }
});

bench('Period::length MONTH 100y x100', 20, fn () => Period::make('1900-01-01', '1999-12-01', Precision::MONTH()), function (Period $period) {
    for ($iteration = 0; $iteration < 100; $iteration++) {
        $period->length();
    }
});

bench('Period::length YEAR 1000y x100', 20, fn () => Period::make('1000-01-01', '1999-01-01', Precision::YEAR()), function (Period $period) {
    for ($iteration = 0; $iteration < 100; $iteration++) {
        $period->length();
    }
});

bench('Period::equals 25% changed x500', 20, function () {
    $pairs = [];

    foreach (periods(500) as $index => $period) {
        $end = $index % 4 === 0 ? $period->end()->modify('+1 day') : $period->end();
        $pairs[] = [$period, Period::make($period->start(), $end)];
    }

    return $pairs;
}, function (array $pairs) {
    foreach ($pairs as [$before, $after]) {
        $before->equals($after);
    }
});

bench('Period::touchesWith pairs n=200', 20, fn () => periods(200), function (array $periods) {
    foreach ($periods as $period) {
        $period->touchesWith($periods[0]);
    }

    for ($index = 1; $index < count($periods); $index++) {
        $periods[$index - 1]->touchesWith($periods[$index]);
    }
});

bench('Period::subtract(...n) n=200', 5, fn () => [Period::make('2000-01-01', '2010-12-31'), periods(200)], function (array $input) {
    $input[0]->subtract(...$input[1]);
});

// A year of hotel bookings, with check-out days available to the next guest.
mt_srand(7);
$base = new DateTimeImmutable('2025-01-01 UTC');
$year = Period::make($base, $base->modify('+364 days'));
$bookings = [];

for ($index = 0; $index < 80; $index++) {
    $offset = $index * 4 + mt_rand(0, 3);
    $arrival = $base->modify("+{$offset} days");
    $departure = $arrival->modify('+' . mt_rand(1, 6) . ' days');
    $bookings[] = Period::make($arrival, $departure, boundaries: Boundaries::EXCLUDE_END());
}

$ordered = new PeriodCollection(...$bookings);
bench('UTC bookings union', 20, fn () => $ordered, fn (PeriodCollection $periods) => $periods->union());
bench('UTC bookings gaps', 20, fn () => $ordered, fn (PeriodCollection $periods) => $periods->gaps());

shuffle($bookings);
bench('UTC bookings subtract (shuffled)', 20, fn () => $bookings, fn (array $periods) => $year->subtract(...$periods));

foreach ([5, 100, 300] as $covered) {
    bench("Subtract one block covering {$covered}/500", 20, function () use ($covered) {
        $base = new DateTimeImmutable('2024-01-01 09:00 UTC');
        $slots = [];

        for ($index = 0; $index < 500; $index++) {
            $start = $base->modify('+' . ($index * 30) . ' minutes');
            $slots[] = Period::make($start, $start->modify('+30 minutes'), Precision::MINUTE(), Boundaries::EXCLUDE_END());
        }

        $block = Period::make($slots[150]->start(), $slots[149 + $covered]->includedEnd(), Precision::MINUTE());

        return [new PeriodCollection(...$slots), $block];
    }, fn (array $input) => $input[0]->subtract($input[1]));
}

foreach (['DAY', 'MINUTE'] as $unit) {
    $import = function () use ($unit) {
        $base = new DateTimeImmutable('2024-01-01 09:00 UTC');
        $rows = [];

        for ($index = 0; $index < 500; $index++) {
            $offset = $index % 400;
            $start = $base->modify("+{$offset} days");
            $rows[] = Period::make($start, $start->modify('+1 day'), Precision::$unit());
        }

        return new PeriodCollection(...$rows);
    };

    // Refresh inputs outside the timer to measure the first call without cached strings.
    bench("Unique {$unit} first call x500", 1, $import, fn (PeriodCollection $rows) => $rows->unique(), fresh: true);
    bench("Unique {$unit} cached x500", 20, $import, fn (PeriodCollection $rows) => $rows->unique());
}

foreach ([10, 50] as $stride) {
    $removed = intdiv(500, $stride);
    bench("Sum lengths after removing {$removed}/500", 20, function () use ($stride) {
        $rows = collection(500);

        for ($index = 1; $index < 500; $index += $stride) {
            unset($rows[$index]);
        }

        return $rows;
    }, function (PeriodCollection $rows) {
        $length = 0;

        foreach ($rows as $period) {
            $length += $period->length();
        }

        return $length;
    });
}

foreach ([50, 200, 1000] as $count) {
    $iterations = max(1, intdiv(1000, $count));

    bench("PeriodCollection::boundaries n={$count}", $iterations * 10, fn () => collection($count), fn (PeriodCollection $collection) => $collection->boundaries());

    bench("PeriodCollection::sort n={$count}", $iterations * 10, function () use ($count) {
        $periods = periods($count);
        shuffle($periods);

        return new PeriodCollection(...$periods);
    }, fn (PeriodCollection $collection) => $collection->sort());

    bench("PeriodCollection::intersect n={$count}", $iterations * 10, fn () => collection($count), fn (PeriodCollection $collection) => $collection->intersect(Period::make('2001-01-01', '2005-12-31')));

    bench("PeriodCollection::overlapAll n={$count}", $iterations, fn () => [collection($count, 1), collection($count, 2)], fn (array $collections) => $collections[0]->overlapAll($collections[1]));

    bench("PeriodCollection::subtract n={$count}", $iterations, fn () => [collection($count, 1), collection(intdiv($count, 10), 2)], fn (array $collections) => $collections[0]->subtract($collections[1]));

    bench("PeriodCollection::gaps n={$count}", $iterations, fn () => collection($count), fn (PeriodCollection $collection) => $collection->gaps());

    bench("PeriodCollection::union n={$count}", $iterations, fn () => collection($count), fn (PeriodCollection $collection) => $collection->union());
}

printf("\npeak memory: %.1f MB\n", memory_get_peak_usage(true) / 1048576);

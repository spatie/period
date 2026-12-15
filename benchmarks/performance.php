<?php

use Spatie\Period\Period;
use Spatie\Period\PeriodCollection;
use Spatie\Period\Precision;

// Usage: php -d opcache.enable_cli=0 benchmarks/performance.php [path/to/src] [scenario filter]
$src = rtrim($argv[1] ?? __DIR__ . '/../src', '/');

spl_autoload_register(function (string $class) use ($src) {
    $prefix = 'Spatie\\Period\\';

    if (str_starts_with($class, $prefix)) {
        require $src . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    }
});

date_default_timezone_set('UTC');
$filter = $argv[2] ?? '';
$cases = [];
$days = $bookings = [];

for ($index = 0; $index < 90; $index++) {
    $day = new DateTimeImmutable("2024-01-01 +{$index} days UTC");
    $days[] = Period::make($day->setTime(9, 0), $day->setTime(17, 59), Precision::MINUTE());

    for ($hour = 9; $hour < 13; $hour++) {
        $start = $day->setTime($hour, 0);
        $bookings[] = Period::make($start, $start->modify('+29 minutes'), Precision::MINUTE());
    }
}

$shifts = new PeriodCollection(...$days);
$ordered = new PeriodCollection(...$bookings);
mt_srand(42);
$random = $bookings;
shuffle($random);
$shuffled = new PeriodCollection(...$random);
$late = $bookings;
[$late[358], $late[359]] = [$late[359], $late[358]];
$late = new PeriodCollection(...$late);
$sparse = new PeriodCollection(...array_values(array_filter($bookings, fn ($key) => $key % 12 === 0, ARRAY_FILTER_USE_KEY)));

foreach (['ordered' => $ordered, 'shuffled' => $shuffled, 'late-inversion' => $late] as $name => $collection) {
    $cases["sort/{$name}"] = [200, fn () => $collection->sort()];
    $cases["subtract/{$name}"] = [1, fn () => $shifts->subtract($collection)];
    $cases["overlap/{$name}"] = [20, fn () => $shifts->overlapAll($collection)];
    $cases["union/{$name}"] = [5, fn () => $collection->union()];
    $cases["gaps/{$name}"] = [5, fn () => $collection->gaps()];
}

$cases['subtract/sparse'] = [2, fn () => $shifts->subtract($sparse)];
$cases['overlap/sparse'] = [40, fn () => $shifts->overlapAll($sparse)];
$cases['iterate/list'] = [100, function () use ($ordered) {
    $sum = 0;

    foreach ($ordered as $period) {
        $sum += $period->end()->getTimestamp();
    }

    return $sum;
}];
$cases['length/minutes'] = [50, fn () => array_sum(array_map(fn ($period) => $period->length(), $bookings))];
$plans = [];

for ($index = 0; $index < 180; $index++) {
    $start = new DateTimeImmutable("2024-01-01 +{$index} days UTC");
    $plans[] = Period::make($start, $start->modify('+35 months'), Precision::MONTH());
}

$cases['length/months'] = [50, fn () => array_sum(array_map(fn ($period) => $period->length(), $plans))];
$year = Period::make('1000-01-01', '1999-01-01', Precision::YEAR());
$cases['length/1000-years'] = [100, fn () => $year->length()];

foreach (['UTC', 'Europe/Berlin'] as $zone) {
    $dates = $leave = $clock = [];

    for ($index = 0; $index < 365; $index++) {
        $date = new DateTimeImmutable("2024-01-01 +{$index} days {$zone}");
        $dates[] = $date;
        $leave[] = Period::make($date, $date->modify('+' . ($index % 14) . ' days'));
        $clock[] = $date->setTime(9, 15);
    }

    $minute = Precision::MINUTE();
    $cases["make/days/{$zone}"] = [20, fn () => array_map(fn ($date) => Period::make($date, $date->modify('+5 days')), $dates)];
    $cases["round/aligned-minutes/{$zone}"] = [50, fn () => array_map(fn ($date) => $minute->roundDate($date), $clock)];
    $unaligned = array_map(fn ($date) => $date->modify('+37 seconds'), $clock);
    $cases["round/unaligned-minutes/{$zone}"] = [50, fn () => array_map(fn ($date) => $minute->roundDate($date), $unaligned)];
    $cases["length/days/{$zone}"] = [40, fn () => array_sum(array_map(fn ($period) => $period->length(), $leave))];
    $reference = Period::make(new DateTimeImmutable("2023-12-01 {$zone}"), new DateTimeImmutable("2023-12-03 {$zone}"))->duration();
    $cases["duration/{$zone}"] = [20, fn () => array_map(fn ($period) => $period->duration()->equals($reference), $leave)];
}

printf("%-45s %12s\n", 'scenario', 'median (ms)');

foreach ($cases as $name => [$iterations, $run]) {
    if ($filter !== '' && ! str_contains($name, $filter)) {
        continue;
    }

    $run();
    $times = [];

    for ($repeat = 0; $repeat < 7; $repeat++) {
        gc_collect_cycles();
        $start = hrtime(true);

        for ($iteration = 0; $iteration < $iterations; $iteration++) {
            $run();
        }

        $times[] = (hrtime(true) - $start) / $iterations / 1e6;
    }

    sort($times);
    printf("%-45s %12.6f\n", $name, $times[3]);
}

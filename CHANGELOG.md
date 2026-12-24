# Changelog

All notable changes to `period` will be documented in this file

## 2.4.11 - 2026-12-24

- Fix `Period::fromString()` inheriting the current day or month when parsing month and year periods. Omitted fields now start at the beginning of the month or year, avoiding overflow into the next month.
- Add regression coverage for leap years, excluded boundaries and all supported precisions.

Thanks to @tathankochi for the fix in #182!

**Full Changelog**: https://github.com/spatie/period/compare/2.4.10...2.4.11

## 2.4.10 - 2026-12-18

### Fixes

- Fix `ceilingEnd()` at month and year precision throwing an error when PHP's calendar extension is not installed. Month lengths and leap years retain their existing behavior. Thanks to @MohannadElemary in #181.
- Correct the README references for `Period::gap()`, `PeriodCollection::subtract()` and `Period::ceilingEnd()`. Thanks to @abdullahjdev in #180.

The test matrix now runs without the calendar extension. Public signatures, timezone handling, boundary exclusions and precision rules are unchanged.

**Full Changelog**: https://github.com/spatie/period/compare/2.4.9...2.4.10

## 2.4.9 - 2026-12-17

### Fixes

- Fix `startsAt()`, `endsAt()` and `equals()` throwing `DateRangeError` for endpoints outside the 32-bit Unix timestamp range on 32-bit PHP. Whole-second comparisons, timezone handling, precision rounding and included boundaries retain their existing behavior.
- Keep the recent collection optimizations and disjoint-overlap early exit unchanged. Add regression coverage for past and future dates, fractional seconds, unequal endpoints and excluded boundaries across timezones.

Thanks to @manch1915 for the fix in https://github.com/spatie/period/pull/179!

**Full Changelog**: https://github.com/spatie/period/compare/2.4.8...2.4.9

## 2.4.8 - 2026-12-16

### Fixes

- Compare hours, minutes and seconds when checking duration equality, so different durations below one day no longer compare as equal. Thanks to @samipuro in #161.
- Preserve length and adjoining dates when renewing periods with excluded boundaries. Thanks to @mokshupadhyay in #160, merged through #178.

**Full Changelog**: https://github.com/spatie/period/compare/2.4.7...2.4.8

## 2.4.7 - 2026-12-16

- Fix `PeriodCollection::gaps()` throwing a `TypeError` on nonempty collection subclasses. It now returns the subclass, consistent with the other subclass-preserving collection methods. (#177)
- Keep the 2.4.6 fast-path guards and subclass overrides intact. Plain `PeriodCollection` results are unchanged.
- Add regression coverage for the subclass return type and gap contents.

Thanks to @codemaster844 for the fix and regression test in https://github.com/spatie/period/pull/177!

**Full Changelog**: https://github.com/spatie/period/compare/2.4.6...2.4.7

## 2.4.6 - 2026-12-15

- Speed up subtraction, union and gaps for ordered, minute-aligned UTC collections, while retaining the existing paths for other inputs and subclass overrides. (#176)
- Avoid reconstructing already aligned immutable clock dates and simplify UTC day rounding. Repeated hours retain their original occurrence. (#176)
- Count elapsed hours, minutes and seconds with integer division, and avoid allocating keys when list iteration ends. (#176)
- Skip missing-midnight normalization for plain UTC dates and reuse intervals during duration comparisons. Existing calendar, boundary and timezone behavior remains unchanged. (#176)

No public API changes. Month/year lengths still use iteration. The DST fix from 2.4.4 and the disjoint-overlap improvement from 2.4.5 remain intact.

Thanks to @andreybolonin for the performance proposals and tests, and @freekmurze for reviewing, simplifying and integrating the changes in https://github.com/spatie/period/pull/176.

**Full Changelog**: https://github.com/spatie/period/compare/2.4.5...2.4.6

## 2.4.5 - 2026-12-15

- Speed up `Period::overlap()` by returning early when the included endpoints cannot overlap. Inclusive and excluded boundaries, empty periods, precision validation, and timezone comparisons retain their existing behavior. (#175)
- Add regression coverage for shared endpoints, mismatched precisions, and periods in different timezones, in both argument orders.

Thanks to @andreybolonin for the performance improvement!

**Full Changelog**: https://github.com/spatie/period/compare/2.4.4...2.4.5

## 2.4.4 - 2026-12-15

- Fix `PeriodCollection::unique()` dropping distinct periods when clocks go back and an hour repeats. Hour, minute and second precision now keep periods with different endpoint timestamps; day, month and year precision retain their existing calendar-based duplicate filtering. (#162)
- Expand regression coverage for repeated hours in Rome, Brussels and New York, including exact duplicates and periods spanning both occurrences.

Thanks to @manch1915 for the fix!

**Full Changelog**: https://github.com/spatie/period/compare/2.4.3...2.4.4

## 2.4.3 - 2026-11-23

- Fix collection iteration after removing items, including removing the first item. Items appended during a loop are still visited. (#156)
- Speed up subtraction, gaps, union, sorting and overlap searches on large collections while preserving existing results for empty periods, mixed timezones and unusual calendar transitions. (#157)
- Fix rounding during repeated hours and calendar boundaries, lengths and duration comparisons around midnight clock changes. Direct constructor calls with unrounded dates keep their existing behavior. (#159)
- Add coverage for collection operations, errors and edge cases. (#158)

Thanks to @endelwar for all four contributions and the follow-up work on correctness and performance!

**Full Changelog**: https://github.com/spatie/period/compare/2.4.2...2.4.3

## 2.4.2 - 2026-10-27

- Return zero length for day, hour, minute, and second periods whose boundary exclusions reverse the included endpoints and whose iterator yields no dates (#153).
- Preserve nonempty fractional/manual-constructor lengths, month/year iterator overrides, and existing daylight-saving behavior. PHP requirements and public signatures are unchanged.
- Use the Spatie-hosted README ad image.

## 2.4.1 - 2026-10-19

- Compare a period start at the period precision
- Require PHP 8.2 or higher and test PHP 8.2–8.5 with current compatible Pest versions

## 2.4.0 - 2023-02-20

### What's Changed

- Refactor tests to pest by @AyoobMH in https://github.com/spatie/period/pull/115
- Add PHP 8.2 support by @patinthehat in https://github.com/spatie/period/pull/118
- Add Dependabot Automation by @patinthehat in https://github.com/spatie/period/pull/117
- Bump dependabot/fetch-metadata from 1.3.5 to 1.3.6 by @dependabot in https://github.com/spatie/period/pull/119
- Implement PeriodCollection Union by @EriBloo in https://github.com/spatie/period/pull/116

### New Contributors

- @AyoobMH made their first contribution in https://github.com/spatie/period/pull/115
- @dependabot made their first contribution in https://github.com/spatie/period/pull/119
- @EriBloo made their first contribution in https://github.com/spatie/period/pull/116

**Full Changelog**: https://github.com/spatie/period/compare/2.3.5...2.4.0

## 2.3.5 - 2022-10-03

Revert previous release

## Make Precision consts public - 2022-10-03

**Full Changelog**: https://github.com/spatie/period/compare/2.3.3...2.3.4

## 2.3.3 - 2022-03-03

**Full Changelog**: https://github.com/spatie/period/compare/2.3.2...2.3.3

## 2.3.2 - 2021-12-23

## What's Changed

- Error "Undefined array key 0" fix by @aliowacom in https://github.com/spatie/period/pull/105

## New Contributors

- @aliowacom made their first contribution in https://github.com/spatie/period/pull/105

**Full Changelog**: https://github.com/spatie/period/compare/2.3.1...2.3.2

## 2.3.1 - 2021-12-01

## What's Changed

- Add PHP 8.1 Support by @patinthehat in https://github.com/spatie/period/pull/102
- Improve PHP 8.1.0 support by @kyryl-bogach in https://github.com/spatie/period/pull/103

## New Contributors

- @patinthehat made their first contribution in https://github.com/spatie/period/pull/102
- @kyryl-bogach made their first contribution in https://github.com/spatie/period/pull/103

**Full Changelog**: https://github.com/spatie/period/compare/2.3.0...2.3.1

## 2.3.0 - 2021-10-14

- Add `PeriodCollection::sort()` (#97)

## 2.2.0 - 2021-10-13

- Add `PeriodCollection::unique()` (#96)

## 2.1.3 - 2021-10-07

- Don't initialize Period::asString in constructor

## 2.1.2 - 2021-10-07

- Fix subtraction of empty PeriodCollection

## 2.1.1 - 2021-06-11

- Reindex collection array after filtering values (#87)

## 2.1.0 - 2021-03-24

- Add `PeriodCollection::subtract(PeriodCollection|Period $others)` (#84)
- Rename parameter `PeriodCollection::overlap(PeriodCollection $others)`
- Rename parameter `PeriodCollection::overlapAll(PeriodCollection ...$others)`

## 2.0.0 - 2021-03-17

- Bump required PHP version to `^8.0`
- Fix bug with `overlapAll` when no overlap
- All period properties are now typed, this affects you if you extend from `Period` or `PeriodCollection`
- Return types of several methods have been changed from `Period` to `static`
- `Period::duration()` returns an instance of `PeriodDuration`
- `Period::length()` now uses the Period's precision instead of always returning days
- `Period::overlap()` renamed to `Period::overlapAny()`
- `Period::overlapSingle()` renamed to `Period::overlap()`
- `Period::diff()` renamed to `Period::subtract()`
- `Period::subtract()` (previously `diff`) no longer returns the gap when there's no overlap
- `Period::diffSingle()` renamed to `Period::diffSymmetric()`
- `Period::contains()` now accepts both `DateTimeInterface` and `Period`
- `PeriodCollection::overlap()` now accepts one or several periods
- Renamed all getters like `getIncludedEnd()` and `getStart()` to `includedEnd()` and `start()`, etc.
- Add `Period::fromString()`
- Add `Period::asString()`

## 1.6.0 - 2021-02-24

- Add `Period::renew` (#74)

## 1.5.3 - 2020-12-03

- PHP8 compatibility

## 1.5.2 - 2020-11-19

- Keep timezone when boundaries are timezoned (#71)

## 1.5.1 - 2020-10-21

- Support multiple precisions when checking touchesWith (#68)

## 1.5.0 - 2020-03-31

- Add `filter` to `PeriodCollection`

## 1.4.5 - 2020-02-05

- Fix for PeriodCollection::gaps() with excluded boundaries (#58)

## 1.4.4 - 2019-08-05

- \~Performance improvement in `Period::contains()` (#46)\~ edit: this change wasn't merged and targeted at 2.0

## 1.4.3 - 2019-07-09

- \~Improve iterator performance (#42)\~ edit: this change wasn't merged and targeted at 2.0

## 1.4.2 - 2019-05-27

- Allow extension of Period that forces extension of DateTimeImmutable (#38)

## 1.4.1 - 2019-04-23

- Support PeriodCollection::make()
- Improved PeriodCollection doc blocks

## 1.4.0 - 2019-04-23

- Add `map` and `reduce` to `PeriodCollection`

## 1.3.1 - 2019-04-19

- Remove unused code

## 1.3.0 - 2019-04-19

- Add period collection add

## 1.2.0 - 2019-04-19

- Add period collection intersect

## 1.1.3 - 2019-04-05

- Even better docblock support for static return types

## 1.1.2 - 2019-04-05

- Better docblock support for static return types

## 1.1.1 - 2019-02-01

- Fix bug with null element in diff

## 1.1.0 - 2019-01-26

- Make Period iterable

## 1.0.0 - 2019-01-17

- First stable release

## 0.5.1 - 2019-01-14

- Fix bug with precision not being correctly copied

## 0.5.0 - 2019-01-09

- Add boundary and precision support

## 0.4.1 - 2019-01-08

- No overlap returns empty collection

## 0.4.0 - 2018-12-19

- Add visualizer

## 0.3.3 - 2018-12-18

- Support edge case for two period diffs

## 0.3.2 - 2018-12-11

- Add better return types to support inherited periods

## 0.3.0 - 2018-11-30

- Add `Period::contains`

## 0.2.0 - 2018-11-27

- Initial dev release

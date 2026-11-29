<?php

declare(strict_types=1);

namespace AIC\Entity\Application;

use AIC\Database\Contracts\Row;
use AIC\Database\Contracts\Rows;
use AIC\Entity\Domain\CalendarDay;
use AIC\Entity\Domain\DateBucket;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Every bucket of a date range, empty ones included (#357): a report's rows
 * by day, month or year, each bucket of the range answered by the row the
 * report found or, where it found none, by a row of the given empty values.
 * Filling happens in PHP, so no `generate_series` view is needed.
 */
final readonly class ReportBuckets
{
    /**
     * @param Rows                      $rows       A report's rows, keyed by a date bucket.
     * @param string                    $alias      The grouping that holds the key.
     * @param DateBucket                $dateBucket The bucket the grouping folds into: Day, Month or Year.
     * @param string                    $fromDay    The range's first day, `YYYY-MM-DD`.
     * @param string                    $toDay      Its last day, `YYYY-MM-DD`, on or after the first.
     * @param array<string, string|int> $empty      Each other column of a bucket with no row, by alias.
     *
     * @throws InvalidArgumentException When the bucket is None, a day is malformed, or the range runs backwards.
     *
     * @return list<Row> One row per bucket from the first day's to the last day's, earliest first; a found row
     *                   outside the range is left out.
     */
    public function fill(
        Rows $rows,
        string $alias,
        DateBucket $dateBucket,
        string $fromDay,
        string $toDay,
        array $empty,
    ): array {
        $found = [];

        foreach ($rows as $row) {
            $found[$row->stringOrNull($alias) ?? ''] = $row;
        }

        $filled = [];

        foreach ($this->keys($dateBucket, $fromDay, $toDay) as $key) {
            $filled[] = $found[$key] ?? new Row([$alias => $key, ...$empty]);
        }

        return $filled;
    }

    /**
     * @param DateBucket $dateBucket The bucket: Day, Month or Year.
     * @param string     $fromDay    The range's first day, `YYYY-MM-DD`.
     * @param string     $toDay      Its last day, on or after the first.
     *
     * @throws InvalidArgumentException When the bucket is None, a day is malformed, or the range runs backwards.
     *
     * @return list<string> Every bucket's key from the first day's to the last day's, earliest first.
     */
    private function keys(DateBucket $dateBucket, string $fromDay, string $toDay): array
    {
        if ($dateBucket === DateBucket::None) {
            throw new InvalidArgumentException('Only a Day, Month or Year bucket is filled.');
        }

        $first = $this->day($fromDay);
        $last = $this->day($toDay);

        if ($last < $first) {
            throw new InvalidArgumentException('A range ends on or after its first day; ' . $toDay . ' is before ' . $fromDay . '.');
        }

        $lastKey = $this->key($last, $dateBucket);
        $keys = [];
        $step = 0;

        do {
            $key = $this->key($this->stepped($first, $dateBucket, $step), $dateBucket);
            $keys[] = $key;
            $step += 1;
        } while ($key !== $lastKey);

        return $keys;
    }

    /**
     * @param string $day A day, `YYYY-MM-DD`.
     *
     * @throws InvalidArgumentException When it is not a real day.
     *
     * @return DateTimeImmutable Its midnight.
     */
    private function day(string $day): DateTimeImmutable
    {
        return new DateTimeImmutable((new CalendarDay($day))->day);
    }

    /**
     * @param DateTimeImmutable $first      The range's first day.
     * @param DateBucket        $dateBucket The bucket.
     * @param int               $step       How many buckets on.
     *
     * @return DateTimeImmutable A day in that bucket: a later day, the first of a later month or of a later year,
     *                           by date arithmetic (relative date strings do not all parse natively).
     */
    private function stepped(DateTimeImmutable $first, DateBucket $dateBucket, int $step): DateTimeImmutable
    {
        $year = (int) $first->format('Y');
        $month = (int) $first->format('n');

        return match ($dateBucket) {
            DateBucket::None, DateBucket::Day => $first->setDate($year, $month, (int) $first->format('j') + $step),
            DateBucket::Month => $first->setDate($year, $month + $step, 1),
            DateBucket::Year => $first->setDate($year + $step, 1, 1),
        };
    }

    /**
     * @param DateTimeImmutable $day        A day.
     * @param DateBucket        $dateBucket The bucket.
     *
     * @return string Its bucket's key as the report writes it: `YYYY-MM-DD`, `YYYY-MM` or `YYYY`.
     */
    private function key(DateTimeImmutable $day, DateBucket $dateBucket): string
    {
        return match ($dateBucket) {
            DateBucket::None, DateBucket::Day => $day->format('Y-m-d'),
            DateBucket::Month => $day->format('Y-m'),
            DateBucket::Year => $day->format('Y'),
        };
    }
}

<?php

declare(strict_types=1);

namespace Tracker;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final readonly class DateRange
{
    private function __construct(public DateTimeImmutable $start, public DateTimeImmutable $endExclusive)
    {
    }

    public static function fromDates(string $from, string $through): self
    {
        $start = self::parse($from);
        $lastDay = self::parse($through);
        if ($lastDay < $start) {
            throw new InvalidArgumentException('The end date must not precede the start date.');
        }
        if ($lastDay->diff($start)->days >= 366) {
            throw new InvalidArgumentException('Choose a range of at most 366 days.');
        }
        return new self($start, $lastDay->modify('+1 day'));
    }

    public static function lastSevenDays(?DateTimeImmutable $now = null): self
    {
        $today = ($now ?? new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('UTC'));
        return self::fromDates($today->modify('-6 days')->format('Y-m-d'), $today->format('Y-m-d'));
    }

    public function from(): string
    {
        return $this->start->format('Y-m-d');
    }

    public function through(): string
    {
        return $this->endExclusive->modify('-1 day')->format('Y-m-d');
    }

    private static function parse(string $value): DateTimeImmutable
    {
        if (preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value) !== 1) {
            throw new InvalidArgumentException('Enter a valid date (YYYY-MM-DD).');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
        if (!$date || $date->format('Y-m-d') !== $value || $value < '1000-01-01' || $value > '9999-12-30') {
            throw new InvalidArgumentException('Enter a valid date (YYYY-MM-DD).');
        }
        return $date;
    }
}

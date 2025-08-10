<?php
declare(strict_types=1);

namespace App;

use DateInterval;
use DateTimeImmutable;

final class TimeUtil
{
    public static function ceilToUnits(int $seconds, int $unitMinutes): int
    {
        $unitSeconds = $unitMinutes * 60;
        return (int)ceil($seconds / $unitSeconds);
    }

    /** @return array<int, array{0:DateTimeImmutable,1:DateTimeImmutable}> */
    public static function makeBlocks(DateTimeImmutable $from, DateTimeImmutable $to, int $unitMinutes = 10): array
    {
        if ($to <= $from) return [];
        $blocks = [];
        $cursor = $from;
        $step   = new DateInterval('PT' . $unitMinutes . 'M');

        while ($cursor < $to) {
            $end = $cursor->add($step);
            if ($end > $to) $end = $to;
            $blocks[] = [$cursor, $end];
            $cursor   = $end;
        }
        return $blocks;
    }

    /** 22:00〜翌5:00に1分でも重なれば深夜扱い */
    public static function isNightBlock(DateTimeImmutable $start, DateTimeImmutable $end): bool
    {
        $dayBefore = $start->modify('-1 day');
        $dayAfter  = $end->modify('+1 day');

        $it = $dayBefore;
        while ((int)$it->format('Ymd') <= (int)$dayAfter->format('Ymd')) {
            $nightStart = new DateTimeImmutable($it->format('Y-m-d') . ' 22:00:00', $it->getTimezone());
            $nightEnd   = (new DateTimeImmutable($it->format('Y-m-d') . ' 05:00:00', $it->getTimezone()))->modify('+1 day');
            if (self::overlaps($start, $end, $nightStart, $nightEnd)) return true;
            $it = $it->modify('+1 day');
        }
        return false;
    }

    private static function overlaps(DateTimeImmutable $aStart, DateTimeImmutable $aEnd, DateTimeImmutable $bStart, DateTimeImmutable $bEnd): bool
    {
        $startMax = $aStart > $bStart ? $aStart : $bStart;
        $endMin   = $aEnd < $bEnd     ? $aEnd   : $bEnd;
        return $startMax < $endMin;
    }
}
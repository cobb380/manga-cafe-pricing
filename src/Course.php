<?php
declare(strict_types=1);

namespace App;

final class Course
{
    public const NORMAL_1H = 'normal';
    public const PACK_3H   = 'pack3';
    public const PACK_5H   = 'pack5';
    public const PACK_8H   = 'pack8';

    /** @return array<string, array{durationMin:int, basePriceExcl:int}> */
    public static function table(): array
    {
        return [
            self::NORMAL_1H => ['durationMin' => 60,  'basePriceExcl' => 500],
            self::PACK_3H   => ['durationMin' => 180, 'basePriceExcl' => 800],
            self::PACK_5H   => ['durationMin' => 300, 'basePriceExcl' => 1500],
            self::PACK_8H   => ['durationMin' => 480, 'basePriceExcl' => 1900],
        ];
    }

    public static function require(string $course): array
    {
        $t = self::table();
        if (!isset($t[$course])) {
            throw new \InvalidArgumentException("Unknown course: {$course}");
        }
        return $t[$course];
    }
}
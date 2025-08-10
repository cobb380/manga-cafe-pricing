<?php
declare(strict_types=1);

namespace App;

use DateInterval;
use DateTimeImmutable;

final class Pricing
{
    public const EXTENSION_UNIT_MINUTES = 10;
    public const EXTENSION_UNIT_PRICE   = 100;  // 税抜
    public const NIGHT_MULTIPLIER       = 1.15; // 深夜割増（延長のみ）

    /**
     * @return array{
     *   subtotal_excl_tax:int,
     *   tax:int,
     *   total_incl_tax:int,
     *   breakdown: array{
     *     base_excl_tax:int,
     *     extension_units:int,
     *     extension_day_units:int,
     *     extension_night_units:int,
     *     unit_price:int,
     *     night_multiplier:float
     *   }
     * }
     */
    public static function calculate(
        DateTimeImmutable $enter,
        DateTimeImmutable $exit,
        string $course,
        float $taxRate = 0.10
    ): array {
        if ($exit <= $enter) {
            throw new \InvalidArgumentException('Exit must be after enter.');
        }

        $courseInfo     = Course::require($course);
        $courseMinutes  = $courseInfo['durationMin'];
        $basePriceExcl  = $courseInfo['basePriceExcl'];

        // コース終了時刻
        $baseEnd = $enter->add(new DateInterval('PT' . $courseMinutes . 'M'));
        if ($exit <= $baseEnd) {
            $subtotal = $basePriceExcl;
            $tax      = (int)round($subtotal * $taxRate, 0, PHP_ROUND_HALF_UP);
            return [
                'subtotal_excl_tax' => $subtotal,
                'tax'               => $tax,
                'total_incl_tax'    => $subtotal + $tax,
                'breakdown'         => [
                    'base_excl_tax'          => $basePriceExcl,
                    'extension_units'        => 0,
                    'extension_day_units'    => 0,
                    'extension_night_units'  => 0,
                    'unit_price'             => self::EXTENSION_UNIT_PRICE,
                    'night_multiplier'       => self::NIGHT_MULTIPLIER,
                ]
            ];
        }

        // 延長区間（秒）
        $overSeconds = $exit->getTimestamp() - $baseEnd->getTimestamp();
        $units = TimeUtil::ceilToUnits($overSeconds, self::EXTENSION_UNIT_MINUTES);

        // 丸めた終了時刻（切り上げ分を反映）
        $roundedEnd = $baseEnd->add(new DateInterval('PT' . ($units * self::EXTENSION_UNIT_MINUTES) . 'M'));

        // 10分ブロックごとに深夜/日中ユニット数を集計
        $blocks = TimeUtil::makeBlocks($baseEnd, $roundedEnd, self::EXTENSION_UNIT_MINUTES);
        $nightUnits = 0;
        $dayUnits   = 0;

        foreach ($blocks as [$bStart, $bEnd]) {
            if (TimeUtil::isNightBlock($bStart, $bEnd)) $nightUnits++;
            else $dayUnits++;
        }

        $extensionExcl =
            $dayUnits   * self::EXTENSION_UNIT_PRICE
          + $nightUnits * (int)round(self::EXTENSION_UNIT_PRICE * self::NIGHT_MULTIPLIER, 0, PHP_ROUND_HALF_UP);

        $subtotal = $basePriceExcl + $extensionExcl;
        $tax      = (int)round($subtotal * $taxRate, 0, PHP_ROUND_HALF_UP);

        return [
            'subtotal_excl_tax' => $subtotal,
            'tax'               => $tax,
            'total_incl_tax'    => $subtotal + $tax,
            'breakdown'         => [
                'base_excl_tax'          => $basePriceExcl,
                'extension_units'        => $units,
                'extension_day_units'    => $dayUnits,
                'extension_night_units'  => $nightUnits,
                'unit_price'             => self::EXTENSION_UNIT_PRICE,
                'night_multiplier'       => self::NIGHT_MULTIPLIER,
            ]
        ];
    }
}
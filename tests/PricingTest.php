<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use App\Pricing;
use App\Course;

final class PricingTest extends TestCase
{
    protected function setUp(): void
    {
        // すべての時刻は Asia/Tokyo 前提
        date_default_timezone_set('Asia/Tokyo');
    }

    /**
     * 料金計算の正常系テスト
     * A系: 延長なし/境界
     * B系: 日中/深夜の混在（22:00跨ぎ・05:00跨ぎ）
     */
    #[DataProvider('cases')]
    public function test_calculate(
        string $enter,
        string $exit,
        string $course,
        int $expectedSubtotalExcl,
        int $expectedTax,
        int $expectedTotalIncl,
        int $expectedUnits,
        int $expectedDayUnits,
        int $expectedNightUnits
    ): void {
        $result = Pricing::calculate(new DateTimeImmutable($enter), new DateTimeImmutable($exit), $course, 0.10);

        // 金額の検証
        $this->assertSame($expectedSubtotalExcl, $result['subtotal_excl_tax'], 'subtotal_excl_tax');
        $this->assertSame($expectedTax,         $result['tax'],               'tax');
        $this->assertSame($expectedTotalIncl,   $result['total_incl_tax'],    'total_incl_tax');

        // 内訳（延長ユニット数）の検証
        $this->assertSame($expectedUnits,      $result['breakdown']['extension_units'],       'extension_units');
        $this->assertSame($expectedDayUnits,   $result['breakdown']['extension_day_units'],   'day_units');
        $this->assertSame($expectedNightUnits, $result['breakdown']['extension_night_units'], 'night_units');
    }

    /**
     * データ提供：README「テストケース一覧」に対応
     */
    public static function cases(): array
    {
        return [
            // ===== A. 基本動作・境界 =====

            // A1: 通常1h延長なし（基準ケース）
            'A1_normal_1h_no_extension' => [
                '2025-08-09 10:00:00',
                '2025-08-09 11:00:00',
                Course::NORMAL_1H,
                /*税抜*/ 500, /*税*/ 50, /*税込*/ 550,
                /*延長ユニット*/ 0, /*日中*/ 0, /*深夜*/ 0
            ],

            // A2: 5h延長なし（パック差分の代表）
            'A2_pack5_no_extension' => [
                '2025-08-09 20:00:00',
                '2025-08-10 01:00:00',
                Course::PACK_5H,
                /*税抜*/ 1500, /*税*/ 150, /*税込*/ 1650,
                /*延長ユニット*/ 0, /*日中*/ 0, /*深夜*/ 0
            ],

            // A3: 境界+1秒 → 日中1ユニット（切り上げ確認）
            'A3_border_plus_one_second_day_1unit' => [
                '2025-08-09 20:00:00',
                '2025-08-09 21:00:01',
                Course::NORMAL_1H,
                /*税抜*/ 600, /*税*/ 60, /*税込*/ 660,
                /*延長ユニット*/ 1, /*日中*/ 1, /*深夜*/ 0
            ],

            // A4: 深夜延長のみ → 深夜1ユニット（割増115円）
            'A4_night_only_1unit' => [
                '2025-08-09 21:00:00',
                '2025-08-09 22:10:00',
                Course::NORMAL_1H,
                /*税抜*/ 615, /*税*/ 62, /*税込*/ 677,
                /*延長ユニット*/ 1, /*日中*/ 0, /*深夜*/ 1
            ],

            // ===== B. 深夜/日中 混在 =====

            // B1: 22:00跨ぎ（日中1 + 深夜1）
            // enter + 3h = 21:50 → 22:05 まで 15分超過 → 20分切上 → 2ユニット
            // ブロック：[21:50-22:00]=日中, [22:00-22:10]=深夜
            'B1_mixed_cross_2200_day1_night1' => [
                '2025-08-09 18:50:00',
                '2025-08-09 22:05:00',
                Course::PACK_3H,
                /*税抜*/ 1015, /*税*/ 102, /*税込*/ 1117,
                /*延長ユニット*/ 2, /*日中*/ 1, /*深夜*/ 1
            ],

            // B2: 05:00跨ぎ（深夜1 + 日中1）
            // enter + 3h = 04:50 → 05:01 まで 11分超過 → 20分切上 → 2ユニット
            // ブロック：[04:50-05:00]=深夜, [05:00-05:10]=日中
            'B2_mixed_cross_0500_night1_day1' => [
                '2025-08-10 01:50:00',
                '2025-08-10 05:01:00',
                Course::PACK_3H,
                /*税抜*/ 1015, /*税*/ 102, /*税込*/ 1117,
                /*延長ユニット*/ 2, /*日中*/ 1, /*深夜*/ 1
            ],
        ];
    }

    // ===== C. 例外（入力異常） =====

    // C1: 退店が入店以下なら例外
    public function test_C1_exit_not_after_enter_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $enter = new DateTimeImmutable('2025-08-10 10:00:00');
        $exit  = new DateTimeImmutable('2025-08-10 10:00:00'); // 退店≦入店
        Pricing::calculate($enter, $exit, Course::NORMAL_1H, 0.10);
    }

    // C2: 未知のコースなら例外
    public function test_C2_unknown_course_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $enter = new DateTimeImmutable('2025-08-10 10:00:00');
        $exit  = new DateTimeImmutable('2025-08-10 11:00:00');
        Pricing::calculate($enter, $exit, 'unknown-course', 0.10);
    }
}
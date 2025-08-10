<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Pricing;
use App\Course;

date_default_timezone_set('Asia/Tokyo');

// サンプル: 入店 2025-08-09 21:30 / 3hパック / 退店 翌 00:30（延長なし）
$enter = new DateTimeImmutable('2025-08-09 21:30:00');
$exit  = new DateTimeImmutable('2025-08-10 00:30:00');

$result = Pricing::calculate($enter, $exit, Course::PACK_3H, 0.10);

echo "=== Manga Cafe Pricing ===\n";
echo "Enter: {$enter->format('Y-m-d H:i:s')}\n";
echo "Exit : {$exit->format('Y-m-d H:i:s')}\n";
echo "Course: 3h pack\n\n";
echo "Subtotal (excl tax): {$result['subtotal_excl_tax']} yen\n";
echo "Tax                 : {$result['tax']} yen\n";
echo "Total (incl tax)    : {$result['total_incl_tax']} yen\n\n";
echo "- Base price (excl) : {$result['breakdown']['base_excl_tax']} yen\n";
echo "- Extension units   : {$result['breakdown']['extension_units']} (10min)\n";
echo "  - Day units       : {$result['breakdown']['extension_day_units']}\n";
echo "  - Night units     : {$result['breakdown']['extension_night_units']}\n";
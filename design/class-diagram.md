
# クラス図

```mermaid
classDiagram
    class Course {
      <<final>>
      +const NORMAL_1H
      +const PACK_3H
      +const PACK_5H
      +const PACK_8H
      +table() array
      +require(course string) array
    }

    class TimeUtil {
      <<final>>
      +ceilToUnits(seconds int, unitMin int) int
      +makeBlocks(from DateTimeImmutable, to DateTimeImmutable, unitMin int) array
      +isNightBlock(start DateTimeImmutable, end DateTimeImmutable) bool
      -overlaps(aStart, aEnd, bStart, bEnd) bool
    }

    class Pricing {
      <<final>>
      +const EXTENSION_UNIT_MINUTES
      +const EXTENSION_UNIT_PRICE
      +const NIGHT_MULTIPLIER
      +calculate(enter, exit, course, taxRate) array
    }

    Course <.. Pricing : 料金表参照
    TimeUtil <.. Pricing : 時間計算/判定
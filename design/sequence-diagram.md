# シークエンス図

```mermaid
sequenceDiagram
    participant CLI as pricing.php
    participant Pricing as App\\Pricing
    participant Course as App\\Course
    participant TimeUtil as App\\TimeUtil

    CLI->>Pricing: calculate(enter, exit, course, taxRate)
    activate Pricing
    Pricing->>Course: require(course)
    Course-->>Pricing: {durationMin, basePriceExcl}
    Pricing->>Pricing: baseEnd = enter + duration
    alt 超過あり
        Pricing->>Pricing: overSec, units, roundedEnd
        Pricing->>TimeUtil: makeBlocks(baseEnd, roundedEnd, 10分)
        TimeUtil-->>Pricing: blocks
        loop 各ブロック
            Pricing->>TimeUtil: isNightBlock(bStart, bEnd)
            TimeUtil-->>Pricing: true/false
        end
        Pricing->>Pricing: day/nightユニット集計→extension計算
    else 超過なし
        Pricing->>Pricing: extension=0
    end
    Pricing->>Pricing: subtotal→tax→total
    Pricing-->>CLI: 結果（税抜/税込/内訳）
    deactivate Pricing
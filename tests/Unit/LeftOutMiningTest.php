<?php

namespace MiningManager\Tests\Unit;

use MiningManager\Services\Configuration\SettingsRegistry;
use MiningManager\Services\Ledger\LedgerSummaryService;
use PHPUnit\Framework\TestCase;

class LeftOutMiningTest extends TestCase
{
    /** Left-out mining adds up in the same columns a day's own mining does. */
    public function test_ore_groups_match_the_summary_value_columns(): void
    {
        foreach (['moon_r4', 'moon_r8', 'moon_r16', 'moon_r32', 'moon_r64'] as $category) {
            $this->assertSame('moon', LedgerSummaryService::oreGroupOf($category), $category);
        }

        // A moon ore the rarity map doesn't know: the day's own sort puts it
        // with regular ore, so its left-out mining goes there too.
        $this->assertSame('regular', LedgerSummaryService::oreGroupOf('moon'));

        foreach (['ice', 'gas', 'abyssal', 'triglavian'] as $category) {
            $this->assertSame($category, LedgerSummaryService::oreGroupOf($category));
        }

        $this->assertSame('regular', LedgerSummaryService::oreGroupOf('ore'));
        $this->assertSame('regular', LedgerSummaryService::oreGroupOf(null));
    }

    /** The day it starts is the plugin's own bookkeeping, never something an export carries over. */
    public function test_the_first_day_kept_is_state(): void
    {
        $this->assertSame(SettingsRegistry::STATE, SettingsRegistry::scope(LedgerSummaryService::LEFT_OUT_FROM_KEY));
    }
}

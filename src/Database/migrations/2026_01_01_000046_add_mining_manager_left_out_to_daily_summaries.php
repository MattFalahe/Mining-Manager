<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The mining a day's summary leaves out of its tax figures.
 *
 * A daily summary is the tax worksheet: mining the tax rules don't cover, such
 * as a member's mining at another corporation's refinery, is left out of its
 * totals. Pages that show what a pilot mined read those totals too, so that
 * mining went missing from them. These columns keep it beside the worksheet,
 * where the tax figures never read it. Zero on every day before this update,
 * whatever rebuilds it later: nothing here goes back over the past. Additive
 * only.
 */
class AddMiningManagerLeftOutToDailySummaries extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mining_ledger_daily_summaries')) {
            return;
        }

        if (!Schema::hasColumn('mining_ledger_daily_summaries', 'left_out_quantity')) {
            Schema::table('mining_ledger_daily_summaries', function (Blueprint $table) {
                // Same precision as the totals they sit beside.
                $table->decimal('left_out_quantity', 20, 2)->default(0);
            });
        }

        if (!Schema::hasColumn('mining_ledger_daily_summaries', 'left_out_value')) {
            Schema::table('mining_ledger_daily_summaries', function (Blueprint $table) {
                $table->decimal('left_out_value', 20, 2)->default(0);
            });
        }

        if (!Schema::hasColumn('mining_ledger_daily_summaries', 'left_out_ores')) {
            Schema::table('mining_ledger_daily_summaries', function (Blueprint $table) {
                $table->json('left_out_ores')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('mining_ledger_daily_summaries')) {
            return;
        }

        foreach (['left_out_ores', 'left_out_value', 'left_out_quantity'] as $column) {
            if (Schema::hasColumn('mining_ledger_daily_summaries', $column)) {
                Schema::table('mining_ledger_daily_summaries', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
}

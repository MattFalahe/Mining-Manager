<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How much of a bill was let off when only part of it was waived.
 *
 * A bill waived whole needs nothing stored: what was let off is the bill less
 * what was paid on it. A bill waived in part is still being collected, so the
 * part let off has to be kept to know what is left to pay. NULL on every bill
 * not waived in part, including every bill from before this update: nothing
 * here goes back over them. Additive only.
 */
class AddMiningManagerPartWaiverToTaxes extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mining_taxes')) {
            return;
        }

        if (!Schema::hasColumn('mining_taxes', 'waived_amount')) {
            Schema::table('mining_taxes', function (Blueprint $table) {
                // Same precision as amount_owed, which it is a share of.
                $table->decimal('waived_amount', 20, 2)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mining_taxes') && Schema::hasColumn('mining_taxes', 'waived_amount')) {
            Schema::table('mining_taxes', function (Blueprint $table) {
                $table->dropColumn('waived_amount');
            });
        }
    }
}

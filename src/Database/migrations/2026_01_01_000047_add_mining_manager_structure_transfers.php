<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Refineries that changed hands, and the mining settled for them.
 *
 * Structure Manager says when a structure is transferred. The first table
 * keeps each transfer: which structure, from which corporation to which, and
 * when. The second keeps the mining a refinery never reported before it left:
 * a refinery only reports to the corporation that owns it, so whatever the
 * pilots mined there after SeAT's last read of its report and before the
 * transfer is known only from their own ledgers. It is taxed as the
 * refinery's mining, at the owner it had then.
 *
 * Two new tables, nothing existing is touched. Additive only.
 */
class AddMiningManagerStructureTransfers extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('mining_manager_structure_transfers')) {
            Schema::create('mining_manager_structure_transfers', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('structure_id');
                $table->unsignedInteger('solar_system_id')->nullable();
                $table->unsignedBigInteger('from_corporation_id')->nullable();
                $table->unsignedBigInteger('to_corporation_id')->nullable();
                $table->dateTime('transferred_at');
                $table->string('event_id', 64)->nullable();
                // When the mining up to the transfer was settled, and how
                // many units the refinery had not reported.
                $table->dateTime('settled_at')->nullable();
                $table->unsignedBigInteger('settled_quantity')->default(0);
                $table->timestamps();

                // Every director of both corporations gets EVE's notification,
                // so the same transfer can arrive more than once.
                $table->unique(['structure_id', 'transferred_at'], 'mm_st_structure_moment_unique');
                $table->index('settled_at', 'mm_st_settled_idx');
            });
        }

        if (!Schema::hasTable('mining_manager_transfer_mining')) {
            Schema::create('mining_manager_transfer_mining', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('transfer_id');
                // The refinery, and the corporation that owned it.
                $table->unsignedBigInteger('observer_id');
                $table->unsignedBigInteger('corporation_id');
                $table->unsignedBigInteger('character_id');
                $table->date('date');
                $table->unsignedInteger('type_id');
                $table->unsignedInteger('solar_system_id');
                // The least the refinery's row for this pilot, day and ore
                // holds: their own ledger up to the transfer, less the other
                // refineries in the system.
                $table->unsignedBigInteger('quantity');
                $table->timestamps();

                $table->unique(['transfer_id', 'character_id', 'date', 'type_id'], 'mm_tm_line_unique');
                $table->index(['observer_id', 'date'], 'mm_tm_observer_date_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mining_manager_transfer_mining');
        Schema::dropIfExists('mining_manager_structure_transfers');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-webhook opt-in for the Plugin Health report: what this install needs
 * and what cannot reach anybody.
 *
 * Off by default, so an existing install does not start posting something new
 * until somebody ticks it. Additive only.
 */
class AddMiningManagerPluginHealthNotification extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('webhook_configurations')
            && !Schema::hasColumn('webhook_configurations', 'notify_plugin_health')) {
            Schema::table('webhook_configurations', function (Blueprint $table) {
                $table->boolean('notify_plugin_health')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('webhook_configurations')
            && Schema::hasColumn('webhook_configurations', 'notify_plugin_health')) {
            Schema::table('webhook_configurations', function (Blueprint $table) {
                $table->dropColumn('notify_plugin_health');
            });
        }
    }
}

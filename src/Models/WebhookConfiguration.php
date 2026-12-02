<?php

namespace MiningManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * Webhook Configuration Model
 *
 * Stores webhook configurations for theft detection notifications
 *
 * @property int $id
 * @property string $name
 * @property string $type
 * @property string $webhook_url
 * @property bool $is_enabled
 * @property bool $notify_theft_detected
 * @property bool $notify_critical_theft
 * @property bool $notify_active_theft
 * @property bool $notify_incident_resolved
 * @property bool $notify_moon_arrival
 * @property bool $notify_jackpot_detected
 * @property bool $notify_moon_chunk_unstable
 * @property bool $notify_extraction_at_risk
 * @property bool $notify_extraction_lost
 * @property bool $notify_metenox_cargo_full
 * @property bool $notify_event_created
 * @property bool $notify_event_started
 * @property bool $notify_event_completed
 * @property bool $notify_event_review
 * @property bool $notify_tax_generated
 * @property bool $notify_tax_announcement
 * @property bool $notify_tax_reminder
 * @property bool $notify_tax_invoice
 * @property bool $notify_tax_overdue
 * @property bool $notify_report_generated
 * @property bool $notify_plugin_health
 * @property string|null $discord_role_id
 * @property string|null $discord_username
 * @property string|null $slack_channel
 * @property string|null $slack_username
 * @property string|null $custom_payload_template
 * @property array|null $custom_headers
 * @property int $success_count
 * @property int $failure_count
 * @property Carbon|null $last_success_at
 * @property Carbon|null $last_failure_at
 * @property string|null $last_error
 * @property int|null $corporation_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class WebhookConfiguration extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'webhook_configurations';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'type',
        'webhook_url',
        'is_enabled',
        'notify_theft_detected',
        'notify_critical_theft',
        'notify_active_theft',
        'notify_incident_resolved',
        'notify_moon_arrival',
        'notify_jackpot_detected',
        'notify_moon_chunk_unstable',
        'notify_extraction_started',
        'notify_next_extraction_planned',
        'notify_tax_outstanding_digest',
        'notify_price_provider',
        'notify_moon_scan_missing',
        'notify_plugin_health',
        'notify_schedule_mismatch',
        'notify_refinery_gone',
        'notify_extraction_cancelled',
        'notify_moon_not_rescheduled',
        'notify_schedule_needs_filling',
        'notify_extraction_at_risk',
        'notify_extraction_lost',
        'notify_metenox_cargo_full',
        'notify_event_created',
        'notify_event_started',
        'notify_event_completed',
        'notify_event_review',
        'notify_tax_generated',
        'notify_tax_announcement',
        'notify_tax_reminder',
        'notify_tax_invoice',
        'notify_tax_overdue',
        'notify_report_generated',
        'discord_role_id',
        'discord_username',
        'slack_channel',
        'slack_username',
        'custom_payload_template',
        'custom_headers',
        'corporation_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'is_enabled' => 'boolean',
        'notify_theft_detected' => 'boolean',
        'notify_critical_theft' => 'boolean',
        'notify_active_theft' => 'boolean',
        'notify_incident_resolved' => 'boolean',
        'notify_moon_arrival' => 'boolean',
        'notify_jackpot_detected' => 'boolean',
        'notify_moon_chunk_unstable' => 'boolean',
        'notify_extraction_started' => 'boolean',
        'notify_next_extraction_planned' => 'boolean',
        'notify_tax_outstanding_digest' => 'boolean',
        'notify_price_provider' => 'boolean',
        'notify_moon_scan_missing' => 'boolean',
        'notify_plugin_health' => 'boolean',
        'notify_schedule_mismatch' => 'boolean',
        'notify_refinery_gone' => 'boolean',
        'notify_extraction_cancelled' => 'boolean',
        'notify_moon_not_rescheduled' => 'boolean',
        'notify_schedule_needs_filling' => 'boolean',
        'notify_extraction_at_risk' => 'boolean',
        'notify_extraction_lost' => 'boolean',
        'notify_metenox_cargo_full' => 'boolean',
        'notify_event_created' => 'boolean',
        'notify_event_started' => 'boolean',
        'notify_event_completed' => 'boolean',
        'notify_event_review' => 'boolean',
        'notify_tax_generated' => 'boolean',
        'notify_tax_announcement' => 'boolean',
        'notify_tax_reminder' => 'boolean',
        'notify_tax_invoice' => 'boolean',
        'notify_tax_overdue' => 'boolean',
        'notify_report_generated' => 'boolean',
        'custom_headers' => 'array',
        'last_success_at' => 'datetime',
        'last_failure_at' => 'datetime',
        'success_count' => 'integer',
        'failure_count' => 'integer',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'webhook_url', // Hide sensitive webhook URLs from general queries
    ];

    /**
     * Scope to get only enabled webhooks
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeEnabled($query)
    {
        return $query->where('is_enabled', true);
    }

    /**
     * Scope to get webhooks for a specific corporation
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int|null $corporationId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForCorporation($query, $corporationId)
    {
        if ($corporationId) {
            return $query->where(function ($q) use ($corporationId) {
                $q->where('corporation_id', $corporationId)
                  ->orWhereNull('corporation_id');
            });
        }
        return $query->whereNull('corporation_id');
    }

    /**
     * Scope to get webhooks by type
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $type
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope to get webhooks that should be notified for a specific event
     *
     * A type missing from the map gets no filter at all and reaches every
     * enabled webhook whatever its switches say, so every type the dispatcher
     * sends has to be listed here.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $eventType The notify_ column's name without the prefix
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForEvent($query, $eventType)
    {
        $columnMap = [
            'theft_detected' => 'notify_theft_detected',
            'critical_theft' => 'notify_critical_theft',
            'active_theft' => 'notify_active_theft',
            'incident_resolved' => 'notify_incident_resolved',
            'moon_arrival' => 'notify_moon_arrival',
            'jackpot_detected' => 'notify_jackpot_detected',
            'moon_chunk_unstable' => 'notify_moon_chunk_unstable',
            'extraction_started' => 'notify_extraction_started',
            'next_extraction_planned' => 'notify_next_extraction_planned',
            'tax_outstanding_digest' => 'notify_tax_outstanding_digest',
            'price_provider' => 'notify_price_provider',
            'moon_scan_missing' => 'notify_moon_scan_missing',
            'plugin_health' => 'notify_plugin_health',
            'schedule_mismatch' => 'notify_schedule_mismatch',
            'refinery_gone' => 'notify_refinery_gone',
            'extraction_cancelled' => 'notify_extraction_cancelled',
            'moon_not_rescheduled' => 'notify_moon_not_rescheduled',
            'schedule_needs_filling' => 'notify_schedule_needs_filling',
            'extraction_at_risk' => 'notify_extraction_at_risk',
            'extraction_lost' => 'notify_extraction_lost',
            'metenox_cargo_full' => 'notify_metenox_cargo_full',
            'event_created' => 'notify_event_created',
            'event_started' => 'notify_event_started',
            'event_completed' => 'notify_event_completed',
            'event_review' => 'notify_event_review',
            'tax_generated' => 'notify_tax_generated',
            'tax_announcement' => 'notify_tax_announcement',
            'tax_reminder' => 'notify_tax_reminder',
            'tax_invoice' => 'notify_tax_invoice',
            'tax_overdue' => 'notify_tax_overdue',
            'report_generated' => 'notify_report_generated',
        ];

        $column = $columnMap[$eventType] ?? null;

        if ($column) {
            return $query->where($column, true);
        }

        return $query;
    }

    /**
     * Record a successful webhook delivery
     *
     * @return void
     */
    public function recordSuccess(): void
    {
        // Bump the counter + timestamp + clear last_error in one round-trip,
        // then mirror the new values onto $this so callers reading the
        // model post-call see the updated state without a separate
        // refresh() query — one round-trip instead of UPDATE + refresh().
        $now = now();
        self::where('id', $this->id)->update([
            'success_count' => DB::raw('success_count + 1'),
            'last_success_at' => $now,
            'last_error' => null,
        ]);
        $this->success_count = (int) $this->success_count + 1;
        $this->last_success_at = $now;
        $this->last_error = null;
    }

    /**
     * Record a failed webhook delivery
     *
     * @param string|null $error
     * @return void
     */
    public function recordFailure(?string $error = null): void
    {
        $now = now();
        self::where('id', $this->id)->update([
            'failure_count' => DB::raw('failure_count + 1'),
            'last_failure_at' => $now,
            'last_error' => $error,
        ]);
        $this->failure_count = (int) $this->failure_count + 1;
        $this->last_failure_at = $now;
        $this->last_error = $error;
    }

    /**
     * Get health status percentage
     *
     * @return float
     */
    public function getHealthPercentageAttribute()
    {
        $total = $this->success_count + $this->failure_count;

        if ($total === 0) {
            return 100.0;
        }

        return round(($this->success_count / $total) * 100, 1);
    }

    /**
     * Check if webhook is healthy
     *
     * @return bool
     */
    public function isHealthy()
    {
        // Consider healthy if success rate is above 80% and last attempt succeeded
        return $this->health_percentage >= 80.0 &&
               ($this->last_success_at === null ||
                $this->last_failure_at === null ||
                $this->last_success_at->isAfter($this->last_failure_at));
    }

    /**
     * Get Discord mention string for role
     *
     * @return string|null
     */
    public function getDiscordRoleMention()
    {
        if ($this->type === 'discord' && $this->discord_role_id) {
            return "<@&{$this->discord_role_id}>";
        }
        return null;
    }

    /**
     * Check if this webhook should be notified for a specific event type
     *
     * @param string $eventType
     * @return bool
     */
    public function shouldNotifyForEvent($eventType)
    {
        if (!$this->is_enabled) {
            return false;
        }

        $eventMap = [
            'theft_detected' => $this->notify_theft_detected,
            'critical_theft' => $this->notify_critical_theft,
            'active_theft' => $this->notify_active_theft,
            'incident_resolved' => $this->notify_incident_resolved,
            'moon_arrival' => $this->notify_moon_arrival,
            'jackpot_detected' => $this->notify_jackpot_detected,
            'moon_chunk_unstable' => $this->notify_moon_chunk_unstable,
            'extraction_started' => $this->notify_extraction_started,
            'next_extraction_planned' => $this->notify_next_extraction_planned,
            'tax_outstanding_digest' => $this->notify_tax_outstanding_digest,
            'price_provider' => $this->notify_price_provider,
            'moon_scan_missing' => $this->notify_moon_scan_missing,
            'plugin_health' => (bool) ($this->notify_plugin_health ?? false),
            'schedule_mismatch' => $this->notify_schedule_mismatch,
            'refinery_gone' => $this->notify_refinery_gone,
            'extraction_cancelled' => $this->notify_extraction_cancelled,
            'moon_not_rescheduled' => $this->notify_moon_not_rescheduled,
            'schedule_needs_filling' => $this->notify_schedule_needs_filling,
            'extraction_at_risk' => $this->notify_extraction_at_risk,
            'extraction_lost' => $this->notify_extraction_lost,
            'metenox_cargo_full' => $this->notify_metenox_cargo_full,
            'event_created' => $this->notify_event_created,
            'event_started' => $this->notify_event_started,
            'event_completed' => $this->notify_event_completed,
            'event_review' => (bool) ($this->notify_event_review ?? false),
            'tax_generated' => $this->notify_tax_generated,
            'tax_announcement' => $this->notify_tax_announcement,
            'tax_reminder' => $this->notify_tax_reminder,
            'tax_invoice' => $this->notify_tax_invoice,
            'tax_overdue' => $this->notify_tax_overdue,
            'report_generated' => $this->notify_report_generated,
        ];

        return $eventMap[$eventType] ?? false;
    }
}

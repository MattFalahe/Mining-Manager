<?php

namespace MiningManager\Services\Notification;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use MiningManager\Models\WebhookConfiguration;
use MiningManager\Services\Configuration\SettingsManagerService;

/**
 * What is wrong with this install's notifications, in one short list.
 *
 * Deliberately not a wrapper around the Diagnostics page. Diagnostics is a
 * deep report somebody opens on purpose; this is the short list worth
 * interrupting someone about. A check belongs here only if an operator would
 * want to be told without being asked.
 *
 * Sending is deduplicated by state, not suppressed: the list goes out when it
 * changes, and again weekly while anything is still outstanding. There is no
 * mute, no snooze and no acknowledge anywhere in it, because a finding that
 * can be waved away stops being a finding.
 */
class PluginHealth
{
    /** Fingerprint of the findings as last sent. */
    public const STATE_KEY = 'notifications.plugin_health_fingerprint';

    /** When the list last went out. */
    public const SENT_KEY = 'notifications.plugin_health_sent_at';

    /** Days before an unchanged, still-outstanding list is sent again. */
    public const NUDGE_DAYS = 7;

    public const SEVERITY_CONFIG = 'config';
    public const SEVERITY_WARN = 'warn';

    /** Types named in a finding before the rest are counted instead. */
    private const NAMED_TYPES = 8;

    protected SettingsManagerService $settings;
    protected NotificationService $notifications;

    public function __construct(SettingsManagerService $settings, NotificationService $notifications)
    {
        $this->settings = $settings;
        $this->notifications = $notifications;
    }

    /**
     * Everything worth telling an operator, worst first.
     *
     * Each finding is ['key', 'severity', 'title', 'detail', 'action']. The
     * key is what the fingerprint is built from, so rewording a message does
     * not read as a new problem, while a different set of types or webhooks
     * does.
     *
     * @return array<int, array<string, string>>
     */
    public function findings(): array
    {
        if (!Schema::hasTable('webhook_configurations')) {
            return [];
        }

        try {
            $findings = $this->deliveryFindings();
        } catch (\Throwable $e) {
            // A health check must never be the thing that breaks a scheduled
            // run. An unreadable table reports nothing.
            Log::warning('Mining Manager: the plugin health check could not run', ['error' => $e->getMessage()]);

            return [];
        }

        usort($findings, function ($a, $b) {
            $order = [self::SEVERITY_CONFIG => 0, self::SEVERITY_WARN => 1];

            return ($order[$a['severity']] ?? 9) <=> ($order[$b['severity']] ?? 9);
        });

        return $findings;
    }

    /**
     * Alerts that cannot reach anybody, and webhooks that are refusing them.
     * An alert that is switched on and bound to nothing is the quietest
     * failure there is: everything looks configured and nothing is sent.
     *
     * @return array<int, array<string, string>>
     */
    protected function deliveryFindings(): array
    {
        $findings = [];

        if (!$this->anyWayOut()) {
            $findings[] = [
                'key' => 'no_webhooks',
                'severity' => self::SEVERITY_WARN,
                'title' => WebhookConfiguration::query()->exists()
                    ? 'Every webhook is switched off'
                    : 'No webhook is configured',
                'detail' => 'Nothing Mining Manager detects can reach Discord or Slack until a webhook is switched on. '
                    . 'Taxes, the ledger and the moon pages all work regardless.',
                'action' => 'Settings, Webhooks',
            ];

            // With no way out, every type reaches nobody. Saying so once is
            // useful; saying it per type is noise.
            return $findings;
        }

        $unreached = [];
        $needPlugin = [];

        foreach (NotificationService::routeCategories() as $category) {
            foreach ($category['types'] as $type => $def) {
                // This report reaching nobody is not news it can carry.
                if ($type === NotificationService::TYPE_PLUGIN_HEALTH
                    || !$this->notifications->isTypeGloballyEnabled($type)) {
                    continue;
                }

                $delivers = $this->notifications->deliversAnywhere($type);

                if (!NotificationService::companionPluginsPresent($def)) {
                    // Only worth saying when somebody expects it: bound and
                    // waiting for a message that cannot come. Unbound, it is
                    // simply unused.
                    if ($delivers) {
                        $needPlugin[$type] = $def['label'];
                    }
                    continue;
                }

                if (!$delivers) {
                    $unreached[$type] = $def['label'];
                }
            }
        }

        if ($needPlugin !== []) {
            ksort($needPlugin);
            $findings[] = [
                'key' => 'types_need_plugin:' . implode(',', array_keys($needPlugin)),
                'severity' => self::SEVERITY_WARN,
                'title' => count($needPlugin) === 1
                    ? 'An alert is waiting on a plugin that is not installed'
                    : count($needPlugin) . ' alerts are waiting on plugins that are not installed',
                'detail' => 'These are switched on and bound, but they come in from Manager Core and Structure Manager, '
                    . 'so they can never send here: ' . $this->nameTypes($needPlugin) . '.',
                'action' => 'Install Manager Core and Structure Manager, or switch these off in Settings, Notifications',
            ];
        }

        if ($unreached !== []) {
            ksort($unreached);
            $findings[] = [
                'key' => 'types_reach_nobody:' . implode(',', array_keys($unreached)),
                'severity' => self::SEVERITY_WARN,
                'title' => count($unreached) . ' ' . (count($unreached) === 1 ? 'alert reaches' : 'alerts reach') . ' nobody',
                'detail' => 'These are switched on but bound to no webhook that would get them, so they are '
                    . 'detected and then go nowhere: ' . $this->nameTypes($unreached) . '.',
                'action' => 'Settings, Webhooks to bind them, or Settings, Notifications to switch them off',
            ];
        }

        return array_merge($findings, $this->failingWebhookFindings());
    }

    /**
     * Webhooks whose last delivery failed with nothing delivered since. One
     * finding each, so a second webhook breaking reads as a change.
     *
     * @return array<int, array<string, string>>
     */
    protected function failingWebhookFindings(): array
    {
        $findings = [];

        $failing = WebhookConfiguration::enabled()
            ->whereNotNull('last_failure_at')
            ->where(function ($query) {
                $query->whereNull('last_success_at')
                    ->orWhereColumn('last_failure_at', '>', 'last_success_at');
            })
            ->orderBy('id')
            ->get();

        foreach ($failing as $webhook) {
            $findings[] = [
                'key' => 'webhook_failing:' . $webhook->id,
                'severity' => self::SEVERITY_WARN,
                'title' => 'Webhook "' . ($webhook->name ?: '#' . $webhook->id) . '" is refusing messages',
                'detail' => 'Its last delivery failed ' . $this->since($webhook->last_failure_at)
                    . ($webhook->last_success_at
                        ? ', and nothing has got through since ' . $this->since($webhook->last_success_at) . '.'
                        : ', and nothing has ever got through.')
                    . ($webhook->last_error ? ' Last error: ' . $this->safeError((string) $webhook->last_error) : ''),
                'action' => 'Settings, Webhooks: check the URL is still valid, then use Test',
            ];
        }

        if ((bool) $this->settings->getSetting('notifications.slack_enabled', false)
            && $this->settings->getSetting('notifications.slack_webhook_url')) {
            $failedAt = (string) $this->settings->getSetting('notifications.slack_legacy_last_failure_at', '');
            $succeededAt = (string) $this->settings->getSetting('notifications.slack_legacy_last_success_at', '');

            if ($failedAt !== '' && ($succeededAt === '' || Carbon::parse($failedAt)->gt(Carbon::parse($succeededAt)))) {
                $error = (string) $this->settings->getSetting('notifications.slack_legacy_last_error', '');
                $findings[] = [
                    'key' => 'webhook_failing:slack',
                    'severity' => self::SEVERITY_WARN,
                    'title' => 'The Slack webhook is refusing messages',
                    'detail' => 'Its last delivery failed ' . $this->since($failedAt)
                        . ($succeededAt !== ''
                            ? ', and nothing has got through since ' . $this->since($succeededAt) . '.'
                            : ', and nothing has ever got through.')
                        . ($error !== '' ? ' Last error: ' . $this->safeError($error) : ''),
                    'action' => 'Settings, Notifications: check the Slack webhook URL',
                ];
            }
        }

        return $findings;
    }

    /**
     * A stable fingerprint of a finding set, built from the keys alone.
     *
     * @param array<int, array<string, string>> $findings
     */
    public function fingerprint(array $findings): string
    {
        $keys = array_map(fn ($f) => (string) ($f['key'] ?? ''), $findings);
        sort($keys);

        return $keys === [] ? 'clear' : md5(implode('|', $keys));
    }

    /**
     * Whether the list is worth sending now: when it has changed since the
     * last send, or when it is unchanged, not empty, and the weekly nudge is
     * due. "Everything is clear" is sent once, as the all-clear, and then
     * never nudged.
     *
     * @param array<int, array<string, string>> $findings
     */
    public function shouldSend(array $findings, ?Carbon $now = null): bool
    {
        $now = $now ?? Carbon::now();
        $lastFingerprint = (string) $this->settings->getSettingForCorporation(self::STATE_KEY, null, '');

        if ($lastFingerprint === '') {
            // Never sent. An install with nothing wrong stays quiet rather
            // than opening with an all-clear nobody asked for.
            return $findings !== [];
        }

        if ($lastFingerprint !== $this->fingerprint($findings)) {
            return true;
        }

        if ($findings === []) {
            return false;
        }

        $lastSent = $this->settings->getSettingForCorporation(self::SENT_KEY, null, null);

        if (empty($lastSent)) {
            return true;
        }

        try {
            return Carbon::parse($lastSent)->addDays(self::NUDGE_DAYS)->lte($now);
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * Remember what went out, so the next run can tell a change from a repeat.
     *
     * @param array<int, array<string, string>> $findings
     */
    public function recordSent(array $findings, ?Carbon $now = null): void
    {
        $now = $now ?? Carbon::now();

        $this->settings->updateGlobalSetting(self::STATE_KEY, $this->fingerprint($findings));
        $this->settings->updateGlobalSetting(self::SENT_KEY, $now->toDateTimeString());
    }

    /**
     * Check and send when it is due: true once the report went out, false
     * when every channel refused it, null when there was nothing to send or
     * nobody to send it to. Never throws, since it runs on a schedule.
     */
    public function run(bool $force = false, ?Carbon $now = null): ?bool
    {
        try {
            // Asked first, so an install that has not bound the report costs
            // a couple of queries and writes nothing to the notification log.
            // The fingerprint is left alone, so the first real send still
            // reports everything.
            if (!$this->notifications->reachesAnyone(NotificationService::TYPE_PLUGIN_HEALTH)) {
                return null;
            }

            $findings = $this->findings();

            if (!$force && !$this->shouldSend($findings, $now)) {
                return null;
            }

            $result = $this->notifications->sendPluginHealth($findings);

            if (!empty($result[NotificationService::CHANNEL_DISCORD]['sent'])
                || !empty($result[NotificationService::CHANNEL_SLACK]['success'])) {
                $this->recordSent($findings, $now);

                return true;
            }

            // Leaving the fingerprint alone means the next run tries again
            // rather than treating this as told.
            return false;
        } catch (\Throwable $e) {
            Log::warning('Mining Manager: the plugin health report could not be sent', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Any channel at all that broadcasts could leave by: an enabled webhook,
     * or the Slack webhook from Settings, Notifications.
     */
    protected function anyWayOut(): bool
    {
        if (WebhookConfiguration::enabled()->exists()) {
            return true;
        }

        return (bool) $this->settings->getSetting('notifications.slack_enabled', false)
            && (bool) $this->settings->getSetting('notifications.slack_webhook_url');
    }

    /** @param array<string, string> $types type => label */
    private function nameTypes(array $types): string
    {
        $named = array_slice(array_values($types), 0, self::NAMED_TYPES);
        $text = implode(', ', $named);

        if (count($types) > count($named)) {
            $text .= ', and ' . (count($types) - count($named)) . ' more';
        }

        return $text;
    }

    private function since($at): string
    {
        try {
            return Carbon::parse($at)->diffForHumans();
        } catch (\Throwable $e) {
            return 'recently';
        }
    }

    /**
     * An HTTP client's error can carry the URL it was posting to, and a
     * webhook URL is a credential: anyone holding it can post to the channel.
     */
    private function safeError(string $error): string
    {
        $error = preg_replace('~https?://\S+~i', '[webhook URL]', $error) ?? '';
        $error = trim(preg_replace('/\s+/', ' ', $error) ?? '');

        return mb_strlen($error) > 200 ? mb_substr($error, 0, 200) . '…' : $error;
    }
}

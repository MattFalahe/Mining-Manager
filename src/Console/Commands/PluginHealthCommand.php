<?php

namespace MiningManager\Console\Commands;

use Illuminate\Console\Command;
use MiningManager\Services\Notification\NotificationService;
use MiningManager\Services\Notification\PluginHealth;

/**
 * The Plugin Health report: alerts that reach nobody, alerts waiting on a
 * plugin that is not installed, and webhooks refusing messages.
 */
class PluginHealthCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'mining-manager:plugin-health
                            {--force : Send the report even when nothing has changed}
                            {--show : Print the findings here and send nothing}';

    /**
     * @var string
     */
    protected $description = 'Report alerts that reach nobody and webhooks that refuse messages to the webhooks bound to Plugin Health';

    public function handle(PluginHealth $health, NotificationService $notifications): int
    {
        if ($this->option('show')) {
            $findings = $health->findings();

            if ($findings === []) {
                $this->info('Nothing outstanding.');
            }

            foreach ($findings as $finding) {
                $this->line(sprintf('[%s] %s', strtoupper((string) ($finding['severity'] ?? '?')), (string) ($finding['title'] ?? '')));
                $this->line('    ' . (string) ($finding['detail'] ?? ''));
                if (!empty($finding['action'])) {
                    $this->line('    Where: ' . $finding['action']);
                }
            }

            if (!$notifications->reachesAnyone(NotificationService::TYPE_PLUGIN_HEALTH)) {
                $this->warn('No webhook takes the Plugin Health report, so this list is not sent anywhere. Bind one in Settings, Webhooks.');
            }

            return self::SUCCESS;
        }

        $sent = $health->run((bool) $this->option('force'));

        if ($sent === true) {
            $this->info('Plugin Health report sent.');
        } elseif ($sent === false) {
            $this->error('The Plugin Health report could not be delivered. It is tried again on the next run.');

            return self::FAILURE;
        } else {
            $this->info('Nothing sent: no webhook takes the report, or nothing has changed since the last one.');
        }

        return self::SUCCESS;
    }
}

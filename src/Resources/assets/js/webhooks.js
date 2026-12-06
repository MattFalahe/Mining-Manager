/**
 * Mining Manager - Webhook Management JavaScript
 *
 * Handles webhook configuration UI interactions
 */

// Current webhook being edited (null for new webhook)
let currentWebhookId = null;

/**
 * Open webhook modal for creating or editing
 */
function openWebhookModal(webhookId = null) {
    currentWebhookId = webhookId;

    // Reset form
    document.getElementById('webhook-form').reset();
    document.getElementById('webhook-id').value = '';

    // Update modal title
    const modalTitle = document.getElementById('webhook-modal-title');
    modalTitle.textContent = webhookId ? 'Edit Webhook' : 'Add Webhook';

    if (webhookId) {
        // Load webhook data
        loadWebhookData(webhookId);
    } else {
        // Show Discord settings by default for new webhooks
        updateWebhookTypeSettings('discord');
    }

    // AdminLTE's content wrapper traps a modal under its own backdrop, so it
    // moves to <body> first, taking the plugin's classes with it for its styles.
    $('#webhookModal').addClass('mining-manager-wrapper mining-dashboard').appendTo('body').modal('show');
}

/**
 * Load webhook data for editing
 */
function loadWebhookData(webhookId) {
    $.ajax({
        url: `/mining-manager/settings/webhooks/${webhookId}`,
        method: 'GET',
        success: function(response) {
            if (response.success) {
                const webhook = response.webhook;

                // Fill form fields
                document.getElementById('webhook-id').value = webhook.id;
                document.getElementById('webhook-name').value = webhook.name;
                document.getElementById('webhook-type').value = webhook.type;
                document.getElementById('webhook-url').value = webhook.webhook_url;

                // Assigned corporation (empty string = Global/NULL)
                const corpSelect = document.getElementById('webhook-corporation-id');
                if (corpSelect) {
                    corpSelect.value = webhook.corporation_id !== null && webhook.corporation_id !== undefined
                        ? String(webhook.corporation_id)
                        : '';
                }

                // Event checkboxes
                document.getElementById('notify-theft-detected').checked = webhook.notify_theft_detected;
                document.getElementById('notify-critical-theft').checked = webhook.notify_critical_theft;
                document.getElementById('notify-active-theft').checked = webhook.notify_active_theft;
                document.getElementById('notify-incident-resolved').checked = webhook.notify_incident_resolved;
                document.getElementById('notify-moon-arrival').checked = webhook.notify_moon_arrival;
                document.getElementById('notify-jackpot-detected').checked = webhook.notify_jackpot_detected;
                const unstableField = document.getElementById('notify-moon-chunk-unstable');
                if (unstableField) unstableField.checked = !!webhook.notify_moon_chunk_unstable;
                const startedField = document.getElementById('notify-extraction-started');
                if (startedField) startedField.checked = !!webhook.notify_extraction_started;
                const nextPlannedField = document.getElementById('notify-next-extraction-planned');
                if (nextPlannedField) nextPlannedField.checked = !!webhook.notify_next_extraction_planned;
                const mismatchField = document.getElementById('notify-schedule-mismatch');
                if (mismatchField) mismatchField.checked = !!webhook.notify_schedule_mismatch;
                const refineryGoneField = document.getElementById('notify-refinery-gone');
                if (refineryGoneField) refineryGoneField.checked = !!webhook.notify_refinery_gone;
                const extractionCancelledField = document.getElementById('notify-extraction-cancelled');
                if (extractionCancelledField) extractionCancelledField.checked = !!webhook.notify_extraction_cancelled;
                const moonNotRescheduledField = document.getElementById('notify-moon-not-rescheduled');
                if (moonNotRescheduledField) moonNotRescheduledField.checked = !!webhook.notify_moon_not_rescheduled;
                const scheduleNeedsFillingField = document.getElementById('notify-schedule-needs-filling');
                if (scheduleNeedsFillingField) scheduleNeedsFillingField.checked = !!webhook.notify_schedule_needs_filling;
                const metenoxCargoField = document.getElementById('notify-metenox-cargo-full');
                if (metenoxCargoField) metenoxCargoField.checked = !!webhook.notify_metenox_cargo_full;
                document.getElementById('notify-event-created').checked = webhook.notify_event_created;
                document.getElementById('notify-event-started').checked = webhook.notify_event_started;
                document.getElementById('notify-event-completed').checked = webhook.notify_event_completed;
                const eventReviewField = document.getElementById('notify-event-review');
                if (eventReviewField) eventReviewField.checked = !!webhook.notify_event_review;
                document.getElementById('notify-tax-generated').checked = webhook.notify_tax_generated;
                document.getElementById('notify-tax-announcement').checked = webhook.notify_tax_announcement;
                document.getElementById('notify-tax-reminder').checked = webhook.notify_tax_reminder;
                document.getElementById('notify-tax-invoice').checked = webhook.notify_tax_invoice;
                document.getElementById('notify-tax-overdue').checked = webhook.notify_tax_overdue;
                document.getElementById('notify-report-generated').checked = webhook.notify_report_generated;
                // These four are on the form but were never filled in here, so
                // opening a webhook to change anything showed them as off and
                // saving switched them off for real.
                const digestField = document.getElementById('notify-tax-outstanding-digest');
                if (digestField) digestField.checked = !!webhook.notify_tax_outstanding_digest;
                const providerField = document.getElementById('notify-price-provider');
                if (providerField) providerField.checked = !!webhook.notify_price_provider;
                const scanMissingField = document.getElementById('notify-moon-scan-missing');
                if (scanMissingField) scanMissingField.checked = !!webhook.notify_moon_scan_missing;
                const healthField = document.getElementById('notify-plugin-health');
                if (healthField) healthField.checked = !!webhook.notify_plugin_health;
                const atRiskField = document.getElementById('notify-extraction-at-risk');
                if (atRiskField) atRiskField.checked = !!webhook.notify_extraction_at_risk;
                const lostField = document.getElementById('notify-extraction-lost');
                if (lostField) lostField.checked = !!webhook.notify_extraction_lost;

                // Discord settings
                const discordUsernameField = document.getElementById('discord-username');
                if (webhook.discord_username && discordUsernameField) discordUsernameField.value = webhook.discord_username;

                // Slack settings
                const slackChannelField = document.getElementById('slack-channel');
                const slackUsernameField = document.getElementById('slack-username');
                if (webhook.slack_channel && slackChannelField) slackChannelField.value = webhook.slack_channel;
                if (webhook.slack_username && slackUsernameField) slackUsernameField.value = webhook.slack_username;

                // Custom settings
                const customPayloadField = document.getElementById('custom-payload-template');
                if (webhook.custom_payload_template && customPayloadField) customPayloadField.value = webhook.custom_payload_template;

                // Update visible settings based on type
                updateWebhookTypeSettings(webhook.type);
            }
        },
        error: function(xhr) {
            alert('Failed to load webhook data');
        }
    });
}

/**
 * Save webhook (create or update)
 */
function saveWebhook() {
    const webhookId = document.getElementById('webhook-id').value;
    const isUpdate = webhookId !== '';

    // Empty-string corp = Global (send as null). Converts to int otherwise.
    const corpSelectVal = document.getElementById('webhook-corporation-id')?.value || '';
    const corpForPayload = corpSelectVal === '' ? null : parseInt(corpSelectVal, 10);

    // Every switch on the form has to be listed here: the controller reads one
    // that is missing as off, so leaving it out switches it off on every save.
    const formData = {
        _token: $('meta[name="csrf-token"]').attr('content'),
        name: document.getElementById('webhook-name').value,
        type: document.getElementById('webhook-type').value,
        webhook_url: document.getElementById('webhook-url').value,
        corporation_id: corpForPayload,
        notify_theft_detected: document.getElementById('notify-theft-detected').checked ? 1 : 0,
        notify_critical_theft: document.getElementById('notify-critical-theft').checked ? 1 : 0,
        notify_active_theft: document.getElementById('notify-active-theft').checked ? 1 : 0,
        notify_incident_resolved: document.getElementById('notify-incident-resolved').checked ? 1 : 0,
        notify_moon_arrival: document.getElementById('notify-moon-arrival').checked ? 1 : 0,
        notify_jackpot_detected: document.getElementById('notify-jackpot-detected').checked ? 1 : 0,
        notify_moon_chunk_unstable: document.getElementById('notify-moon-chunk-unstable')?.checked ? 1 : 0,
        notify_extraction_started: document.getElementById('notify-extraction-started')?.checked ? 1 : 0,
        notify_next_extraction_planned: document.getElementById('notify-next-extraction-planned')?.checked ? 1 : 0,
        notify_schedule_mismatch: document.getElementById('notify-schedule-mismatch')?.checked ? 1 : 0,
        notify_refinery_gone: document.getElementById('notify-refinery-gone')?.checked ? 1 : 0,
        notify_extraction_cancelled: document.getElementById('notify-extraction-cancelled')?.checked ? 1 : 0,
        notify_moon_not_rescheduled: document.getElementById('notify-moon-not-rescheduled')?.checked ? 1 : 0,
        notify_schedule_needs_filling: document.getElementById('notify-schedule-needs-filling')?.checked ? 1 : 0,
        notify_tax_outstanding_digest: document.getElementById('notify-tax-outstanding-digest')?.checked ? 1 : 0,
        notify_price_provider: document.getElementById('notify-price-provider')?.checked ? 1 : 0,
        notify_moon_scan_missing: document.getElementById('notify-moon-scan-missing')?.checked ? 1 : 0,
        notify_plugin_health: document.getElementById('notify-plugin-health')?.checked ? 1 : 0,
        notify_extraction_at_risk: document.getElementById('notify-extraction-at-risk')?.checked ? 1 : 0,
        notify_extraction_lost: document.getElementById('notify-extraction-lost')?.checked ? 1 : 0,
        notify_metenox_cargo_full: document.getElementById('notify-metenox-cargo-full')?.checked ? 1 : 0,
        notify_event_created: document.getElementById('notify-event-created').checked ? 1 : 0,
        notify_event_started: document.getElementById('notify-event-started').checked ? 1 : 0,
        notify_event_completed: document.getElementById('notify-event-completed').checked ? 1 : 0,
        notify_event_review: document.getElementById('notify-event-review')?.checked ? 1 : 0,
        notify_tax_generated: document.getElementById('notify-tax-generated').checked ? 1 : 0,
        notify_tax_announcement: document.getElementById('notify-tax-announcement').checked ? 1 : 0,
        notify_tax_reminder: document.getElementById('notify-tax-reminder').checked ? 1 : 0,
        notify_tax_invoice: document.getElementById('notify-tax-invoice').checked ? 1 : 0,
        notify_tax_overdue: document.getElementById('notify-tax-overdue').checked ? 1 : 0,
        notify_report_generated: document.getElementById('notify-report-generated').checked ? 1 : 0,
        discord_username: document.getElementById('discord-username')?.value || null,
        slack_channel: document.getElementById('slack-channel')?.value || null,
        slack_username: document.getElementById('slack-username')?.value || null,
        custom_payload_template: document.getElementById('custom-payload-template')?.value || null,
    };

    const url = isUpdate
        ? `/mining-manager/settings/webhooks/${webhookId}`
        : '/mining-manager/settings/webhooks';

    const method = isUpdate ? 'PUT' : 'POST';

    $.ajax({
        url: url,
        method: method,
        data: formData,
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                $('#webhookModal').modal('hide');
                // Reload page to show updated webhooks list
                location.reload();
            } else {
                alert(response.message || 'Failed to save webhook');
            }
        },
        error: function(xhr) {
            if (xhr.status === 422) {
                // Validation errors
                const errors = xhr.responseJSON.errors;
                let errorMessage = 'Validation failed:\n';
                for (const field in errors) {
                    errorMessage += `- ${errors[field].join(', ')}\n`;
                }
                alert(errorMessage);
            } else {
                alert('Failed to save webhook');
            }
        }
    });
}

/**
 * Toggle webhook enabled/disabled status
 */
function toggleWebhookStatus(webhookId, isEnabled) {
    $.ajax({
        url: `/mining-manager/settings/webhooks/${webhookId}/toggle`,
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                // Update UI
                const toggle = document.querySelector(`#webhook-toggle-${webhookId}`);
                if (toggle) {
                    toggle.checked = response.is_enabled;
                }
                location.reload();
            }
        },
        error: function(xhr) {
            alert('Failed to toggle webhook status');

            // Revert toggle
            const toggle = document.querySelector(`#webhook-toggle-${webhookId}`);
            if (toggle) {
                toggle.checked = !toggle.checked;
            }
        }
    });
}

/**
 * Test webhook
 */
function testWebhook(webhookId) {
    const button = event.target.closest('button');
    const originalHtml = button.innerHTML;

    // Show loading state
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    $.ajax({
        url: `/mining-manager/settings/webhooks/${webhookId}/test`,
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                // Reload page to update health statistics
                location.reload();
            } else {
                alert(response.message || 'Test failed');
            }
        },
        error: function(xhr) {
            const message = xhr.responseJSON?.message || 'Failed to test webhook';
            alert(message);
        },
        complete: function() {
            // Restore button
            button.disabled = false;
            button.innerHTML = originalHtml;
        }
    });
}

/**
 * Edit webhook
 */
function editWebhook(webhookId) {
    openWebhookModal(webhookId);
}

/**
 * Delete webhook
 */
function deleteWebhook(webhookId) {
    if (!confirm('Are you sure you want to delete this webhook? This action cannot be undone.')) {
        return;
    }

    $.ajax({
        url: `/mining-manager/settings/webhooks/${webhookId}`,
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            if (response.success) {
                // Reload page to update statistics
                location.reload();
            }
        },
        error: function(xhr) {
            alert('Failed to delete webhook');
        }
    });
}

/**
 * Update webhook type-specific settings visibility
 */
function updateWebhookTypeSettings(type) {
    // Hide all type-specific settings
    document.getElementById('discord-settings').style.display = 'none';
    document.getElementById('slack-settings').style.display = 'none';
    document.getElementById('custom-settings').style.display = 'none';

    // Show relevant settings
    switch(type) {
        case 'discord':
            document.getElementById('discord-settings').style.display = 'block';
            document.getElementById('webhook-url-help').textContent = 'Go to Discord Server Settings → Integrations → Webhooks to get your webhook URL';
            break;
        case 'slack':
            document.getElementById('slack-settings').style.display = 'block';
            document.getElementById('webhook-url-help').textContent = 'Go to Slack App Settings → Incoming Webhooks to get your webhook URL';
            break;
        case 'custom':
            document.getElementById('custom-settings').style.display = 'block';
            document.getElementById('webhook-url-help').textContent = 'Enter your custom webhook endpoint URL';
            break;
    }
}

// ============================================================================
// Event Listeners
// ============================================================================

document.addEventListener('DOMContentLoaded', function() {

    // Webhook type change handler
    const webhookTypeSelect = document.getElementById('webhook-type');
    if (webhookTypeSelect) {
        webhookTypeSelect.addEventListener('change', function() {
            updateWebhookTypeSettings(this.value);
        });
    }

    // Webhook toggle handlers
    document.querySelectorAll('.webhook-toggle').forEach(function(toggle) {
        toggle.addEventListener('change', function() {
            const webhookId = this.dataset.webhookId;
            const isEnabled = this.checked;
            toggleWebhookStatus(webhookId, isEnabled);
        });
    });

    // Initialize tooltips
    $('[data-toggle="tooltip"]').tooltip();

});

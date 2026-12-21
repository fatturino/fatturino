<?php

return [
    'title' => 'OpenAPI-SDI-Konfiguration',
    'service_active' => 'Dienst aktiv',
    'service_inactive' => 'Dienst nicht aktiv',
    'readonly_title' => 'Nur Lesen',
    'readonly_description' => 'OpenAPI-Einstellungen können in dieser Umgebung nicht geändert werden.',

    'api_token' => 'API-Token',
    'api_token_hint' => 'Der von OpenAPI bereitgestellte Token',
    'sandbox_mode' => 'Sandbox-Modus',
    'sandbox_hint' => 'Aktivieren, um Testrechnungen zu senden',
    'sdi_code' => 'SDI-Code des Unternehmens',
    'sdi_code_hint' => 'Ihr Empfängercode (optional)',

    'check_connection' => 'Verbindung prüfen',
    'deactivate' => 'Dienst deaktivieren',
    'deactivate_confirm' => 'Möchten Sie den Dienst wirklich deaktivieren? Sie können die Parameter anschließend wieder ändern.',
    'activate' => 'Dienst aktivieren',

    'instructions_title' => 'Anleitung',
    'instructions_intro' => 'So erhalten Sie Ihren API-Token:',
    'instructions_step_2' => 'Melden Sie sich in der Entwicklerkonsole an',
    'instructions_step_3' => 'Erstellen Sie einen neuen API-Token mit Berechtigungen für die elektronische Rechnungsstellung',

    // Toast messages
    'saved' => 'OpenAPI-Einstellungen gespeichert.',
    'activated' => 'Dienst für elektronische Rechnungsstellung aktiviert.',
    'deactivated' => 'Dienst deaktiviert. Sie können die Parameter jetzt ändern.',
    'connection_ok' => 'Verbindung erfolgreich! Der Dienst ist aktiv.',
    'connection_ok_inactive' => 'Verbindung erfolgreich, aber der Dienst ist für diese Partita IVA nicht aktiv.',
    'connection_failed' => 'Verbindung fehlgeschlagen: :error',
    'readonly_error' => 'OpenAPI-Einstellungen können in dieser Umgebung nicht geändert werden.',
    'deactivate_first' => 'Deaktivieren Sie den Dienst, bevor Sie Parameter ändern.',
    'vat_missing' => 'Partita IVA nicht gesetzt. Bitte konfigurieren Sie zuerst die Firmendaten.',
    'email_missing' => 'Firmen-E-Mail nicht gesetzt. Bitte konfigurieren Sie zuerst die Firmendaten.',
    'registration_sent' => 'Registrierung gesendet. Prüfen Sie die Firmen-E-Mail, um die Aktivierung abzuschließen, und klicken Sie erneut auf „Dienst aktivieren“.',
    'registration_failed' => 'Registrierung fehlgeschlagen: :error',
    'status_check_failed' => 'Dienststatus kann nicht geprüft werden: :error',

    // Webhook / callback configuration
    'activate_first' => 'Aktivieren Sie den Dienst, bevor Sie Callbacks konfigurieren.',
    'callbacks_configured' => 'Webhooks konfiguriert. Sie erhalten Eingangsrechnungen und SDI-Benachrichtigungen.',
    'callbacks_failed' => 'Webhook-Konfiguration fehlgeschlagen: :error. Sie können es im Bereich Webhook erneut versuchen.',
    'tab_service' => 'Dienst',
    'tab_webhook' => 'Webhook',
    'webhook_title' => 'SDI-Webhooks',
    'webhook_active' => 'Webhooks aktiv',
    'webhook_events' => 'Konfigurierte Ereignisse',
    'webhook_not_configured' => 'Webhooks nicht konfiguriert',
    'webhook_reconfigure' => 'Webhooks neu konfigurieren',
    'webhook_url' => 'Webhook-URL (optional)',
    'webhook_url_hint' => 'Öffentliche URL für eingehende Webhooks (z. B. Cloudflare-Tunnel). Wenn leer, wird APP_URL verwendet.',

    'simulate_title' => 'Webhook-Simulation',
    'simulate_description' => 'Senden Sie ein simuliertes Ereignis über die OpenAPI-Sandbox, um den Webhook-Empfang zu testen.',
    'simulate_type' => 'Ereignistyp',
    'simulate_send' => 'Simulieren',
    'simulate_success' => 'Simulation „:type“ gesendet. Prüfen Sie die Logs auf den Empfang.',
    'simulate_failed' => 'Simulation fehlgeschlagen: :error',
    'simulate_sandbox_only' => 'Simulation ist nur im Sandbox-Modus verfügbar.',
];
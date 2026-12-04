<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Cloud tenancy
    |--------------------------------------------------------------------------
    |
    | Self-hosted is the default deployment mode. The tenancy package is only
    | registered when this explicit flag is enabled, so self-hosted processes
    | never require or attempt to connect to a central database.
    |
    */
    'enabled' => env('FATTURINO_CLOUD', false),

    /*
    |--------------------------------------------------------------------------
    | Customer billing portal (paywall CTA)
    |--------------------------------------------------------------------------
    |
    | Absolute URL of the Cloud panel billing page shown when entitlement
    | blocks access. Override per environment when the portal host differs.
    |
    */
    'billing_url' => env('FATTURINO_CLOUD_BILLING_URL', 'https://fatturino.it/billing'),

    /*
    |--------------------------------------------------------------------------
    | Public marketing site
    |--------------------------------------------------------------------------
    |
    | Browser visits to an unknown Cloud host (including the Ploi base site)
    | redirect here instead of failing tenant identification.
    |
    */
    'public_url' => env('FATTURINO_CLOUD_PUBLIC_URL', 'https://fatturino.it'),

    /*
    |--------------------------------------------------------------------------
    | Billing entitlement (written into Stancl tenant data by fatturino-cloud)
    |--------------------------------------------------------------------------
    */
    'billing' => [
        'status' => null,
        'access_until' => null,
    ],
];

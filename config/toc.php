<?php

return [
    /*
     * Email addresses used by automated workflow notifications.
     * Override per-environment via .env.
     */
    'accounts_email' => env('TOC_ACCOUNTS_EMAIL', 'accounts@tripleonecare.nz'),
    'manager_email' => env('TOC_MANAGER_EMAIL', 'manager@tripleonecare.nz'),
    'warehouse_email' => env('TOC_WAREHOUSE_EMAIL', 'warehouse@tripleonecare.nz'),
];

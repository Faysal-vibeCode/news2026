<?php

return [
    'queue_connection' => env('AUTOMATION_QUEUE_CONNECTION', 'sync'),
    'allow_test_publication' => false,
    'retention_policy_approved' => false,
    'destructive_retention_enabled' => false,
];

<?php

return [
    'price_valid_hours' => 3,
    'due_soon_minutes' => 60,
    'display_unit' => 'rial',
    'sms_enabled' => false,
    'sms_test_mode' => true,
    'sms_test_numbers' => '',
    'sms_daily_cap' => 100,
    'public_base_url' => env('APP_URL', 'http://localhost'),
    'reminder_enabled' => false,
    'reminder_after_hours' => 24,
];

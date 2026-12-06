<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Shipment Lifecycle Statuses & Allowed State Transitions
    |--------------------------------------------------------------------------
    */
    'statuses' => [
        'CREATED',
        'BOOKED',
        'PICKED_UP',
        'IN_TRANSIT',
        'DELIVERED',
    ],

    'transitions' => [
        'CREATED' => ['BOOKED'],
        'BOOKED' => ['PICKED_UP'],
        'PICKED_UP' => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED'],
        'DELIVERED' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Deterministic ETA & Delay Rules (Configurable per Group Scenario)
    |--------------------------------------------------------------------------
    | - 0–low_max_hours: LOW
    | - >low_max_hours–medium_max_hours: MEDIUM
    | - >medium_max_hours: HIGH
    */
    'delay_thresholds' => [
        'low_max_hours' => (int) env('CARGOTRACE_DELAY_LOW_HOURS', 6),
        'medium_max_hours' => (int) env('CARGOTRACE_DELAY_MEDIUM_HOURS', 24),
        'group_sla_hours' => (int) env('CARGOTRACE_GROUP_SLA_HOURS', 12),
    ],

    /*
    |--------------------------------------------------------------------------
    | Exception Classification Rules
    |--------------------------------------------------------------------------
    */
    'exception_types' => [
        'CUSTOMS_HOLD',
        'WEATHER_DELAY',
        'PORT_CONGESTION',
        'DAMAGED',
        'MISROUTED',
        'DOCUMENTATION_ISSUE',
    ],

    'exception_severities' => [
        'LOW',
        'MEDIUM',
        'HIGH',
    ],

    'exception_statuses' => [
        'OPEN',
        'INVESTIGATING',
        'RESOLVED',
    ],
];

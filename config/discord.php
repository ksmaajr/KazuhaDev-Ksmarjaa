<?php

$publicOrderActivation = rtrim((string) env('APP_URL'), '/') === 'https://ros.kazuhadev.com';

return [
    'review_channel_id' => '1577234881304461394',
    'public_orders' => [
        'channel_id' => env('DISCORD_PUBLIC_ORDER_CHANNEL_ID', $publicOrderActivation ? '1577683030338703551' : null),
        'since' => env('DISCORD_PUBLIC_ORDER_SINCE', $publicOrderActivation ? '2026-12-02 13:49:07' : null),
    ],
    'operations_since' => env('DISCORD_OPERATIONS_SINCE'),
    'operations_channels' => [
        'license-events' => ['1577234927349538886', 'licenses'],
        'activation-events' => ['1577234929635303546', 'licenses'],
        'renewal-events' => ['1577234931640176731', 'licenses'],
        'hwid-events' => ['1577234934165143612', 'licenses'],
        'license-alerts' => ['1577234936354705469', 'licenses'],
        'product-events' => ['1577234920508620800', 'finance'],
        'finance-reports' => ['1577234918436769853', 'finance'],
        'order-events' => ['1577234915353956444', 'finance'],
        'admin-activity' => ['1577234980533178408', 'administration'],
    ],
    'customer_role_sync' => env('DISCORD_CUSTOMER_ROLE_SYNC', true),
    'auto_approve_members' => env('DISCORD_AUTO_APPROVE_MEMBERS', true),
    'verified_customer_role_id' => env('DISCORD_VERIFIED_CUSTOMER_ROLE_ID', '1577234319204819036'),
    'member_panel' => [
        'channel_id' => env('DISCORD_MEMBER_DASHBOARD_CHANNEL_ID', '1577234850438447207'),
        'message_id' => env('DISCORD_MEMBER_DASHBOARD_MESSAGE_ID', '1577235029132578848'),
    ],
    'guild_id' => env('DISCORD_GUILD_ID', '1577225730750812190'),
    'application_id' => env('DISCORD_APPLICATION_ID', '1577228766676254771'),
    'token' => env('DISCORD_BOT_TOKEN'),
    'channels' => [
        'production' => env('DISCORD_PRODUCTION_CHANNEL_ID', '1577234913168461825'),
        'sandbox' => env('DISCORD_SANDBOX_CHANNEL_ID', '1577234922681139272'),
    ],
    'community_role_id' => env('DISCORD_COMMUNITY_ROLE_ID', '1577234314842734642'),
    'oauth_client_secret' => env('DISCORD_OAUTH_CLIENT_SECRET'),
    'tickets' => [
        'category_id' => env('DISCORD_SUPPORT_CATEGORY_ID', '1577234885134000168'),
        'operations_channel_id' => env('DISCORD_SUPPORT_OPERATIONS_CHANNEL_ID', '1577234973612712087'),
        'staff_roles' => ['1577234340805476364', '1577234338926436472', '1577234330516987934', '1577234326268022915'],
    ],
    'staff_roles' => [
        'system' => ['1577234335025602701', '1577234332614139934', '1577234336883671185'],
        'moderation' => ['1577234328465707148', '1577234340805476364', '1577234338926436472', '1577234330516987934'],
        'finance' => ['1577234340805476364', '1577234338926436472', '1577234324443504815'],
        'administration' => ['1577234340805476364', '1577234338926436472'],
        'licenses' => ['1577234340805476364', '1577234338926436472', '1577234330516987934', '1577234326268022915', '1577234336883671185'],
    ],
    'public_key' => env('DISCORD_INTERACTIONS_PUBLIC_KEY'),
];

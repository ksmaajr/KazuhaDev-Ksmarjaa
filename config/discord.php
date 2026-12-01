<?php

return [
    'customer_role_sync' => env('DISCORD_CUSTOMER_ROLE_SYNC', false),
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
        'staff_roles' => ['1577234340805476364', '1577234338926436472', '1577234330516987934', '1577234326268022915'],
    ],
    'staff_roles' => [
        'finance' => ['1577234340805476364', '1577234338926436472', '1577234324443504815'],
        'licenses' => ['1577234340805476364', '1577234338926436472', '1577234330516987934', '1577234326268022915', '1577234336883671185'],
    ],
    'public_key' => env('DISCORD_INTERACTIONS_PUBLIC_KEY'),
];

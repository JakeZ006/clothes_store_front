<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin IP Allowlist
    |--------------------------------------------------------------------------
    |
    | Only requests from these addresses can see or use the admin pages
    | (analytics and adding products). Set ADMIN_ALLOWED_IPS in .env as a
    | comma-separated list; single addresses and CIDR ranges both work,
    | e.g. "127.0.0.1,::1,192.168.1.0/24". Left empty, nobody is allowed.
    |
    */

    'allowed_ips' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ADMIN_ALLOWED_IPS', '')),
    ))),

];

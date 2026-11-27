<?php

$rawProxies = trim((string) env(
    'TRUSTED_PROXIES',
    '127.0.0.1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16'
));

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Reverse Proxies
    |--------------------------------------------------------------------------
    |
    | IP addresses or CIDR ranges allowed to forward TLS/host headers
    | (X-Forwarded-Proto, X-Forwarded-For, X-Forwarded-Host). Use '*' only
    | when all direct traffic is firewalled behind a trusted load balancer.
    |
    */
    'proxies' => $rawProxies === '*'
        ? '*'
        : array_values(array_filter(array_map('trim', explode(',', $rawProxies)))),
];

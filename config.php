<?php
// Settings. Edit these for your server.
return [
    'csv'   => __DIR__ . '/IP2LOCATION-LITE-DB1.IPV6.CSV',
    'index' => __DIR__ . '/cache/ip-index.bin',
    'data'  => __DIR__ . '/data.json',
    'flags' => __DIR__ . '/cache/flags',

    // Proxies you run or trust, as single IPs or CIDR ranges.
    // Empty means forwarding headers are ignored.
    'trusted_proxies' => [],
    // Header your proxy sets. Cloudflare: 'HTTP_CF_CONNECTING_IP'.
    'proxy_header' => 'HTTP_X_FORWARDED_FOR',

    // Allows tracker.php?testip=...&key=...  Empty string disables it.
    'test_key' => '',
];

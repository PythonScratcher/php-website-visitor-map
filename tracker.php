<?php
require __DIR__ . '/lib.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, max-age=0');

function respond(int $status, array $body): never {
    http_response_code($status);
    echo json_encode($body);
    exit;
}

$cfg = config();
$ip = client_ip($_SERVER, $cfg['trusted_proxies'], $cfg['proxy_header']);

// Test override, only when a key has been set.
$testip = $_GET['testip'] ?? null;
$key = $_GET['key'] ?? null;
if ($cfg['test_key'] !== '' && is_string($testip) && is_string($key) && hash_equals($cfg['test_key'], $key)) {
    $ip = is_public_ip($testip) ? $testip : null;
}

if ($ip === null) respond(200, ['ok' => false, 'error' => 'no valid public IP']);
if (!ensure_index($cfg['csv'], $cfg['index'])) respond(500, ['ok' => false, 'error' => 'IP database unavailable']);

$cc = country_from_ip($ip, $cfg['index']);
$total = record_visit($cfg['data'], $cc);
if ($total === null) respond(500, ['ok' => false, 'error' => 'failed to save data.json']);

respond(200, ['ok' => true, 'ip' => $ip, 'country' => $cc, 'total' => $total]);

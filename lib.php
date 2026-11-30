<?php
const RECORD = 34; // 16 bytes start, 16 bytes end, 2 bytes country code

function config(): array {
    static $c;
    return $c ??= require __DIR__ . '/config.php';
}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------- Client IP ----------
function is_public_ip(string $ip): bool {
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

function ip_in_range(string $ip, string $range): bool {
    [$net, $bits] = array_pad(explode('/', $range, 2), 2, null);
    $a = @inet_pton($ip);
    $b = @inet_pton($net);
    if ($a === false || $b === false || strlen($a) !== strlen($b)) return false;
    $max = strlen($a) * 8;
    if ($bits !== null && !ctype_digit($bits)) return false;
    $bits = $bits === null ? $max : (int)$bits;
    if ($bits > $max) return false;
    $bytes = intdiv($bits, 8);
    if (substr($a, 0, $bytes) !== substr($b, 0, $bytes)) return false;
    $rest = $bits % 8;
    if ($rest === 0) return true;
    $mask = (0xff << (8 - $rest)) & 0xff;
    return (ord($a[$bytes]) & $mask) === (ord($b[$bytes]) & $mask);
}

function is_trusted(string $ip, array $ranges): bool {
    foreach ($ranges as $r) {
        if (ip_in_range($ip, $r)) return true;
    }
    return false;
}

function client_ip(array $server, array $trusted, string $header): ?string {
    $ip = $server['REMOTE_ADDR'] ?? '';
    if (is_trusted($ip, $trusted) && !empty($server[$header])) {
        // Read right to left: only the entries added by trusted proxies can be believed.
        foreach (array_reverse(explode(',', $server[$header])) as $hop) {
            $hop = trim($hop);
            if (!filter_var($hop, FILTER_VALIDATE_IP)) break;
            $ip = $hop;
            if (!is_trusted($hop, $trusted)) break;
        }
    }
    return is_public_ip($ip) ? $ip : null;
}

// ---------- Country lookup ----------
function ip_to_bin16(string $ip): ?string {
    $bin = @inet_pton($ip);
    if ($bin === false) return null;
    return strlen($bin) === 4 ? str_repeat("\x00", 10) . "\xff\xff" . $bin : $bin;
}

// Decimal string to 16 bytes, without needing GMP or BCMath.
function dec_to_bin16(string $dec): string {
    $bytes = array_fill(0, 16, 0);
    for ($i = 0, $len = strlen($dec); $i < $len; $i++) {
        $carry = (int)$dec[$i];
        for ($j = 15; $j >= 0; $j--) {
            $v = $bytes[$j] * 10 + $carry;
            $bytes[$j] = $v & 0xff;
            $carry = $v >> 8;
        }
    }
    return pack('C*', ...$bytes);
}

// Turns the CSV into a sorted binary file once, and again whenever the CSV changes.
function ensure_index(string $csv, string $index): bool {
    clearstatcache();
    if (is_file($index) && (!is_file($csv) || filemtime($index) >= filemtime($csv))) return true;
    if (!is_readable($csv)) return false;
    if (!is_dir(dirname($index)) && !@mkdir(dirname($index), 0775, true) && !is_dir(dirname($index))) return false;
    $lock = @fopen("$index.lock", 'c');
    if (!$lock || !flock($lock, LOCK_EX)) return false;
    clearstatcache();
    if (!is_file($index) || filemtime($index) < filemtime($csv)) {
        @set_time_limit(300);
        $in = fopen($csv, 'r');
        $tmp = "$index.tmp";
        $out = fopen($tmp, 'w');
        while (($row = fgetcsv($in, null, ',', '"', '')) !== false) {
            if (count($row) < 3 || !preg_match('/^[A-Z]{2}$/', $row[2])) continue;
            if (!ctype_digit($row[0]) || !ctype_digit($row[1])) continue;
            fwrite($out, dec_to_bin16($row[0]) . dec_to_bin16($row[1]) . $row[2]);
        }
        fclose($in);
        fclose($out);
        rename($tmp, $index);
    }
    flock($lock, LOCK_UN);
    fclose($lock);
    return true;
}

function country_from_ip(string $ip, string $index): string {
    $needle = ip_to_bin16($ip);
    $fh = $needle === null ? false : @fopen($index, 'r');
    if (!$fh) return 'ZZ';
    $lo = 0;
    $hi = intdiv(fstat($fh)['size'], RECORD) - 1;
    $found = 'ZZ';
    while ($lo <= $hi) {
        $mid = intdiv($lo + $hi, 2);
        fseek($fh, $mid * RECORD);
        $rec = fread($fh, RECORD);
        if (strcmp($needle, substr($rec, 0, 16)) < 0) $hi = $mid - 1;
        elseif (strcmp($needle, substr($rec, 16, 16)) > 0) $lo = $mid + 1;
        else { $found = substr($rec, 32, 2); break; }
    }
    fclose($fh);
    return $found;
}

// ---------- Visit counts ----------
function load_data(string $file): array {
    $j = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
    $counts = [];
    foreach ((is_array($j) ? ($j['countries'] ?? []) : []) as $code => $n) {
        if (preg_match('/^[A-Z]{2}$/', (string)$code) && (int)$n > 0) $counts[$code] = (int)$n;
    }
    arsort($counts);
    return ['countries' => $counts, 'last_updated' => $j['last_updated'] ?? null];
}

// Locked read, change and write, so simultaneous visits are all counted.
// Returns the new count for the country, or null on failure.
function record_visit(string $file, string $cc): ?int {
    $lock = @fopen("$file.lock", 'c');
    if (!$lock || !flock($lock, LOCK_EX)) return null;
    $result = null;
    $data = ['countries' => []];
    if (is_file($file) && filesize($file) > 0) {
        $data = json_decode((string)file_get_contents($file), true);
    }
    // Never overwrite a file we could not understand.
    if (is_array($data)) {
        $data['countries'][$cc] = (int)($data['countries'][$cc] ?? 0) + 1;
        $data['last_updated'] = gmdate('c');
        $tmp = "$file.tmp";
        if (file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT)) !== false && rename($tmp, $file)) {
            $result = $data['countries'][$cc];
        }
    }
    flock($lock, LOCK_UN);
    fclose($lock);
    return $result;
}

// ---------- Country names and positions ----------
function countries(): array {
    $list = [];
    $fh = fopen(__DIR__ . '/countries.csv', 'r');
    fgetcsv($fh, null, ',', '"', '');
    while (($r = fgetcsv($fh, null, ',', '"', '')) !== false) {
        if (count($r) < 4 || !preg_match('/^[A-Z]{2}$/', $r[3])) continue;
        $list[$r[3]] = ['name' => $r[2], 'lat' => (float)$r[1], 'lon' => (float)$r[0]];
    }
    fclose($fh);
    // Fill gaps from centroids.json ([lat, lon] per code).
    foreach (json_decode((string)file_get_contents(__DIR__ . '/centroids.json'), true) ?: [] as $code => $p) {
        $list[$code] ??= ['name' => country_name($code), 'lat' => $p[0], 'lon' => $p[1]];
    }
    return $list;
}

function country_name(string $code): string {
    if ($code === 'ZZ') return 'Unknown';
    if (class_exists('Locale')) return Locale::getDisplayRegion("-$code", 'en');
    return $code;
}

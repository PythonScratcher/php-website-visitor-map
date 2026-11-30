<?php
// Returns the PNG bytes of a flag, cached on disk. Failures are retried after an hour.
function flag_png(string $code, string $dir): string {
    $file = "$dir/" . strtolower($code) . '.png';
    if (is_file($file) && (filesize($file) > 0 || time() - filemtime($file) < 3600)) {
        return (string)file_get_contents($file);
    }
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $ctx = stream_context_create(['http' => ['timeout' => 3]]);
    $png = (string)@file_get_contents('https://flagcdn.com/w40/' . strtolower($code) . '.png', false, $ctx);
    @file_put_contents($file, $png, LOCK_EX);
    return $png;
}

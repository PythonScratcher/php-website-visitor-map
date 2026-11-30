<?php
// 400x200 widget: satellite world map with a flag for every visited country.
require __DIR__ . '/lib.php';
require __DIR__ . '/flag.php';
require __DIR__ . '/basemap.php';

$cfg = config();
$counts = load_data($cfg['data'])['countries'];
unset($counts['ZZ']);
$places = countries();
$max = $counts ? max($counts) : 1;
$map = basemap_jpg(dirname($cfg['flags']) . '/bluemarble.jpg');

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: no-cache, max-age=0');
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="200" viewBox="0 0 400 200" role="img" aria-label="Visitor map">
  <rect width="400" height="200" fill="#0b2447"/>
<?php if ($map !== ''): ?>
  <image width="400" height="200" href="data:image/jpeg;base64,<?= base64_encode($map) ?>"/>
<?php endif; ?>
<?php
// Smallest first, so the busiest countries are drawn on top.
foreach (array_reverse($counts, true) as $code => $n):
    if (!isset($places[$code])) continue;
    $png = flag_png($code, $cfg['flags']);
    if ($png === '') continue;
    $w = 11 + 7 * sqrt($n / $max);
    $h = $w * 2 / 3;
    $x = max(0, min(400 - $w, ($places[$code]['lon'] + 180) / 360 * 400 - $w / 2));
    $y = max(0, min(200 - $h, (90 - $places[$code]['lat']) / 180 * 200 - $h / 2));
?>
  <image x="<?= round($x, 1) ?>" y="<?= round($y, 1) ?>" width="<?= round($w, 1) ?>" height="<?= round($h, 1) ?>" href="data:image/png;base64,<?= base64_encode($png) ?>"><title><?= e($places[$code]['name']) ?></title></image>
<?php endforeach; ?>
  <rect x="8" y="150" width="78" height="24" rx="6" fill="#0b1120" fill-opacity="0.8"/>
  <text x="47" y="167" font-family="system-ui, -apple-system, Segoe UI, Roboto, sans-serif" font-size="14" font-weight="700" fill="#ffffff" text-anchor="middle">Visitors</text>
</svg>

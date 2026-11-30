<?php
require __DIR__ . '/lib.php';
require __DIR__ . '/flag.php';
require __DIR__ . '/basemap.php';

$cfg = config();
$counts = load_data($cfg['data'])['countries'];
$total = array_sum($counts);
unset($counts['ZZ']);
$top = array_slice($counts, 0, 10, true);
$names = countries();
$max = $top ? max($top) : 1;

$width = 480;
$rows = max(1, (int)ceil(count($top) / 2));
$mapTop = 68;
$mapHeight = 240;
$listTop = $mapTop + $mapHeight + 12;
$height = $listTop + $rows * 40 + 8;
$map = basemap_jpg(dirname($cfg['flags']) . '/bluemarble.jpg');

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: no-cache, max-age=0');
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<svg xmlns="http://www.w3.org/2000/svg" width="<?= $width ?>" height="<?= $height ?>" viewBox="0 0 <?= $width ?> <?= $height ?>" role="img" aria-label="Visitor stats">
  <style>text { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; }</style>
  <rect x="0.5" y="0.5" width="<?= $width - 1 ?>" height="<?= $height - 1 ?>" rx="14" fill="#111827" stroke="#273449"/>
  <text x="20" y="34" font-size="17" font-weight="700" fill="#f8fafc">Top visitor countries</text>
  <text x="20" y="54" font-size="12" fill="#94a3b8"><?= count($counts) ?> countries and territories</text>
  <text x="460" y="38" font-size="24" font-weight="700" fill="#5eead4" text-anchor="end"><?= number_format($total) ?></text>
  <text x="460" y="54" font-size="12" fill="#94a3b8" text-anchor="end">total visits</text>
  <rect x="1" y="<?= $mapTop ?>" width="<?= $width - 2 ?>" height="<?= $mapHeight ?>" fill="#0b2447"/>
<?php if ($map !== ''): ?>
  <image x="0" y="<?= $mapTop ?>" width="<?= $width ?>" height="<?= $mapHeight ?>" href="data:image/jpeg;base64,<?= base64_encode($map) ?>"/>
<?php endif; ?>
<?php foreach (array_reverse($top, true) as $code => $n):
    $png = flag_png($code, $cfg['flags']);
    if ($png === '' || !isset($names[$code])) continue;
    $w = 16 + 12 * sqrt($n / $max);
    $x = ($names[$code]['lon'] + 180) / 360 * $width - $w / 2;
    $y = $mapTop + (90 - $names[$code]['lat']) / 180 * $mapHeight - $w / 3;
?>
  <image x="<?= round($x, 1) ?>" y="<?= round($y, 1) ?>" width="<?= round($w, 1) ?>" height="<?= round($w * 2 / 3, 1) ?>" href="data:image/png;base64,<?= base64_encode($png) ?>"/>
<?php endforeach; ?>
  <text x="474" y="<?= $mapTop + $mapHeight - 6 ?>" font-size="9" fill="#0f172a" text-anchor="end">Imagery: NASA GIBS</text>
<?php if (!$top): ?>
  <text x="240" y="<?= $listTop + 24 ?>" font-size="13" fill="#94a3b8" text-anchor="middle">No visits yet</text>
<?php endif; ?>
<?php $i = 0; foreach ($top as $code => $n):
    $x = 20 + ($i % 2) * 228;
    $y = $listTop + intdiv($i, 2) * 40;
    $png = flag_png($code, $cfg['flags']);
    $name = $names[$code]['name'] ?? country_name($code);
    if (mb_strlen($name) > 18) $name = mb_substr($name, 0, 17) . '…';
    $i++;
?>
  <g transform="translate(<?= $x ?> <?= $y ?>)">
<?php if ($png !== ''): ?>
    <image x="0" y="5" width="30" height="21" href="data:image/png;base64,<?= base64_encode($png) ?>"/>
<?php else: ?>
    <rect x="0" y="5" width="30" height="21" rx="3" fill="#334155"/>
<?php endif; ?>
    <text x="40" y="16" font-size="12" fill="#e2e8f0"><?= e($name) ?></text>
    <text x="212" y="16" font-size="12" font-weight="700" fill="#e2e8f0" text-anchor="end"><?= number_format($n) ?></text>
    <rect x="40" y="23" width="172" height="4" rx="2" fill="#273449"/>
    <rect x="40" y="23" width="<?= max(4, round(172 * $n / $max)) ?>" height="4" rx="2" fill="#5eead4"/>
  </g>
<?php endforeach; ?>
</svg>

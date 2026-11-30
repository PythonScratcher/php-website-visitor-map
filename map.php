<?php
require __DIR__ . '/lib.php';

$data = load_data(config()['data']);
$counts = $data['countries'];
$all = countries();
$total = array_sum($counts);
$unknown = $counts['ZZ'] ?? 0;
unset($counts['ZZ']);

$visited = [];
foreach ($counts as $code => $n) {
    $info = $all[$code] ?? ['name' => country_name($code), 'lat' => null, 'lon' => null];
    $visited[$code] = $info + ['count' => $n];
}
$missing = array_diff_key($all, $counts);
uasort($missing, fn($a, $b) => strcasecmp($a['name'], $b['name']));
$max = $counts ? max($counts) : 1;
$flag = fn(string $c) => 'https://flagcdn.com/w40/' . strtolower($c) . '.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Visitor Map</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app">
  <aside class="sidebar">
    <div class="head">
      <h1>Visitor Map</h1>
      <div class="tiles">
        <div class="tile"><b><?= number_format($total) ?></b><span>total visits<?= $unknown ? ' (' . number_format($unknown) . ' unknown)' : '' ?></span></div>
        <div class="tile"><b><?= count($visited) ?> / <?= count($all + $visited) ?></b><span>countries visited</span></div>
      </div>
      <div class="tabs" role="tablist">
        <button role="tab" aria-selected="true" data-list="visited">Visited</button>
        <button role="tab" aria-selected="false" data-list="missing">Missing (<?= count($missing) ?>)</button>
      </div>
      <input type="search" id="search" placeholder="Search by name or code" aria-label="Search countries">
    </div>
    <div class="lists">
      <ul id="visited">
<?php foreach ($visited as $code => $c): ?>
        <li data-q="<?= e(mb_strtolower($c['name'] . ' ' . $code)) ?>">
          <button type="button" class="row" data-code="<?= $code ?>">
            <img src="<?= $flag($code) ?>" alt="" loading="lazy">
            <span><?= e($c['name']) ?></span><span class="count"><?= number_format($c['count']) ?></span>
            <span class="bar"><i style="width:<?= round(100 * $c['count'] / $max, 1) ?>%"></i></span>
          </button>
        </li>
<?php endforeach; ?>
      </ul>
      <ul id="missing" class="missing" hidden>
<?php foreach ($missing as $code => $c): ?>
        <li data-q="<?= e(mb_strtolower($c['name'] . ' ' . $code)) ?>">
          <div class="row"><img src="<?= $flag($code) ?>" alt="" loading="lazy"><span><?= e($c['name']) ?></span><span><?= $code ?></span></div>
        </li>
<?php endforeach; ?>
      </ul>
      <p class="empty" id="empty" hidden></p>
    </div>
    <footer>
      This site includes IP2Location LITE data available from <a href="https://lite.ip2location.com">lite.ip2location.com</a>.
    </footer>
  </aside>
  <main id="map"></main>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const countries = <?= json_encode((object)$visited, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const max = <?= (int)$max ?>;

const map = L.map('map', { worldCopyJump: true, minZoom: 1, zoomControl: false }).setView([15, 10], 2);
L.control.zoom({ position: 'topright' }).addTo(map);
const esri = 'https://server.arcgisonline.com/ArcGIS/rest/services/';
L.tileLayer(esri + 'World_Imagery/MapServer/tile/{z}/{y}/{x}', {
  attribution: 'Imagery &copy; Esri, Maxar, Earthstar Geographics, and the GIS User Community', maxZoom: 18
}).addTo(map);
L.tileLayer(esri + 'Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', { maxZoom: 18 }).addTo(map);

const markers = {};
for (const [code, c] of Object.entries(countries)) {
  if (c.lat === null) continue;
  const width = Math.round(28 + 24 * Math.sqrt(c.count / max));
  const icon = L.divIcon({
    className: 'flag-pin',
    html: `<img src="https://flagcdn.com/w80/${code.toLowerCase()}.png" alt="" style="width:${width}px">`,
    iconSize: [0, 0],
    popupAnchor: [0, -Math.round(width / 3)]
  });
  const popup = document.createElement('div');
  popup.append(Object.assign(document.createElement('b'), { textContent: c.name }),
    document.createElement('br'), `${c.count.toLocaleString('en')} visit${c.count === 1 ? '' : 's'}`);
  markers[code] = L.marker([c.lat, c.lon], { icon, title: c.name, zIndexOffset: c.count }).addTo(map).bindPopup(popup);
}

const search = document.getElementById('search');
const empty = document.getElementById('empty');
const tabs = document.querySelectorAll('[role="tab"]');
let current = 'visited';

function filter() {
  const q = search.value.trim().toLowerCase();
  let shown = 0;
  for (const li of document.querySelectorAll(`#${current} li`)) {
    li.hidden = !li.dataset.q.includes(q);
    if (!li.hidden) shown++;
  }
  empty.hidden = shown > 0;
  empty.textContent = q ? 'No matching countries.' : (current === 'visited' ? 'No visits yet.' : 'Nothing missing!');
}
search.addEventListener('input', filter);
for (const tab of tabs) {
  tab.addEventListener('click', () => {
    current = tab.dataset.list;
    for (const t of tabs) t.setAttribute('aria-selected', t === tab);
    document.getElementById('visited').hidden = current !== 'visited';
    document.getElementById('missing').hidden = current !== 'missing';
    filter();
  });
}
document.getElementById('visited').addEventListener('click', e => {
  const marker = markers[e.target.closest('[data-code]')?.dataset.code];
  if (!marker) return;
  map.setView(marker.getLatLng(), 4);
  marker.openPopup();
});
filter();
</script>
</body>
</html>

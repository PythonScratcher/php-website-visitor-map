# PHP Visitor Map Tracker

A small PHP visitor tracker that counts visits by country and shows them on a satellite map. Works with IPv4 and IPv6, with no database server.

## Map page (`map.php`)

![Satellite map with country flags and a sidebar of visit counts](docs/map.jpg)

## Widget (`stats.php`)

<img src="docs/widget.jpg" alt="400x200 satellite widget with flags and a Visitors label" width="400">

*Screenshots use made-up demo data.*

## Features

* Full flag markers on satellite imagery, larger for busier countries
* Sidebar with visit counts, search, and visited and missing lists
* Phone-friendly layout
* 400x200 SVG widget you can embed as an image
* Fast IP lookups from a generated binary index
* Safe counting when several visits arrive at once
* Private and reserved IP addresses are ignored

## Requirements

* PHP 8.1 or newer with `mbstring` (`intl` is optional)
* A project folder PHP can write to
* Outbound web access from the server, to fetch flags and the widget's map image

## Setup

1. Upload the files, including `IP2LOCATION-LITE-DB1.IPV6.CSV` (IP2Location LITE DB1, IPv6 CSV).
2. Adjust `config.php` if you need to (see below).
3. Block public access to the data files. `.htaccess` does this on Apache. On nginx or Caddy, add rules for `data.json`, `config.php`, `*.csv`, `*.lock`, `*.tmp` and `cache/*.bin`.

The first tracked visit builds `cache/ip-index.bin`, which can take several seconds.

### Upgrading from an older version

`data.json` is no longer tracked in git. **Back it up before you pull**, then restore it if the pull removes it. Settings have moved from `tracker.php` to `config.php`.

## Usage

Count a visit by adding this to your pages:

```html
<img src="tracker.php" style="display:none" alt="">
```

Embed the widget:

```html
<a href="map.php">
  <img src="stats.php" alt="Visitor map" width="400" height="200">
</a>
```

Counts are visits (page loads), not unique visitors.

## Configuration (`config.php`)

| Setting | Purpose |
| --- | --- |
| `trusted_proxies` | IPs or CIDR ranges of proxies you trust. Empty ignores forwarding headers. |
| `proxy_header` | Header your proxy sets, as a PHP `$_SERVER` key. For Cloudflare use `HTTP_CF_CONNECTING_IP`. |
| `test_key` | Enables the test override. Empty (the default) disables it. |

```php
'trusted_proxies' => ['127.0.0.1'],
'proxy_header'    => 'HTTP_X_FORWARDED_FOR',
```

With a test key set, you can fake a visit:

```
tracker.php?testip=8.8.8.8&key=YOUR_KEY
```

This adds to your real counts.

## Country positions

`countries.csv` (`longitude,latitude,COUNTRY,ISO,COUNTRYAFF,AFF_ISO`) gives names and marker positions, using ISO 3166-1 alpha-2 codes. `centroids.json` fills any gaps.

## Data and imagery credits

* This site or product includes IP2Location LITE data available from https://lite.ip2location.com.
* Map page: Esri World Imagery. Check Esri's terms of use for your site.
* Widget: NASA Blue Marble imagery from NASA GIBS.
* Flags: flagcdn.com. Map library: Leaflet.

These have their own terms. The license below covers only the code.

## License

MIT License. Free to use, modify, and embed.

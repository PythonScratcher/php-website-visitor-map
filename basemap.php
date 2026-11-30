<?php
// NASA Blue Marble world image for the stats card, fetched once and cached.
function basemap_jpg(string $file): string {
    if (is_file($file) && (filesize($file) > 0 || time() - filemtime($file) < 3600)) {
        return (string)file_get_contents($file);
    }
    if (!is_dir(dirname($file))) @mkdir(dirname($file), 0775, true);
    $url = 'https://gibs.earthdata.nasa.gov/wms/epsg4326/best/wms.cgi?SERVICE=WMS&REQUEST=GetMap&VERSION=1.1.1'
         . '&LAYERS=BlueMarble_ShadedRelief_Bathymetry&STYLES=&SRS=EPSG:4326&BBOX=-180,-90,180,90'
         . '&WIDTH=960&HEIGHT=480&FORMAT=image/jpeg';
    $jpg = (string)@file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8]]));
    if (substr($jpg, 0, 2) !== "\xff\xd8") $jpg = '';
    @file_put_contents($file, $jpg, LOCK_EX);
    return $jpg;
}

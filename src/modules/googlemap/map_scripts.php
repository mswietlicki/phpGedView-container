<?php
/**
 * Script tags for the map pages: Leaflet, and gmaps-leaflet.js, which provides the
 * part of Google's Maps API that the pages' own scripts use, on OpenStreetMap.
 *
 * phpGedView: Genealogy Viewer
 * This program is free software; you can redistribute it and/or modify it under the
 * terms of the GNU General Public License version 2 or later. See GPL.txt.
 *
 * @package PhpGedView
 * @subpackage Googlemaps
 */

if (!defined('PGV_PHPGEDVIEW')) {
	header('HTTP/1.0 403 Forbidden');
	exit;
}

if (!function_exists('pgv_map_scripts')) {
	function pgv_map_scripts() {
		$dir = 'modules/googlemap/';
		$v = @filemtime(PGV_ROOT.$dir.'gmaps-leaflet.js');
		return '<script src="'.$dir.'leaflet/leaflet.js?v=1.9.4" type="text/javascript"></script>'."\n"
			.'<script src="'.$dir.'gmaps-leaflet.js?v='.$v.'" type="text/javascript"></script>'."\n";
	}
}

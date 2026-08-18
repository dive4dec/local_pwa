<?php
/**
 * Web app manifest endpoint for the PWA.
 *
 * Served directly by nginx at <wwwroot>/local/pwa/manifest.php. Because the
 * content is dynamic (site name, absolute URLs for a subpath install), it is
 * generated in PHP rather than being a static JSON file.
 *
 * @package    local_pwa
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Web-served plugin file: bootstrap via the site config loader.
require_once(__DIR__ . '/../../config.php');

// Respect the master switch (enabled by default until explicitly disabled).
// get_config() in this build returns false for an unset setting, so default here.
$enabled = get_config('local_pwa', 'enabled');
// Disabled ONLY if explicitly set to 0. Unset or malformed values keep the
// manifest public so bad data can't hide the install prompt.
if ($enabled === 0 || $enabled === '0') {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'pwa_disabled']);
    die;
}

// Resolve the absolute site root (handles subpath installs like /edb).
$base = rtrim($CFG->wwwroot, '/');

// App name: admin override, else the site name.
$appname = get_config('local_pwa', 'appname');
if ($appname === false || $appname === '') {
    $appname = get_site()->shortname;
}
$shortname = mb_substr($appname, 0, 12);

$themecolor = get_config('local_pwa', 'themecolor');
if ($themecolor === false || $themecolor === '') {
    $themecolor = '#00205b'; // CityU blue.
}

// Absolute icon URLs (must be absolute in a manifest).
$icon192    = "$base/local/pwa/icon-192.png";
$icon512    = "$base/local/pwa/icon-512.png";
$iconMask   = "$base/local/pwa/icon-512-maskable.png";

$manifest = [
    'id'            => $base . '/',
    'name'          => (string)$appname,
    'short_name'    => (string)$shortname,
    'start_url'     => $base . '/',
    'scope'         => $base . '/',
    'display'       => 'standalone',
    'orientation'   => 'any',
    'background_color' => '#ffffff',
    'theme_color'   => (string)$themecolor,
    'icons'         => [
        [
            'src'   => $icon192,
            'sizes' => '192x192',
            'type'  => 'image/png',
        ],
        [
            'src'   => $icon512,
            'sizes' => '512x512',
            'type'  => 'image/png',
        ],
        [
            'src'   => $iconMask,
            'sizes' => '512x512',
            'type'  => 'image/png',
            'purpose' => 'maskable any',
        ],
    ],
];

header('Content-Type: application/manifest+json; charset=utf-8');
// The manifest is safe to cache briefly; revalidated on each install prompt.
header('Cache-Control: no-cache');
echo json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

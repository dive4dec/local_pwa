<?php
/**
 * PWA icon endpoint for local_pwa.
 *
 * Served directly by nginx at <wwwroot>/local/pwa/logo.php. It streams a PWA
 * icon at a fixed size (192 or 512 px), sourced from the site logo uploaded
 * under Site administration → Appearance → Logos and styles → "Compact site
 * logo" (setting core_admin/logocompact). When no logo is uploaded (or the
 * "Use the site logo" switch is off, or the file is not a GD-readable image
 * such as SVG), the bundled plugin icons are streamed instead, so this URL
 * NEVER 404s for a valid request.
 *
 * Query parameters:
 *   size     192 | 512   (default 192; maskable must be 512)
 *   maskable 1          request the maskable variant (logo composited on a
 *                        full-bleed background, content inside the 80% safe
 *                        zone, per the PWA icon spec)
 *
 * The site logo is reused for the manifest icons AND for the <link rel=icon>
 * / apple-touch-icon tags injected into page heads (see classes/hook_listener.php).
 *
 * @package    local_pwa
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Web-served plugin file: bootstrap via the site config loader.
require_once(__DIR__ . '/../../config.php');

// Master switch — same semantics as manifest.php (off ONLY if explicitly 0).
$enabled = get_config('local_pwa', 'enabled');
if ($enabled === 0 || $enabled === '0') {
    http_response_code(404);
    header('Content-Type: text/plain');
    echo 'pwa_disabled';
    die;
}

require_once($CFG->libdir . '/filelib.php');

$size = (int)($_GET['size'] ?? 192);
if (!in_array($size, [192, 512], true)) {
    $size = 192;
}
$maskable = !empty($_GET['maskable']);
if ($maskable) {
    $size = 512; // Maskable icons are only defined for 512 here.
}

/**
 * [r, g, b] from a #rrggbb hex string (with or without the #).
 *
 * @param string $hex
 * @return array
 */
function pwa_rgb_from_hex(string $hex): array {
    $hex = ltrim(trim($hex), '#');
    if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
        return [255, 255, 255];
    }
    return [(int)hexdec(substr($hex, 0, 2)), (int)hexdec(substr($hex, 2, 2)), (int)hexdec(substr($hex, 4, 2))];
}

/**
 * Load the uploaded compact site logo as a GD image, or null if none.
 *
 * The cmid is stored under component 'core_admin', name 'logocompact'
 * (verified against the live Moodle 5.2 admin_setting_configstoredfile
 * definition in admin/settings/appearance.php). The copied file lives in
 * component 'core', filearea 'logocompact', context system, filepath '/'.
 *
 * @return \GdImage|null
 */
function pwa_load_sitelogo() {
    $cmid = get_config('core_admin', 'logocompact');
    if ($cmid === false || $cmid === '' || (int)$cmid <= 0) {
        return null;
    }
    $file = get_file_storage()->get_file_by_id((int)$cmid);
    if (!$file) {
        return null;
    }
    // get_content() on a dummy/missing file returns ''; imagecreatefromstring
    // then returns false, so this path is safe without an is_dummy() check
    // (not available on stored_file in Moodle 5.2).
    $img = @imagecreatefromstring($file->get_content());
    if ($img === false) {
        // Not a GD-readable image (e.g. SVG) — fall back to bundled icons.
        return null;
    }
    return $img;
}

/**
 * Load one of the bundled plugin icons.
 *
 * @param string $name
 * @return \GdImage
 */
function pwa_load_bundled(string $name): \GdImage {
    $path = __DIR__ . '/' . $name;
    if (!is_file($path) || !is_readable($path)) {
        http_response_code(404);
        header('Content-Type: text/plain');
        echo 'bundled icon missing: ' . htmlspecialchars($name);
        die;
    }
    $img = @imagecreatefromstring(file_get_contents($path));
    if ($img === false) {
        http_response_code(500);
        header('Content-Type: text/plain');
        echo 'bundled icon unreadable';
        die;
    }
    return $img;
}

/**
 * Fit a source image into a square canvas of $size px, aspect-preserving and
 * centred.
 *
 * @param \GdImage $img source
 * @param int $size canvas edge in px
 * @param float $pad fraction of the canvas reserved around the content on
 *                   each side (0.10 keeps content inside the 80% maskable
 *                   safe zone)
 * @param array|null $bgcolor [r,g,b] background, or null for transparent
 * @return \GdImage
 */
function pwa_fit(\GdImage $img, int $size, float $pad = 0.0, ?array $bgcolor = null): \GdImage {
    $canvas = imagecreatetruecolor($size, $size);
    imagesavealpha($canvas, true);
    if ($bgcolor === null) {
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefill($canvas, 0, 0, $transparent);
    } else {
        $color = imagecolorallocate($canvas, $bgcolor[0], $bgcolor[1], $bgcolor[2]);
        imagefill($canvas, 0, 0, $color);
    }
    $w = imagesx($img);
    $h = imagesy($img);
    $max = $size * (1.0 - 2.0 * $pad);
    $scale = min($max / $w, $max / $h);
    $nw = max(1, (int)round($w * $scale));
    $nh = max(1, (int)round($h * $scale));
    $x = (int)round(($size - $nw) / 2);
    $y = (int)round(($size - $nh) / 2);
    imagecopyresampled($canvas, $img, $x, $y, 0, 0, $nw, $nh, $w, $h);
    return $canvas;
}

/**
 * Send a GD image as a PNG response.
 *
 * @param \GdImage $img
 * @return void
 */
function pwa_send_png(\GdImage $img): void {
    header('Content-Type: image/png');
    // Logos rarely change and the SW does not cache this path; keep it
    // revalidated to stay honest without aggressive caching.
    header('Cache-Control: no-cache');
    imagepng($img);
    imagedestroy($img);
    die;
}

// The "Use the site logo" switch (on by default; off forces bundled icons).
$usesitelogo = get_config('local_pwa', 'sitelogo');
$usesitelogo = !($usesitelogo === 0 || $usesitelogo === '0');

if ($usesitelogo) {
    $sitelogo = pwa_load_sitelogo();
    if ($sitelogo !== null) {
        if ($maskable) {
            // Full-bleed background in the app theme color (or white), logo
            // contained in the central 80% safe zone.
            $themecolor = get_config('local_pwa', 'themecolor');
            $bg = ($themecolor !== false && $themecolor !== '' &&
                preg_match('/^#[0-9a-fA-F]{6}$/', trim((string)$themecolor)))
                ? trim((string)$themecolor) : '#ffffff';
            pwa_send_png(pwa_fit($sitelogo, $size, 0.10, pwa_rgb_from_hex($bg)));
        }
        pwa_send_png(pwa_fit($sitelogo, $size));
    }
}

// Fallback: bundled icons (already at their native sizes).
if ($maskable) {
    pwa_send_png(pwa_load_bundled('icon-512-maskable.png'));
}
pwa_send_png(pwa_load_bundled($size === 192 ? 'icon-192.png' : 'icon-512.png'));

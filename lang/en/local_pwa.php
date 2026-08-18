<?php
/**
 * Language strings.
 *
 * @package    local_pwa
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'PWA (mobile app shell)';

$string['setting_enabled'] = 'Enable PWA';
$string['setting_enabled_desc'] = 'Inject the web app manifest and mobile meta tags so the site can be installed as a PWA on Android/iOS home screens.';

$string['setting_appname'] = 'App name override';
$string['setting_appname_desc'] = 'Name shown under the home-screen icon. Leave blank to use the site name.';

$string['setting_swenabled'] = 'Enable service worker (offline caching)';
$string['setting_swenabled_desc'] = 'Register a service worker that caches Moodle\'s static assets (CSS/JS/images) for faster loads on poor connections. Page content and login always load from the network. Recommended for Android.';

$string['setting_themecolor'] = 'Theme color';
$string['setting_themecolor_desc'] = 'Hex color for the app status bar and splash (e.g. #00205b). Leave blank for CityU blue.';

$string['setting_sitelogo'] = 'Use the site logo as the app icon';
$string['setting_sitelogo_desc'] = 'Use the "Compact site logo" uploaded under Site administration → Appearance → Logos and styles as the PWA icon, tab icon and iOS home-screen icon. The logo is resized (and, for the maskable app icon, contained in the 80% safe zone) automatically. If no logo is uploaded, it is not a readable image, or this switch is off, the built-in plugin icons are used instead. (The wide "Site logo" banner and the small "Favicon" are not used for the app icon because they are not square.)';

<?php
/**
 * Hook listeners.
 *
 * @package    local_pwa
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_pwa;

/**
 * Injects PWA head markup into standard HTML pages.
 */
class hook_listener {

    /**
     * Add the PWA head HTML (manifest link, meta tags, SW registration).
     *
     * Invoked for every standard HTML page via the core output hook
     * before_standard_head_html_generation. The hook is 'output' tagged, so it
     * only fires during standard HTML rendering — never for AJAX/webservice/
     * JSON requests — which keeps non-HTML responses intact.
     *
     * @param \core\hook\output\before_standard_head_html_generation $hook
     */
    public static function head_html(\core\hook\output\before_standard_head_html_generation $hook): void {
        global $CFG;

        // Master switch (enabled by default until an admin explicitly disables it).
        // Note: get_config() in this build takes only ($plugin, $name) and returns
        // false when the setting is unset — so apply the default explicitly.
        // Master switch: disabled ONLY if explicitly set to 0. An unset value
        // (false) or any other/malformed value keeps the PWA enabled, so bad
        // stored data can never silently remove the install prompt.
        $enabled = get_config('local_pwa', 'enabled');
        if ($enabled === 0 || $enabled === '0') {
            return;
        }

        // App name: admin override, else the site name.
        $appname = get_config('local_pwa', 'appname');
        if ($appname === false || $appname === '') {
            $appname = get_site()->shortname;
        }
        $appname = htmlspecialchars((string)$appname, ENT_QUOTES, 'UTF-8');

        $themecolor = get_config('local_pwa', 'themecolor');
        if ($themecolor === false || $themecolor === '') {
            $themecolor = '#00205b'; // CityU blue.
        }
        $themecolor = htmlspecialchars((string)$themecolor, ENT_QUOTES, 'UTF-8');

        // Site-root absolute path prefix (e.g. "/edb" for a subpath install,
        // "" for a domain-root install). Relative URLs like "./sw.js" would
        // resolve wrongly on sub-pages (e.g. /edb/course/view.php), so we always
        // use paths anchored to the site root.
        $basepath = (string) (parse_url($CFG->wwwroot, PHP_URL_PATH) ?: '');

        // Only register the service worker when its caching is enabled (on by
        // default) AND the page supports it (secure context, guarded in JS).
        // Service-worker caching: enabled unless explicitly set to 0 (a
        // malformed/unset value stays on, so the SW is not silently dropped).
        $swenabled = get_config('local_pwa', 'swenabled');
        $swenabled = !($swenabled === 0 || $swenabled === '0');

        $manifesturl = $basepath . '/local/pwa/manifest.php';
        // Browser tab + iOS home-screen icons also track the site logo via
        // the same logo.php endpoint (falls back to the bundled icons).
        $iconurl     = $basepath . '/local/pwa/logo.php?size=192';
        $swurl       = $basepath . '/sw.js';

        $html = '<meta name="theme-color" content="' . $themecolor . '">' . "\n";
        $html .= '<meta name="mobile-web-app-capable" content="yes">' . "\n";
        $html .= '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
        $html .= '<meta name="apple-mobile-web-app-status-bar-style" content="default">' . "\n";
        $html .= '<meta name="apple-mobile-web-app-title" content="' . $appname . '">' . "\n";
        $html .= '<link rel="manifest" href="' . $manifesturl . '">' . "\n";
        $html .= '<link rel="icon" type="image/png" sizes="192x192" href="' . $iconurl . '">' . "\n";
        $html .= '<link rel="apple-touch-icon" href="' . $iconurl . '">' . "\n";
        if ($swenabled) {
            $html .= '<script>(function(){' . "\n"
                . 'if(!("serviceWorker" in navigator))return;' . "\n"
                . 'if(!window.isSecureContext)return;' . "\n"
                . "var p='" . $swurl . "';" . "\n"
                . "window.addEventListener('load',function(){" . "\n"
                . "navigator.serviceWorker.register(p).catch(function(){});" . "\n"
                . '});' . "\n"
                . '})();</script>' . "\n";
        }

        $hook->add_html($html);
    }
}

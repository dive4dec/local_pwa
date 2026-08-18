<?php
/**
 * Library functions for local_pwa.
 *
 * This is a zero-DB plugin: all runtime behavior is provided by the
 * before_standard_head_html_generation hook listener, the manifest.php
 * endpoint, and the static service worker (sw.js). No other PHP entry
 * points are needed.
 *
 * @package    local_pwa
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Local plugin upgrade hook (no-op; kept for version bumps).
 *
 * @param int $fromversion the version we are upgrading from.
 * @return bool success.
 */
function local_pwa_upgrade($fromversion) {
    return true;
}

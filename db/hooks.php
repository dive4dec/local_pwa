<?php
/**
 * Hook listener callbacks.
 *
 * @package    local_pwa
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Inject the PWA head markup (manifest link, meta tags, service-worker
// registration) into every standard HTML page's <head>. This hook is
// tagged 'output' and only fires for standard HTML rendering — it does NOT
// run for AJAX / webservice / JSON endpoints, so non-HTML responses are safe.
$callbacks = [
    [
        'hook' => \core\hook\output\before_standard_head_html_generation::class,
        'callback' => \local_pwa\hook_listener::class . '::head_html',
        'filename' => '', // Class callback (no function in a file).
    ],
];

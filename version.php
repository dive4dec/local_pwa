<?php
/**
 * Plugin version info.
 *
 * @package    local_pwa
 * @copyright  2026
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component   = 'local_pwa';
$plugin->release     = '0.1.0';
$plugin->version     = 2026081800;
$plugin->requires    = 2023111300; // Moodle 4.3+ (modern output hooks API)
$plugin->maturity    = MATURITY_BETA;
$plugin->supported   = [4, 5];

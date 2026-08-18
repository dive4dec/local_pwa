<?php
// Admin settings for local_pwa.
// Attached under the standard 'localplugins' category (see local_adminer).
defined('MOODLE_INTERNAL') || die();

if (has_capability('moodle/site:config', context_system::instance())) {
    $settings = new admin_settingpage(
        'local_pwa_settings',
        get_string('pluginname', 'local_pwa'),
        'moodle/site:config'
    );

    $settings->add(new admin_setting_configcheckbox(
        'local_pwa/enabled',
        get_string('setting_enabled', 'local_pwa'),
        get_string('setting_enabled_desc', 'local_pwa'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'local_pwa/appname',
        get_string('setting_appname', 'local_pwa'),
        get_string('setting_appname_desc', 'local_pwa'),
        '',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_pwa/swenabled',
        get_string('setting_swenabled', 'local_pwa'),
        get_string('setting_swenabled_desc', 'local_pwa'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'local_pwa/themecolor',
        get_string('setting_themecolor', 'local_pwa'),
        get_string('setting_themecolor_desc', 'local_pwa'),
        '',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_pwa/sitelogo',
        get_string('setting_sitelogo', 'local_pwa'),
        get_string('setting_sitelogo_desc', 'local_pwa'),
        1
    ));

    $ADMIN->add('localplugins', $settings);
}

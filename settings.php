<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Theme settings - Mytheme
 *
 * @package   theme_mytheme
 * @copyright 2024 Your Name
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings = new theme_mytheme_admin_settingspage_tabs('themesettingmytheme', get_string('configtitle', 'theme_mytheme'));

    // =========================================================================
    // General Settings Tab
    // =========================================================================
    $page = new admin_settingpage('theme_mytheme_general', get_string('generalsettings', 'theme_mytheme'));

    // Logo Settings Heading.
    $page->add(new admin_setting_heading(
        'theme_mytheme/logoheading',
        get_string('logo', 'admin'),
        ''
    ));

    // Logo.
    $name = 'theme_mytheme/logo';
    $title = get_string('logo', 'admin');
    $description = get_string('logodesc', 'theme_mytheme');
    $setting = new admin_setting_configstoredfile($name, $title, $description, 'logo', 0,
        array('maxfiles' => 1, 'accepted_types' => array('.jpg', '.png', '.svg')));
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Favicon.
    $name = 'theme_mytheme/favicon';
    $title = get_string('favicon', 'theme_mytheme');
    $description = get_string('favicondesc', 'theme_mytheme');
    $setting = new admin_setting_configstoredfile($name, $title, $description, 'favicon', 0,
        array('maxfiles' => 1, 'accepted_types' => array('.ico', '.png')));
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $settings->add($page);

    // =========================================================================
    // Colors Tab
    // =========================================================================
    $page = new admin_settingpage('theme_mytheme_colors', get_string('colors', 'theme_mytheme'));

    // Colors Heading.
    $page->add(new admin_setting_heading(
        'theme_mytheme/colorsheading',
        get_string('colorscheme', 'theme_mytheme'),
        get_string('colorschemedesc', 'theme_mytheme')
    ));

    // Primary Color.
    $name = 'theme_mytheme/primarycolor';
    $title = get_string('primarycolor', 'theme_mytheme');
    $description = get_string('primarycolordesc', 'theme_mytheme');
    $default = '#4f7df3';
    $setting = new admin_setting_configcolourpicker($name, $title, $description, $default);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Secondary Color.
    $name = 'theme_mytheme/secondarycolor';
    $title = get_string('secondarycolor', 'theme_mytheme');
    $description = get_string('secondarycolordesc', 'theme_mytheme');
    $default = '#6b7280';
    $setting = new admin_setting_configcolourpicker($name, $title, $description, $default);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Success Color.
    $name = 'theme_mytheme/successcolor';
    $title = get_string('successcolor', 'theme_mytheme');
    $description = get_string('successcolordesc', 'theme_mytheme');
    $default = '#10b981';
    $setting = new admin_setting_configcolourpicker($name, $title, $description, $default);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Warning Color.
    $name = 'theme_mytheme/warningcolor';
    $title = get_string('warningcolor', 'theme_mytheme');
    $description = get_string('warningcolordesc', 'theme_mytheme');
    $default = '#f59e0b';
    $setting = new admin_setting_configcolourpicker($name, $title, $description, $default);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Danger Color.
    $name = 'theme_mytheme/dangercolor';
    $title = get_string('dangercolor', 'theme_mytheme');
    $description = get_string('dangercolordesc', 'theme_mytheme');
    $default = '#ef4444';
    $setting = new admin_setting_configcolourpicker($name, $title, $description, $default);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $settings->add($page);

    // =========================================================================
    // Images Tab
    // =========================================================================
    $page = new admin_settingpage('theme_mytheme_images', get_string('images', 'theme_mytheme'));

    // Background Image.
    $name = 'theme_mytheme/backgroundimage';
    $title = get_string('backgroundimage', 'theme_mytheme');
    $description = get_string('backgroundimage_desc', 'theme_mytheme');
    $setting = new admin_setting_configstoredfile($name, $title, $description, 'backgroundimage');
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Login Background Image.
    $name = 'theme_mytheme/loginbackgroundimage';
    $title = get_string('loginbackgroundimage', 'theme_mytheme');
    $description = get_string('loginbackgroundimage_desc', 'theme_mytheme');
    $setting = new admin_setting_configstoredfile($name, $title, $description, 'loginbackgroundimage');
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $settings->add($page);

    // =========================================================================
    // Layout Tab
    // =========================================================================
    $page = new admin_settingpage('theme_mytheme_layout', get_string('layout', 'theme_mytheme'));

    // Preset.
    $name = 'theme_mytheme/preset';
    $title = get_string('preset', 'theme_mytheme');
    $description = get_string('preset_desc', 'theme_mytheme');
    $default = 'default.scss';

    $context = context_system::instance();
    $fs = get_file_storage();
    $files = $fs->get_area_files($context->id, 'theme_mytheme', 'preset', 0, 'itemid, filepath, filename', false);

    $choices = [];
    foreach ($files as $file) {
        $choices[$file->get_filename()] = $file->get_filename();
    }
    $choices['default.scss'] = 'default.scss';
    $choices['plain.scss'] = 'plain.scss';

    $setting = new admin_setting_configthemepreset($name, $title, $description, $default, $choices, 'mytheme');
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Preset files setting.
    $name = 'theme_mytheme/presetfiles';
    $title = get_string('presetfiles', 'theme_mytheme');
    $description = get_string('presetfiles_desc', 'theme_mytheme');
    $setting = new admin_setting_configstoredfile($name, $title, $description, 'preset', 0,
        array('maxfiles' => 20, 'accepted_types' => array('.scss')));
    $page->add($setting);

    // Unaddable blocks.
    $default = 'navigation,settings,course_list';
    $setting = new admin_setting_configtext('theme_mytheme/unaddableblocks',
        get_string('unaddableblocks', 'theme_mytheme'), get_string('unaddableblocks_desc', 'theme_mytheme'), $default, PARAM_TEXT);
    $page->add($setting);

    // Show footer.
    $name = 'theme_mytheme/showfooter';
    $title = get_string('showfooter', 'theme_mytheme');
    $description = get_string('showfooterdesc', 'theme_mytheme');
    $default = true;
    $setting = new admin_setting_configcheckbox($name, $title, $description, $default);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $settings->add($page);

    // =========================================================================
    // Advanced Tab
    // =========================================================================
    $page = new admin_settingpage('theme_mytheme_advanced', get_string('advancedsettings', 'theme_mytheme'));

    // Raw SCSS to include before the content.
    $setting = new admin_setting_scsscode('theme_mytheme/scsspre',
        get_string('rawscsspre', 'theme_mytheme'), get_string('rawscsspre_desc', 'theme_mytheme'), '', PARAM_RAW);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    // Raw SCSS to include after the content.
    $setting = new admin_setting_scsscode('theme_mytheme/scss',
        get_string('rawscss', 'theme_mytheme'), get_string('rawscss_desc', 'theme_mytheme'), '', PARAM_RAW);
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $settings->add($page);
}

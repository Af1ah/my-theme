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
 * Theme functions — Boost child theme.
 *
 * @package    theme_mytheme
 * @copyright  2024 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Returns the main SCSS content.
 * Uses Boost's preset as the base; mytheme custom SCSS is appended via extrascsscallback.
 * Boost's scss/ directory is automatically in the import path because it is a parent theme.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_mytheme_get_main_scss_content($theme) {
    global $CFG;

    $filename = !empty($theme->settings->preset) ? $theme->settings->preset : null;
    $fs = get_file_storage();
    $context = context_system::instance();

    if ($filename == 'plain.scss') {
        return file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/plain.scss');
    }

    // Custom preset uploaded via settings.
    if ($filename && ($presetfile = $fs->get_file($context->id, 'theme_mytheme', 'preset', 0, '/', $filename))) {
        return $presetfile->get_content();
    }

    // Default: use Boost's default preset.
    return file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
}

/**
 * Inject additional SCSS (appended after the main compiled SCSS).
 *
 * @param theme_config $theme
 * @return string
 */
function theme_mytheme_get_extra_scss($theme) {
    $content = '';

    // Login page background image.
    $loginbackgroundimageurl = $theme->setting_file_url('loginbackgroundimage', 'loginbackgroundimage');
    $backgroundposition = '';
    $isdefaultloginimage = empty($loginbackgroundimageurl);
    if ($isdefaultloginimage) {
        $loginbackgroundimageurl = $theme->image_url('login_background', 'theme');
        $backgroundposition = 'background-position: center;';
    }
    $content .= 'body.pagelayout-login #page .login-layout-left { ';
    $content .= "background-image: url('$loginbackgroundimageurl'); ";
    $content .= "background-size: cover; {$backgroundposition} position: relative;";
    $content .= ' }';

    if ($isdefaultloginimage) {
        $ailabel = preg_replace('/[\r\n]+/', ' ', get_string('aigeneratedimage', 'theme_mytheme'));
        $content .= 'body.pagelayout-login #page .login-layout-left::after {';
        $content .= " content: '" . addcslashes($ailabel, "'\\") . "';";
        $content .= ' position: absolute; bottom: 1rem; right: 1rem;';
        $content .= ' color: #ffffff; font-size: 0.8rem;';
        $content .= ' text-shadow: 0 1px 2px rgba(0,0,0,0.5); pointer-events: none;';
        $content .= ' }';
    }

    // Site-wide background image.
    $imageurl = $theme->setting_file_url('backgroundimage', 'backgroundimage');
    if (!empty($imageurl)) {
        $content .= '@media (min-width: 768px) { body { ';
        $content .= "background-image: url('$imageurl'); background-size: cover;";
        $content .= ' } }';
    }

    // Append mytheme custom SCSS (found via mytheme/scss import path).
    $content .= "\n@import 'mytheme';\n";

    return !empty($theme->settings->scss) ? "{$theme->settings->scss}\n{$content}" : $content;
}

/**
 * Get SCSS variables to prepend before everything else.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_mytheme_get_pre_scss($theme) {
    $scss = '';

    // Map theme settings to Bootstrap + mytheme SCSS variables.
    $colormap = [
        'brandcolor'     => ['primary', 'mytheme-primary'],
        'primarycolor'   => ['primary', 'mytheme-primary'],
        'secondarycolor' => ['secondary', 'mytheme-secondary'],
        'successcolor'   => ['success', 'mytheme-success'],
        'warningcolor'   => ['warning', 'mytheme-warning'],
        'dangercolor'    => ['danger', 'mytheme-danger'],
    ];

    foreach ($colormap as $configkey => $vars) {
        $value = isset($theme->settings->{$configkey}) ? $theme->settings->{$configkey} : null;
        if (!empty($value)) {
            foreach ((array)$vars as $var) {
                $scss .= '$' . $var . ': ' . $value . ";\n";
            }
        }
    }

    if (defined('BEHAT_SITE_RUNNING')) {
        $scss .= "\$behatsite: true;\n";
    }

    if (!empty($theme->settings->scsspre)) {
        $scss .= $theme->settings->scsspre;
    }

    return $scss;
}

/**
 * Precompiled CSS fallback (used when SCSS compilation fails).
 *
 * @return string
 */
function theme_mytheme_get_precompiled_css() {
    global $CFG;
    return file_get_contents($CFG->dirroot . '/theme/mytheme/style/moodle.css');
}

/**
 * Serves theme setting files (logos, images, presets).
 */
function theme_mytheme_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    $validareas = ['logo', 'backgroundimage', 'loginbackgroundimage', 'favicon', 'preset'];
    if ($context->contextlevel == CONTEXT_SYSTEM && in_array($filearea, $validareas)) {
        $theme = theme_config::load('mytheme');
        if (!array_key_exists('cacheability', $options)) {
            $options['cacheability'] = 'public';
        }
        return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
    }
    send_file_not_found();
}

/**
 * User preferences managed by this theme.
 *
 * @return array[]
 */
function theme_mytheme_user_preferences(): array {
    return [
        'drawer-open-block' => [
            'type' => PARAM_BOOL,
            'null' => NULL_NOT_ALLOWED,
            'default' => false,
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
        'drawer-open-index' => [
            'type' => PARAM_BOOL,
            'null' => NULL_NOT_ALLOWED,
            'default' => true,
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
    ];
}

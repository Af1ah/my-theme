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
 * Language file for theme_mytheme.
 *
 * @package   theme_mytheme
 * @copyright 2024 Your Name
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// General.
$string['pluginname'] = 'Mytheme';
$string['configtitle'] = 'Mytheme';
$string['choosereadme'] = 'Mytheme is a modern, clean theme featuring claymorphism and subtle glassmorphism effects. Designed for colleges and educational institutions with a focus on usability and professional appearance.';

// Settings tabs.
$string['generalsettings'] = 'General settings';
$string['advancedsettings'] = 'Advanced settings';
$string['colors'] = 'Colors';
$string['images'] = 'Images';
$string['layout'] = 'Layout';

// Logo settings.
$string['logodesc'] = 'Upload your logo. Recommended size: 200x50px. Supports JPG, PNG, or SVG.';
$string['favicon'] = 'Favicon';
$string['favicondesc'] = 'Upload a favicon for browser tabs. Must be .ico or .png format.';

// Color settings.
$string['colorscheme'] = 'Color scheme';
$string['colorschemedesc'] = 'Customize the theme colors to match your institution branding. These colors are used throughout the interface for buttons, links, and accents.';
$string['primarycolor'] = 'Primary color';
$string['primarycolordesc'] = 'The main brand color used for buttons, links, and highlights. Default: #4f7df3 (Soft Blue)';
$string['secondarycolor'] = 'Secondary color';
$string['secondarycolordesc'] = 'Used for secondary buttons and less prominent elements. Default: #6b7280 (Gray)';
$string['successcolor'] = 'Success color';
$string['successcolordesc'] = 'Used for success messages and completion indicators. Default: #10b981 (Green)';
$string['warningcolor'] = 'Warning color';
$string['warningcolordesc'] = 'Used for warning messages and alerts. Default: #f59e0b (Amber)';
$string['dangercolor'] = 'Danger color';
$string['dangercolordesc'] = 'Used for error messages and destructive actions. Default: #ef4444 (Red)';
$string['brandcolor'] = 'Brand colour';
$string['brandcolor_desc'] = 'The accent colour.';

// Image settings.
$string['backgroundimage'] = 'Background image';
$string['backgroundimage_desc'] = 'The image to display as a background of the site. The background image you upload here will override the background image in your theme preset files.';
$string['loginbackgroundimage'] = 'Login page background image';
$string['loginbackgroundimage_desc'] = 'The image to display as a background for the login page.';

// Layout settings.
$string['preset'] = 'Theme preset';
$string['preset_desc'] = 'Pick a preset to broadly change the look of the theme.';
$string['presetfiles'] = 'Additional theme preset files';
$string['presetfiles_desc'] = 'Preset files can be used to dramatically alter the appearance of a theme.';
$string['unaddableblocks'] = 'Unneeded blocks';
$string['unaddableblocks_desc'] = 'The blocks specified are not needed when using this theme and will not be listed in the \'Add a block\' menu.';
$string['showfooter'] = 'Show footer';
$string['showfooterdesc'] = 'Display the footer section on all pages.';

// Advanced settings.
$string['rawscss'] = 'Raw SCSS';
$string['rawscss_desc'] = 'Use this field to provide SCSS or CSS code which will be injected at the end of the style sheet.';
$string['rawscsspre'] = 'Raw initial SCSS';
$string['rawscsspre_desc'] = 'In this field you can provide initialising SCSS code, it will be injected before everything else. Most of the time you will use this setting to define variables.';

// Regions.
$string['region-side-pre'] = 'Right';

// Notifications and messages.
$string['notifications'] = 'Notifications';
$string['messages'] = 'Messages';
$string['viewallnotifications'] = 'View all notifications';
$string['viewallmessages'] = 'View all messages';
$string['nonotifications'] = 'You have no notifications';
$string['nomessages'] = 'You have no messages';
$string['markallread'] = 'Mark all as read';
$string['viewcoursecta'] = 'View Course';

// Privacy.
$string['privacy:metadata'] = 'The Mytheme theme does not store any personal data about any user.';
$string['privacy:metadata:preference:draweropenblock'] = 'The user\'s preference for hiding or showing the drawer with blocks.';
$string['privacy:metadata:preference:draweropenindex'] = 'The user\'s preference for hiding or showing the drawer with course index.';
$string['privacy:metadata:preference:draweropennav'] = 'The user\'s preference for hiding or showing the drawer menu navigation.';
$string['privacy:drawerindexclosed'] = 'The current preference for the index drawer is closed.';
$string['privacy:drawerindexopen'] = 'The current preference for the index drawer is open.';
$string['privacy:drawerblockclosed'] = 'The current preference for the block drawer is closed.';
$string['privacy:drawerblockopen'] = 'The current preference for the block drawer is open.';

// Course summary stats card.
$string['coursestat_enrolled']   = 'Enrolled Students';
$string['coursestat_completed']  = 'Students Completed';
$string['coursestat_inprogress'] = 'In Progress';
$string['coursestat_yettostart'] = 'Yet to Start';

// Dashboard summary stats card.
$string['dashstat_enrolled']   = 'Courses Enrolled';
$string['dashstat_completed']  = 'Courses Completed';
$string['dashstat_activities'] = 'Activities Completed';
$string['dashstat_due']        = 'Activities Due';

// AI generated image.
$string['aigeneratedimage'] = 'AI-generated image';

// Bootswatch.
$string['bootswatch'] = 'Bootswatch';
$string['bootswatch_desc'] = 'A bootswatch is a set of Bootstrap variables and css to style Bootstrap';
$string['nobootswatch'] = 'None';

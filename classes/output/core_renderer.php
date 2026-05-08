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

namespace theme_mytheme\output;

use context_course;
use moodle_url;
use html_writer;
use get_string;
use core_user\fields;

defined('MOODLE_INTERNAL') || die;

/**
 * Renderers to align Moodle's HTML with that expected by Bootstrap
 *
 * @package    theme_mytheme
 * @copyright  2012 Bas Brands, www.basbrands.nl
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \core_renderer {

    /**
     * Render the full page header.
     *
     * Uses a RemUI-inspired hero layout on course view pages.
     *
     * @return string
     */
    public function full_header() {
        global $COURSE;

        if ($this->page->include_region_main_settings_in_header_actions() &&
                !$this->page->blocks->is_block_present('settings')) {
            $this->page->add_header_action(html_writer::div(
                $this->region_main_settings_menu(),
                'd-print-none',
                ['id' => 'region-main-settings-menu']
            ));
        }

        $header = new \stdClass();
        $header->settingsmenu = $this->context_header_settings_menu();
        $header->contextheader = $this->context_header();
        $header->hasnavbar = empty($this->page->layout_options['nonavbar']);
        $header->navbar = $this->navbar();
        $header->pageheadingbutton = $this->page_heading_button();
        $header->courseheader = $this->course_header();
        $header->headeractions = $this->page->get_header_actions();

        $homepage = get_home_page();
        $homepagetype = null;
        if ($homepage == HOMEPAGE_MY || $homepage == HOMEPAGE_MYCOURSES) {
            $homepagetype = 'my-index';
        } else if ($homepage == HOMEPAGE_SITE) {
            $homepagetype = 'site-index';
        }
        if (!empty($this->page->pagetype) && !empty($homepagetype) && $this->page->pagetype == $homepagetype) {
            $header->welcomemessage = \core_user::welcome_message();
        }

        $iscourseview = $this->page->pagelayout === 'course'
            && $this->page->context->contextlevel === CONTEXT_COURSE
            && !empty($COURSE->id)
            && $COURSE->id != SITEID
            && strpos($this->page->pagetype, 'course-view-') === 0;

        $isdashboard = $this->page->pagelayout === 'mydashboard'
            && strpos($this->page->pagetype, 'my-') === 0;

        if ($isdashboard) {
            $dashstats = $this->get_dashboard_summary_stats();
            if (!empty($dashstats)) {
                $header->mytheme_dashstats = $dashstats;
            }
        }

        if ($iscourseview) {
            $header->mythemecoursehero = true;
            $header->courseimage = $this->get_course_image_url($COURSE);

            if (!empty($COURSE->category)) {
                $category = \core_course_category::get($COURSE->category, IGNORE_MISSING);
                if (!empty($category)) {
                    $header->categoryname = format_string($category->name, true, ['context' => $category->get_context()]);
                }
            }

            $teachers = $this->get_course_teachers_context($COURSE);
            if (!empty($teachers['instructors'])) {
                $header->teachers = true;
                $header->instructors = $teachers['instructors'];
            }

            $stats = $this->get_course_completion_stats($COURSE);
            if (!empty($stats)) {
                $header->coursesummarystats = $stats;
            }
        }

        return $this->render_from_template('core/full_header', $header);
    }

    /**
     * Return a course image URL for the header.
     *
     * @param \stdClass $course
     * @return string
     */
    protected function get_course_image_url(\stdClass $course): string {
        global $CFG;

        $courselistelement = new \core_course_list_element($course);
        foreach ($courselistelement->get_course_overviewfiles() as $file) {
            if (!$file->is_valid_image()) {
                continue;
            }

            return file_encode_url(
                "$CFG->wwwroot/pluginfile.php",
                '/' . $file->get_contextid() . '/' . $file->get_component() . '/' .
                $file->get_filearea() . $file->get_filepath() . $file->get_filename(),
                false
            );
        }

        return $this->get_generated_image_for_id($course->id);
    }

    /**
     * Build teacher context for the course hero.
     *
     * @param \stdClass $course
     * @return array
     */
    protected function get_course_teachers_context(\stdClass $course): array {
        global $USER;

        $coursecontext = context_course::instance($course->id);
        $groupids = 0;
        $usergroups = groups_get_user_groups($course->id, $USER->id);
        if (!empty($course->groupmode) && !empty($usergroups[0])) {
            $groupids = $usergroups[0];
        }

        $userfieldsapi = fields::for_userpic()->with_name();
        $requiredfields = $userfieldsapi->get_required_fields();
        $selectfields = 'u.id';
        foreach ($requiredfields as $field) {
            if ($field === 'id') {
                continue;
            }
            $selectfields .= ', u.' . $field;
        }

        $teachers = get_enrolled_users(
            $coursecontext,
            'moodle/course:update',
            $groupids,
            $selectfields,
            'u.firstname ASC',
            0,
            4,
            true
        );

        $context = ['instructors' => []];
        foreach ($teachers as $teacher) {
            $context['instructors'][] = [
                'id' => $teacher->id,
                'name' => fullname($teacher, true),
                'teacherprofileurl' => (new moodle_url('/user/profile.php', ['id' => $teacher->id]))->out(false),
                'avatar' => $this->user_picture($teacher, ['size' => 35, 'link' => false]),
            ];
        }

        return $context;
    }

    /**
     * Build course enrollment and completion stats for the course summary card.
     *
     * Only visible to users with moodle/course:viewparticipants capability.
     * Returns an empty array when the current user lacks that capability.
     *
     * @param \stdClass $course
     * @return array
     */
    protected function get_course_completion_stats(\stdClass $course): array {
        global $DB;

        $coursecontext = context_course::instance($course->id);

        if (!has_capability('moodle/course:viewparticipants', $coursecontext)) {
            return [];
        }

        $now = time();

        // Active enrolled users (respects enrolment start/end windows).
        $enrolledsql = "SELECT COUNT(DISTINCT u.id)
                          FROM {user} u
                          JOIN {user_enrolments} ue ON ue.userid = u.id
                          JOIN {enrol} e ON e.id = ue.enrolid
                         WHERE e.courseid = :courseid
                           AND ue.status = :uestatus
                           AND e.status  = :estatus
                           AND u.deleted = 0
                           AND u.suspended = 0
                           AND (ue.timestart = 0 OR ue.timestart <= :now1)
                           AND (ue.timeend   = 0 OR ue.timeend   >  :now2)";
        $enrolled = (int)$DB->count_records_sql($enrolledsql, [
            'courseid' => $course->id,
            'uestatus' => ENROL_USER_ACTIVE,
            'estatus'  => ENROL_INSTANCE_ENABLED,
            'now1'     => $now,
            'now2'     => $now,
        ]);

        // Users who have a completed course-completion record.
        $completed = (int)$DB->count_records_select(
            'course_completions',
            'course = :course AND timecompleted > 0',
            ['course' => $course->id]
        );

        // Users with at least one completed module but no course-level completion.
        $inprogresssql = "SELECT COUNT(DISTINCT cmc.userid)
                            FROM {course_modules_completion} cmc
                            JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
                       LEFT JOIN {course_completions} cc
                              ON cc.userid = cmc.userid AND cc.course = :course1
                           WHERE cm.course = :course2
                             AND cmc.completionstate > 0
                             AND (cc.timecompleted IS NULL OR cc.timecompleted = 0)";
        $inprogress = (int)$DB->count_records_sql($inprogresssql, [
            'course1' => $course->id,
            'course2' => $course->id,
        ]);

        $yettostart = max(0, $enrolled - $completed - $inprogress);

        return [
            'enrolled'       => $enrolled,
            'completed'      => $completed,
            'inprogress'     => $inprogress,
            'yettostart'     => $yettostart,
            'hascoursestats' => true,
        ];
    }

    /**
     * Build the current user's personal dashboard summary stats.
     *
     * Returns an empty array when no session user is available (guest/cli).
     *
     * @return array
     */
    protected function get_dashboard_summary_stats(): array {
        global $CFG, $DB, $USER;

        if (!isloggedin() || isguestuser()) {
            return [];
        }

        // Courses enrolled (excluding site course).
        $courses = enrol_get_my_courses('id');
        if (isset($courses[SITEID])) {
            unset($courses[SITEID]);
        }
        $enrolledcount = count($courses);

        // Courses completed.
        $sql = "SELECT COUNT(1)
                  FROM {course_completions} cc
                  JOIN {course} c ON c.id = cc.course
                 WHERE cc.userid = :userid
                   AND cc.timecompleted > 0
                   AND c.id <> :siteid";
        $completedcourses = (int) $DB->count_records_sql($sql, [
            'userid' => $USER->id,
            'siteid' => SITEID,
        ]);

        // Activities completed across all enrolled courses.
        $sql = "SELECT COUNT(DISTINCT cmc.coursemoduleid)
                  FROM {course_modules_completion} cmc
                  JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
                  JOIN {course} c ON c.id = cm.course
                 WHERE cmc.userid = :userid
                   AND cmc.completionstate > 0
                   AND c.id <> :siteid";
        $completedactivities = (int) $DB->count_records_sql($sql, [
            'userid' => $USER->id,
            'siteid' => SITEID,
        ]);

        // Activities due in the next 7 days.
        $dueactivities = 0;
        try {
            require_once($CFG->dirroot . '/calendar/lib.php');
            $from = time();
            $to   = $from + WEEKSECS;
            $aftereventid = null;

            do {
                $events = \core_calendar\local\api::get_action_events_by_timesort(
                    $from, $to, $aftereventid, 50, true, $USER
                );
                $batchcount = count($events);
                $dueactivities += $batchcount;
                if ($batchcount < 50) {
                    break;
                }
                $lastevent    = end($events);
                $aftereventid = $lastevent ? $lastevent->get_id() : null;
            } while (!empty($aftereventid));
        } catch (\Throwable $e) {
            // Leave dueactivities as 0 if calendar API is unavailable.
        }

        return [
            'enrolled'   => $enrolledcount,
            'completed'  => $completedcourses,
            'activities' => $completedactivities,
            'due'        => $dueactivities,
        ];
    }

    /**
     * Returns HTML to display a "Turn editing on/off" button in a form.
     *
     * @param moodle_url $url The URL + params to send through when clicking the button
     * @param string $method
     * @return string HTML the button
     */
    public function edit_button(moodle_url $url, string $method = 'post') {
        if ($this->page->theme->haseditswitch) {
            return;
        }
        $url->param('sesskey', sesskey());
        if ($this->page->user_is_editing()) {
            $url->param('edit', 'off');
            $editstring = get_string('turneditingoff');
        } else {
            $url->param('edit', 'on');
            $editstring = get_string('turneditingon');
        }
        $button = new \single_button($url, $editstring, $method, \single_button::BUTTON_PRIMARY);
        return $this->render_single_button($button);
    }

    /**
     * Renders the "breadcrumb" for all pages in boost.
     *
     * @return string the HTML for the navbar.
     */
    public function navbar(): string {
        $newnav = new \theme_mytheme\boostnavbar($this->page);
        return $this->render_from_template('core/navbar', $newnav);
    }

    /**
     * Renders the context header for the page.
     *
     * @param array $headerinfo Heading information.
     * @param int $headinglevel What 'h' level to make the heading.
     * @return string A rendered context header.
     */
    public function context_header($headerinfo = null, $headinglevel = 1): string {
        global $DB, $USER, $CFG;
        require_once($CFG->dirroot . '/user/lib.php');
        $context = $this->page->context;
        $heading = null;
        $imagedata = null;
        $userbuttons = null;

        // Make sure to use the heading if it has been set.
        if (isset($headerinfo['heading'])) {
            $heading = $headerinfo['heading'];
        } else {
            $heading = $this->page->heading;
        }

        // The user context currently has images and buttons. Other contexts may follow.
        if ((isset($headerinfo['user']) || $context->contextlevel == CONTEXT_USER) && $this->page->pagetype !== 'my-index') {
            if (isset($headerinfo['user'])) {
                $user = $headerinfo['user'];
            } else {
                // Look up the user information if it is not supplied.
                $user = $DB->get_record('user', array('id' => $context->instanceid));
            }

            // If the user context is set, then use that for capability checks.
            if (isset($headerinfo['usercontext'])) {
                $context = $headerinfo['usercontext'];
            }

            // Only provide user information if the user is the current user, or a user which the current user can view.
            // When checking user_can_view_profile(), either:
            // If the page context is course, check the course context (from the page object) or;
            // If page context is NOT course, then check across all courses.
            $course = ($this->page->context->contextlevel == CONTEXT_COURSE) ? $this->page->course : null;

            if (user_can_view_profile($user, $course)) {
                // Use the user's full name if the heading isn't set.
                if (empty($heading)) {
                    $heading = fullname($user);
                }

                $imagedata = $this->user_picture($user, array('size' => 100));

                // Check to see if we should be displaying a message button.
                if (!empty($CFG->messaging) && has_capability('moodle/site:sendmessage', $context)) {
                    $userbuttons = array(
                        'messages' => array(
                            'buttontype' => 'message',
                            'title' => get_string('message', 'message'),
                            'url' => new moodle_url('/message/index.php', array('id' => $user->id)),
                            'image' => 't/message',
                            'linkattributes' => \core_message\helper::messageuser_link_params($user->id),
                            'page' => $this->page
                        )
                    );

                    if ($USER->id != $user->id) {
                        $cancreatecontact = \core_message\api::can_create_contact($USER->id, $user->id);
                        $iscontact = \core_message\api::is_contact($USER->id, $user->id);
                        $isrequested = \core_message\api::get_contact_requests_between_users($USER->id, $user->id);
                        $contacturlaction = '';
                        $linkattributes = \core_message\helper::togglecontact_link_params(
                            $user,
                            $iscontact,
                            true,
                            !empty($isrequested),
                        );
                        // If the user is not a contact.
                        if (!$iscontact) {
                            if ($isrequested) {
                                // Set it to true if a request has been sent.
                                $cancreatecontact = true;

                                // We just need the first request.
                                $requests = array_shift($isrequested);
                                if ($requests->userid == $USER->id) {
                                    // If the user has requested to be a contact.
                                    $contacttitle = 'contactrequestsent';
                                } else {
                                    // If the user has been requested to be a contact.
                                    $contacttitle = 'waitingforcontactaccept';
                                }
                                $linkattributes = array_merge($linkattributes, [
                                    'class' => 'disabled border-0',
                                    'tabindex' => '-1',
                                ]);
                            } else {
                                // If the user is not a contact and has not requested to be a contact.
                                $contacttitle = 'addtoyourcontacts';
                                $contacturlaction = 'addcontact';
                            }
                            $contactimage = 't/addcontact';
                        } else {
                            // If the user is a contact.
                            $contacttitle = 'removefromyourcontacts';
                            $contacturlaction = 'removecontact';
                            $contactimage = 't/removecontact';
                        }
                        if ($cancreatecontact) {
                            $userbuttons['togglecontact'] = array(
                                'buttontype' => 'togglecontact',
                                'title' => get_string($contacttitle, 'message'),
                                'url' => new moodle_url('/message/index.php', array(
                                        'user1' => $USER->id,
                                        'user2' => $user->id,
                                        $contacturlaction => $user->id,
                                        'sesskey' => sesskey())
                                ),
                                'image' => $contactimage,
                                'linkattributes' => $linkattributes,
                                'page' => $this->page
                            );
                        }
                    }

                    $this->page->requires->string_for_js('changesmadereallygoaway', 'moodle');
                }
            } else {
                $heading = null;
            }
        }

        $prefix = null;
        if ($context->contextlevel == CONTEXT_MODULE) {
            if ($this->page->course->format === 'singleactivity') {
                $heading = format_string($this->page->course->fullname, true, ['context' => $context]);
            } else {
                $heading = $this->page->cm->get_formatted_name();
                $iconurl = $this->page->cm->get_icon_url();
                $iconclass = $iconurl->get_param('filtericon') ? '' : 'nofilter';
                $iconattrs = [
                    'class' => "icon activityicon $iconclass",
                    'aria-hidden' => 'true'
                ];
                $imagedata = html_writer::img($iconurl->out(false), '', $iconattrs);
                $purposeclass = plugin_supports('mod', $this->page->activityname, FEATURE_MOD_PURPOSE);
                $purposeclass .= ' activityiconcontainer me-2';
                $purposeclass .= ' modicon_' . $this->page->activityname;
                $isbranded = component_callback('mod_' . $this->page->activityname, 'is_branded', [], false);
                $imagedata = html_writer::tag('div', $imagedata, ['class' => $purposeclass . ($isbranded ? ' isbranded' : '')]);
                if (!empty($USER->editing)) {
                    $prefix = get_string('modulename', $this->page->activityname);
                }
            }
        }

        $contextheader = new \context_header($heading, $headinglevel, $imagedata, $userbuttons, $prefix);
        return $this->render($contextheader);
    }

    /**
     * See if this is the first view of the current cm in the session if it has fake blocks.
     *
     * (We track up to 100 cms so as not to overflow the session.)
     * This is done for drawer regions containing fake blocks so we can show blocks automatically.
     *
     * @return boolean true if the page has fakeblocks and this is the first visit.
     */
    public function firstview_fakeblocks(): bool {
        global $SESSION;

        $firstview = false;
        if ($this->page->cm) {
            if (!$this->page->blocks->region_has_fakeblocks('side-pre')) {
                return false;
            }
            if (!property_exists($SESSION, 'firstview_fakeblocks')) {
                $SESSION->firstview_fakeblocks = [];
            }
            if (array_key_exists($this->page->cm->id, $SESSION->firstview_fakeblocks)) {
                $firstview = false;
            } else {
                $SESSION->firstview_fakeblocks[$this->page->cm->id] = true;
                $firstview = true;
                if (count($SESSION->firstview_fakeblocks) > 100) {
                    array_shift($SESSION->firstview_fakeblocks);
                }
            }
        }
        return $firstview;
    }

    /**
     * Renders the Boost login form context.
     *
     * @param \core_auth\output\login $form The renderable.
     * @return string
     */
    public function render_login(\core_auth\output\login $form) {
        global $CFG, $SITE;

        $context = $form->export_for_template($this);
        $url = $this->get_logo_url();
        if ($url) {
            $url = $url->out(false);
        }
        $context->logourl = $url;
        $context->sitename = format_string(
            $SITE->fullname,
            true,
            ['context' => context_course::instance(SITEID), 'escape' => false]
        );
        $context->hasauthinstructions = !empty($CFG->auth_instructions);

        return $this->render_from_template('core/loginform', $context);
    }
}

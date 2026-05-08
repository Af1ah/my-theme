# Mytheme – Claude Working Guide

This file tells Claude how to navigate, search, and edit `theme_mytheme` without
re-exploring the codebase from scratch each session.

---

## Quick orientation

| What                        | Where                                                              |
|-----------------------------|--------------------------------------------------------------------|
| Plugin root                 | `/var/www/moodle/public/theme/mytheme/`                           |
| All SCSS source             | `scss/mytheme/` (14 partials + `mytheme.scss` entry point)        |
| Compiled CSS (never edit)   | `style/moodle.css`                                                 |
| Mustache templates          | `templates/` (overrides Boost + core + block_myoverview)          |
| PHP renderer                | `classes/output/core_renderer.php`                                 |
| Design tokens (variables)   | `scss/mytheme/_variables.scss`                                     |
| Lang strings                | `lang/en/theme_mytheme.php`                                        |
| Settings tabs class         | `classes/admin_settingspage_tabs.php`                              |
| Settings tabs template      | `templates/admin_setting_tabs.mustache`                            |

---

## Build & purge (always run both)

```bash
source ~/.nvm/nvm.sh && nvm use 22.13.0 && cd /var/www/moodle
npx grunt css --root=public/theme/mytheme   # compile SCSS → style/moodle.css
php /var/www/moodle/admin/cli/purge_caches.php
```

**AMD JS only** (rarely needed unless editing `amd/src/`):
```bash
npx grunt amd --root=public/theme/mytheme
```

Stylelint runs automatically inside grunt. Two rules to watch:
- `function-url-scheme-disallowed-list` — wrap `data:` URLs in  
  `// stylelint-disable/enable function-url-scheme-disallowed-list`
- `declaration-no-important` — never use `!important`; use CSS variable  
  overrides instead (see Bootstrap patterns below)

---

## SCSS partial map — what lives where

| File               | Responsibility                                                       |
|--------------------|----------------------------------------------------------------------|
| `_variables.scss`  | ALL design tokens. Change colours/spacing here first.               |
| `_mixins.scss`     | Reusable mixins: `mytheme-input-base()`, `mytheme-button-base()`,  button variants, flex helpers, breakpoints |
| `_base.scss`       | Body, typography, page layout, `#page-footer`, floating footer buttons (`.btn-footer-popover`) |
| `_navigation.scss` | Navbar, top nav, secondary nav, edit-mode toggle, search box        |
| `_buttons.scss`    | All `.btn` variants + Bootstrap override pins                       |
| `_forms.scss`      | Inputs, checkboxes, radios, file uploads, mform, autocomplete tags  |
| `_cards.scss`      | Course cards on My courses page, tab selectors, display options     |
| `_course.scss`     | Course hero header, course index drawer, activity items, stats cards |
| `_dropdown.scss`   | Dropdown menus, popover-region containers                           |
| `_notifications.scss` | Notification/message popovers                                    |
| `_sidebar.scss`    | Left/right drawers                                                  |
| `_icons.scss`      | Icon sizing, activity type icons                                    |
| `_stats.scss`      | (Legacy — stats now live in `_course.scss`)                        |
| `mytheme.scss`     | Entry point: `@use` all partials in order, plus page-layout overrides |

---

## Key design tokens (from `_variables.scss`)

```scss
$mytheme-primary: #4f7df3      // brand blue (overridden by admin setting)
$mytheme-primary-dark: darken($mytheme-primary, 10%)
$mytheme-primary-light: lighten($mytheme-primary, 35%)
$mytheme-white: #fff
$mytheme-light-bg: #f5f7fa
$mytheme-light-gray: #e4e7ec
$mytheme-mid-gray: #9ca3af
$mytheme-dark-gray: #4b5563
$mytheme-near-black: #1f2937
$mytheme-success: #10b981
$mytheme-warning: #f59e0b
$mytheme-danger: #ef4444
$mytheme-info: #3b82f6

$mytheme-radius-sm: 8px  | md: 12px | lg: 16px | full: 9999px
$mytheme-shadow-sm/md/lg/xl
$mytheme-transition-fast: 0.15s | base: 0.2s | slow: 0.3s
$mytheme-input-height: 44px
$mytheme-button-height: 40px
```

**Never hardcode colours** — always reference these variables. Known past
mistakes: `#ff7a45`, `rgba(249, 115, 22, ...)`, `#a8551c` — all replaced.

---

## Template override map

Templates in this theme **shadow** their Boost/core equivalents.

| Theme template path                              | Overrides                              | Key additions |
|--------------------------------------------------|----------------------------------------|---------------|
| `templates/core/full_header.mustache`            | `core/full_header`                     | Course hero, course stats card, dashboard stats card |
| `templates/theme_boost/navbar.mustache`          | `theme_boost/navbar`                  | Custom nav layout |
| `templates/theme_boost/head.mustache`            | `theme_boost/head`                    | Google Fonts, custom meta |
| `templates/core/loginform.mustache`              | `core/loginform`                      | Custom login layout |
| `templates/core/sticky_footer.mustache`          | `core/sticky_footer`                  | Sticky footer |
| `templates/block_myoverview/main.mustache`       | `block_myoverview/main`               | MutationObserver for tab active state |
| `templates/block_myoverview/view-cards.mustache` | `block_myoverview/view-cards`         | Custom course card layout |
| `templates/core_course/coursecard.mustache`      | `core_course/coursecard`              | Course card with category badge, View Course button |
| `templates/admin_setting_tabs.mustache`          | `theme_mytheme/admin_setting_tabs`    | Tabbed settings page (Bootstrap tabs) |

---

## PHP renderer (`classes/output/core_renderer.php`)

Extends `core_renderer`. Key methods:

| Method | What it does |
|--------|-------------|
| `full_header()` | Main page header. Detects course view → hero + stats. Detects dashboard → dash stats. |
| `get_course_image_url($course)` | Returns course overview image URL or generated fallback |
| `get_course_teachers_context($course)` | Returns up to 4 teachers for the course hero |
| `get_course_completion_stats($course)` | Enrolled / completed / in-progress / yet-to-start (requires `moodle/course:viewparticipants`) |
| `get_dashboard_summary_stats()` | Personal stats for logged-in user: courses enrolled/completed, activities completed, activities due in 7 days |
| `edit_button()` | Edit mode toggle |
| `navbar()` | Delegates to `boostnavbar.php` |
| `context_header()` | Page context header |

### Detection patterns in `full_header()`

```php
// Course view pages (hero + course stats):
$iscourseview = $this->page->pagelayout === 'course'
    && $this->page->context->contextlevel === CONTEXT_COURSE
    && !empty($COURSE->id) && $COURSE->id != SITEID
    && strpos($this->page->pagetype, 'course-view-') === 0;

// Dashboard (personal stats card):
$isdashboard = $this->page->pagelayout === 'mydashboard'
    && strpos($this->page->pagetype, 'my-') === 0;
```

---

## `core/full_header.mustache` — what the template renders

```
{{#pageheadingbutton}}  → edit-mode / page heading button
{{#mythemecoursehero}}  → course hero (background image, overlay, title, teachers, actions)
{{/mythemecoursehero}}
{{#coursesummarystats}} → 4-stat admin card (enrolled/completed/in-progress/yet-to-start)
{{/coursesummarystats}}
{{#mytheme_dashstats}}  → 4-stat personal card (enrolled/completed/activities/due)
{{/mytheme_dashstats}}
{{^mythemecoursehero}}  → standard non-hero header (navbar, context header, welcome)
{{/mythemecoursehero}}
```

---

## Bootstrap 5 override patterns (critical knowledge)

### Overriding `!important` utility classes WITHOUT `!important`

Bootstrap utility classes (`bg-dark`, `bg-secondary`, `text-white`, etc.) use
CSS custom properties with `!important`. Override the variable at a local scope:

```scss
// e.g. make activity badge use primary colour instead of bg-dark:
.activity-item .activitybadge.badge:not(.badge-none) {
    --bs-dark-rgb: #{red($mytheme-primary)}, #{green($mytheme-primary)}, #{blue($mytheme-primary)};
}

// e.g. tag pills (bg-secondary text-dark):
.form-autocomplete-selection .badge {
    --bs-secondary-rgb: #{red($mytheme-primary)}, #{green($mytheme-primary)}, #{blue($mytheme-primary)};
    --bs-bg-opacity: 0.12;
}
```

### Pinning button text colour

Bootstrap 5 uses `color-mix()` for hover states. Always pin the CSS vars:
```scss
.btn-primary {
    --bs-btn-color: #{$mytheme-white};
    --bs-btn-hover-color: #{$mytheme-white};
    --bs-btn-active-color: #{$mytheme-white};
    --bs-btn-disabled-color: #{$mytheme-white};
}
```

### Input-group flex fix

`mytheme-input-base()` sets `width: 100%` on all inputs. This breaks
Bootstrap's `.input-group` flex layout (button wraps below). Fix with a
higher-specificity selector placed **after** the `.mform` block in `_forms.scss`:

```scss
.mform .input-group .form-control,
.simplesearchform .input-group .form-control,
.input-group > .form-control {
    width: 1%;
    flex: 1 1 auto;
    min-width: 0;
}
```

### Checkbox / radio SVG backgrounds

Wrap `data:` URL blocks in stylelint disable comments:
```scss
// stylelint-disable function-url-scheme-disallowed-list
.form-check-input[type="checkbox"]:checked {
    background-image: url("data:image/svg+xml,...");
}
// stylelint-enable function-url-scheme-disallowed-list
```

---

## Common search commands

```bash
# Find all hardcoded colours (flag for variable replacement):
grep -rn "#[0-9a-fA-F]\{3,6\}\|rgba([0-9]" scss/mytheme/ | grep -v "_variables"

# Find where a Mustache variable/partial is used:
grep -rn "mythemecoursehero\|coursesummarystats\|mytheme_dashstats" templates/

# Find which SCSS file styles a selector:
grep -rn "\.activity-item\|\.mytheme-stat\|\.btn-footer" scss/mytheme/

# Find a lang string:
grep -n "dashstat_\|coursestat_" lang/en/theme_mytheme.php

# Check compiled output (verify a rule made it in):
grep -n "btn-footer-popover\|mytheme-dash-stats" style/moodle.css | head -10

# Trace a Moodle template to find its source:
find /var/www/moodle/public -name "<template-name>.mustache" 2>/dev/null

# Find the PHP class that renders a component:
grep -rn "render_from_template\|'<component>/" classes/output/core_renderer.php
```

---

## Moodle core templates commonly needed

| Template | Path in core |
|----------|-------------|
| Forum search | `/var/www/moodle/public/lib/templates/search_input.mustache` |
| Autocomplete tag pills | `/var/www/moodle/public/lib/templates/form_autocomplete_selection_items.mustache` |
| Boost footer (? button) | `/var/www/moodle/public/theme/boost/templates/footer.mustache` |
| Admin settings search | `/var/www/moodle/public/lib/templates/core_admin/header_search_input.mustache` |
| Course index drawer | Styled in `_course.scss` under `#theme_boost-drawers-courseindex` |

---

## Known bugs fixed and their root causes

| Bug | Root cause | Fix location |
|-----|-----------|--------------|
| Tab active state not switching without page refresh | Moodle's `view_nav.js` has `hasClass('active')` early-return; click handlers fired before it | `block_myoverview/main.mustache` — MutationObserver on `data-grouping`/`data-display` attrs |
| Search button below input | `.mform .form-control` (width:100%) overrides `.input-group` flex with equal specificity but later order | `_forms.scss` — triple-class selector after `.mform` block |
| Forum activity badge blue dot | `bg-dark` Bootstrap utility class uses CSS variable `--bs-dark-rgb` | `_course.scss` — `--bs-dark-rgb` override via SCSS `red()/green()/blue()` functions |
| Button hover text black | Bootstrap 5 `color-mix()` hover logic ignores static `color` | `_buttons.scss` — `--bs-btn-hover-color` CSS var pins |
| Checkbox tick invisible | `background` shorthand cleared Bootstrap's `background-image` tick SVG | `_forms.scss` — changed to `background-color` only |
| Hardcoded orange colour | `#ff7a45`, `rgba(249,115,22,...)` scattered in `_cards.scss` and `_course.scss` | Replaced with `$mytheme-primary` variables |
| Settings page 404 | `theme_mytheme/admin_setting_tabs` template missing | Created `templates/admin_setting_tabs.mustache` |
| Tag pills dark/unreadable | `badge bg-secondary text-dark` — dark text on gray | `_forms.scss` — `.form-autocomplete-selection .badge` override |
| Stats card text overflow | `white-space: nowrap` + no `min-width:0` on grid children | `_course.scss` — added `min-width:0; overflow:hidden; word-break:break-word` |

---

## Stats cards — where each one lives

### Course stats (admin view, course page)
- **Data**: `get_course_completion_stats()` in `core_renderer.php`
- **Template variable**: `{{#coursesummarystats}}` in `core/full_header.mustache`
- **SCSS**: `.mytheme-course-stats-card` in `_course.scss`
- **Strings**: `coursestat_enrolled/completed/inprogress/yettostart` in lang file
- **Visibility**: Only shown to users with `moodle/course:viewparticipants`

### Dashboard stats (personal, replaces block_dashsummary)
- **Data**: `get_dashboard_summary_stats()` in `core_renderer.php`
- **Template variable**: `{{#mytheme_dashstats}}` in `core/full_header.mustache`
- **SCSS**: `.mytheme-dash-stats-card` in `_course.scss` (shares `.mytheme-stats-grid` etc.)
- **Strings**: `dashstat_enrolled/completed/activities/due` in lang file
- **Visibility**: All logged-in non-guest users on `pagelayout === 'mydashboard'`

---

## Floating footer `?` button

Boost renders it as `.btn.btn-icon.rounded-circle.bg-secondary.btn-footer-popover`.
Styled in `_base.scss` — `.btn-footer-popover` overrides colour to `$mytheme-primary`
with white icon via `filter: brightness(0) invert(1)`.

---

## Adding a new feature — checklist

1. **SCSS change** → edit the right partial, use `$mytheme-*` variables, rebuild  
2. **New UI section** → add SCSS class + Mustache block + lang strings  
3. **New data in header** → add method to `core_renderer.php`, set on `$header` object in `full_header()`, add `{{#key}}` block to `core/full_header.mustache`  
4. **New lang string** → `lang/en/theme_mytheme.php` + use `{{#str}} key, theme_mytheme {{/str}}` in template  
5. **After any change** → `npx grunt css` + `php admin/cli/purge_caches.php`

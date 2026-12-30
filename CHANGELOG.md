# ChangeLog

--- develop ---

* issue#94: Use the settings of the administrator for users who have not saved their own. Opening Cycle no longer stores the built-in defaults as the user's settings, which hid them. Values stored before this change are kept, because they can not be told from values a user saved. To let existing users follow the administrator's settings, remove them with `DELETE FROM settings_user WHERE name IN ('cycle_delay', 'cycle_timespan', 'cycle_columns', 'cycle_graphs', 'cycle_height', 'cycle_width', 'cycle_legend')`, which also removes the values users saved themselves. A user who is signed in sees the change at the next sign in
* issue#94: End the graphs where the selected timespan ends, so Previous Day, Week, Month and Year no longer run up to now. This Day, Week, Month and Year now run to the end of that period, so the part that is still to come is empty
* issue#94: Save the selected tree and leaf with the other settings of the filter toolbar, and show the top level when the leaf does not belong to the tree

--- 5.0 ---

* security: Only list and cycle the graph trees the user may view; a request for another tree, or for no tree, now uses the configured default tree or the user's first permitted tree instead of showing that tree's branch titles
* security: Accept the filter Save action only as a POST request, so a crafted link can no longer overwrite a user's Cycle settings
* security: Replace graphs per page, column, width, height and delay values that are not offered in the filter toolbar with defaults, so a crafted request cannot render an unbounded number of graphs
* security: Escape the translated graphs per page and column labels, the "All Levels" and "Top Level" leaf entries, the "No Graphs Found" message and the Cycle tab image text
* security: Add a version-safe CSP nonce to every inline script so pages work under Cacti's Content-Security-Policy, falling back cleanly on Cacti releases without nonce support
* security: Use prepared statements, escape request values on output and validate filter input throughout the viewer (PR #27)
* issue#25: Bind the starting graph id and title filter as prepared statement parameters in the pagination queries, cast graph id lists to integers, and use prepared statements for the tree and upgrade queries
* issue#61: Keep the custom graph list or tree selection when pagination wraps around, and start from the first matching graph when the current graph is no longer in the selection
* issue: Save the rotation delay chosen in the filter toolbar, which Save previously ignored
* issue: Refresh the cycled graphs with the jQuery 4 bundled in Cacti 1.3, which removed `$.parseJSON()`
* issue: Send a regular expression filter containing `&`, `#` or `+` intact when refreshing the graphs or applying the filter
* issue: Save the filter with POST instead of GET, which caused save failures
* issue: Avoid PHP 8 errors from `strlen()` on null strings
* issue: Skip the upgrade check with a logged error, instead of failing, when the plugin INFO file is missing or malformed
* issue: Move a pre-1.0 install's Cycle permissions to the registered Cycle realm on upgrade, removing the legacy realm grant rather than the new one, and keep the legacy grants when that realm cannot be found
* issue: Remove files that earlier versions shipped but no longer use (the root `cycle.js` and `functions.php`, legacy locale files and `.travis.yml`), plus the development-only `tests/` tree, when the plugin is upgraded
* issue: Bind the cycle text domain on the Cycle tab, correct the pt-PT plural forms and remove the orphan `ka.mo` catalog
* issue: Use PHP 8 syntax; the plugin now requires PHP 8.2 or later
* issue: Refresh the README's release and source compatibility and installation guidance
* feature: Extend the Graph Width options up to 1500 pixels, adding 800 to 1500 in 100 pixel steps
* feature: Add Ukrainian, Bosnian, Croatian, Serbian and 15 African locale catalogs, so the plugin ships all 42 Cacti locales
* feature: Show the filter toolbar actions as buttons
* dev: Move `functions.php` to `includes/functions.php` and `cycle.js` to `js/cycle.js`, and load PHP files with `require`/`require_once` so a missing file fails fast
* dev: Add a Pest test suite with security, unit and integration coverage, PHPStan level 8 typing and PHPDoc for every function
* dev: Measure CI coverage with xdebug and enforce patch coverage of changed lines
* dev: Pin the CI database image, shared test dependencies, GitHub Actions and the reusable i18n validation workflow to fixed versions, disable persisted checkout credentials, and limit workflow permissions and runtime
* dev: Validate translations and the POT template in CI, and fail CI when the Cacti log is missing, unreadable or contains errors
* dev: Ship a `manifest.json` file manifest and validate it in CI
* dev: Normalize line endings to LF and move contributor guidance to `AGENTS.md`

--- 4.3 ---

* issue#19: Correct warnings in the latest Cacti with cycle_config_form not existing

--- 4.2 ---

* issue#10: Non-numeric value when clicking 'Cycle' tab
* issue#11: Unable to edit user settings
* issue#13: Graphs do not show when entering 'Cycle' tab from another page
* issue#14: Countdown timer does not stop when requested
* issue#16: Cycle Javascript does not always refresh during updates

--- 4.1 ---

* feature: Change layout to be responsive
* feature: Change filtering to be more consistent with Cacti framework

--- 4.0 ---

* feature: Support for Cacti 1.0
* issue#3: Legend is not functioning properly in Cycle
* issue#4: Errors in Cacti log when specific graph list is used

--- 3.1 ---

* feature: Compatibility with new Themes engine

--- 2.3 ---

* bug#0002113: Several graph settings are not preserved during session
* bug#0002115: The filtering did not work as expected
* bug#0002114: Graphs are not cycled correctly
* bug#0002120: No graphs not shown if default deny policy used
* fix: Ordering of Tree Graph ID's breaks cycling

--- 2.2 ---

* fix: defaults keep getting reset

--- 2.1 ---

* feature: Support for Ugroup Plugin

--- 2.0 ---

* feature: Allow searching through graphs with regular expression
* feature: Allow selecting both tree and leaves
* feature: Add Columns and Graphs Per Page to Interface
* feature: Make the Cycle Settings page more readable
* feature: Convert all Ajax calls to use jQuery instead
* bug: Make the scanning for next and previous graphs more efficient
* bug: Remove 'Graphs' dropdown for all cases

--- 1.3 ---

* bug: the legend view does not work when refresh page.
* bug: 'Prev' and 'Next' does not work correctly with dropdown menu.
* bug: delay interval does not work correctly.
* bug: the graph cannot be duplicated.
* feature: host tree support.
* feature: permission check support.

--- 1.2 ---

* bug: Fix issue where realms can be damaged when upgrading

--- 1.1 ---

* compat: Allow proper navigation text generation

--- 1.0 ---

* feature: Adding support for 0.8.7f
* compat: Dropping support for PIA 1.x

--- 0.8 ---

* feature: Fixed custom tree mod view
* feature: Fixed timespan function in default view
* feature: Fixed guest access permission
* feature: Improved control panel
* feature: Added tree selector(Custom graph rotation only)
* feature: Added graph selector
* feature: Added legend display control
* feature: Added graph control buttons

--- 0.7 ---

* feature: Add timespan selector and graph window
* feature: Implement buttons and not links for next/pref/stop/start
* feature: Make PIA2.x compatible
* feature: Auto Upgrade

--- 0.6 ---

* feature: Ability for cycle to use a Tree and cycle through the Leaf's instead of just graphs.

--- 0.3 ---

* feature: Converted the rotation code to use AJAX so the page does not fully refresh every time.
* feature: Added custom graph rotation

--- 0.2 ---

* feature; Added Previous/Next/Stop Buttons

--- 0.1 ---

* Initial release

-----------------------------------------------
Copyright (c) 2004-2026 - The Cacti Group, Inc.

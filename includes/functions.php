<?php
/*
 +-------------------------------------------------------------------------+
 | Copyright (C) 2004-2026 The Cacti Group                                 |
 |                                                                         |
 | This program is free software; you can redistribute it and/or           |
 | modify it under the terms of the GNU General Public License             |
 | as published by the Free Software Foundation; either version 2          |
 | of the License, or (at your option) any later version.                  |
 |                                                                         |
 | This program is distributed in the hope that it will be useful,         |
 | but WITHOUT ANY WARRANTY; without even the implied warranty of          |
 | MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the           |
 | GNU General Public License for more details.                            |
 +-------------------------------------------------------------------------+
 | Cacti: The Complete RRDTool-based Graphing Solution                     |
 +-------------------------------------------------------------------------+
 | This code is designed, written, and maintained by the Cacti Group. See  |
 | about.php and/or the AUTHORS file for specific developer information.   |
 +-------------------------------------------------------------------------+
 | http://www.cacti.net/                                                   |
 +-------------------------------------------------------------------------+
*/

require_once(__DIR__ . '/../setup.php');

$graphs_ppage = [
	1   => __('%d Graph', 1, 'cycle'),
	2   => __('%d Graphs', 2, 'cycle'),
	4   => __('%d Graphs', 4, 'cycle'),
	6   => __('%d Graphs', 6, 'cycle'),
	8   => __('%d Graphs', 8, 'cycle'),
	9   => __('%d Graphs', 9, 'cycle'),
	10  => __('%d Graphs', 10, 'cycle'),
	12  => __('%d Graphs', 12, 'cycle'),
	15  => __('%d Graphs', 15, 'cycle'),
	16  => __('%d Graphs', 16, 'cycle'),
	18  => __('%d Graphs', 18, 'cycle'),
	20  => __('%d Graphs', 20, 'cycle'),
	24  => __('%d Graphs', 24, 'cycle'),
	25  => __('%d Graphs', 25, 'cycle'),
	28  => __('%d Graphs', 28, 'cycle'),
	30  => __('%d Graphs', 30, 'cycle'),
	32  => __('%d Graphs', 32, 'cycle'),
	35  => __('%d Graphs', 35, 'cycle'),
	36  => __('%d Graphs', 36, 'cycle'),
	40  => __('%d Graphs', 40, 'cycle'),
	42  => __('%d Graphs', 42, 'cycle'),
	48  => __('%d Graphs', 48, 'cycle'),
	50  => __('%d Graphs', 50, 'cycle'),
	60  => __('%d Graphs', 60, 'cycle'),
	70  => __('%d Graphs', 70, 'cycle'),
	80  => __('%d Graphs', 80, 'cycle'),
	90  => __('%d Graphs', 90, 'cycle'),
	100 => __('%d Graphs', 100, 'cycle')
];

$graph_cols = [
	1  => __('%d Column', 1, 'cycle'),
	2  => __('%d Columns', 2, 'cycle'),
	3  => __('%d Columns', 3, 'cycle'),
	4  => __('%d Columns', 4, 'cycle'),
	5  => __('%d Columns', 5, 'cycle'),
	6  => __('%d Columns', 6, 'cycle'),
	7  => __('%d Columns', 7, 'cycle'),
	8  => __('%d Columns', 8, 'cycle')
];

/**
 * Persists the submitted Cycle filter form values (timespan, refresh
 * delay, graphs-per-page, columns, height, width, legend, regex filter)
 * as per-user settings. Invoked from cycle.php's dispatcher when the
 * request's 'action' is 'save', called via the filter toolbar's Save
 * button.
 *
 * @return void
 */
function save_settings(): void {
	// csrf-magic only validates POST, so a GET must not change settings
	if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
		http_response_code(405);

		return;
	}

	validate_request_vars();

	if (sizeof($_REQUEST)) {
		foreach ($_REQUEST as $var => $value) {
			switch($var) {
				case 'timespan':
					set_user_setting('cycle_timespan', get_request_var('timespan'));

					break;
				case 'delay':
					set_user_setting('cycle_delay', get_request_var('delay'));

					break;
				case 'graphs':
					set_user_setting('cycle_graphs', get_request_var('graphs'));

					break;
				case 'cols':
					set_user_setting('cycle_columns', get_request_var('cols'));

					break;
				case 'height':
					set_user_setting('cycle_height', get_request_var('height'));

					break;
				case 'width':
					set_user_setting('cycle_width', get_request_var('width'));

					break;
				case 'legend':
					if ($value == 'true') {
						$value = 'on';
					} else {
						$value = '';
					}

					set_user_setting('cycle_legend', $value);

					break;
				case 'rfilter':
					set_user_setting('cycle_filter', get_request_var('rfilter'));

					break;
			}
		}
	}

	validate_request_vars(true);
}

/**
 * Validates and persists (in session) the Cycle page's filter request
 * variables (id, tree/leaf, graphs-per-page, columns, width, height,
 * timespan, delay, legend, regex filter), defaulting each to the user's
 * saved setting or the plugin's global configuration. Called from
 * cycle.php's main flow and from save_settings() before/after applying
 * changes.
 *
 * @param bool $force Whether to force re-reading the underlying user/
 *                    config settings rather than using cached values;
 *                    defaults to false.
 *
 * @return void
 */
function validate_request_vars($force = false): void {
	cycle_config_settings(true);

	// ================= input validation and session storage =================
	$filters = [
		'id' => [
			'filter'  => FILTER_VALIDATE_INT,
			'default' => '-1'
			],
		'tree_id' => [
			'filter'  => FILTER_VALIDATE_INT,
			'default' => read_config_option('cycle_custom_graphs_tree', $force),
			],
		'leaf_id' => [
			'filter'  => FILTER_VALIDATE_INT,
			'default' => '-2'
			],
		'graphs' => [
			'filter'  => FILTER_VALIDATE_INT,
			'default' => read_user_setting('cycle_graphs', read_config_option('cycle_graphs'), $force)
			],
		'cols' => [
			'filter'  => FILTER_VALIDATE_INT,
			'default' => read_user_setting('cycle_columns', read_config_option('cycle_columns'), $force)
			],
		'width' => [
			'filter'  => FILTER_VALIDATE_INT,
			'default' => read_user_setting('cycle_width', read_config_option('cycle_width'), $force)
			],
		'height' => [
			'filter'  => FILTER_VALIDATE_INT,
			'default' => read_user_setting('cycle_height', read_config_option('cycle_height'), $force)
			],
		'timespan' => [
			'filter'  => FILTER_VALIDATE_INT,
			'default' => read_user_setting('cycle_timespan', read_config_option('cycle_timespan'), $force)
			],
		'delay' => [
			'filter'  => FILTER_VALIDATE_INT,
			'default' => read_user_setting('cycle_delay', read_config_option('cycle_delay'), $force)
			],
		'legend' => [
			'filter'  => FILTER_CALLBACK,
			'default' => read_user_setting('cycle_legend', read_config_option('cycle_legend'), $force),
			'options' => ['options' => 'sanitize_search_string']
			],
		'rfilter' => [
			'filter'  => FILTER_VALIDATE_IS_REGEX,
			'pageset' => true,
			'default' => read_user_setting('cycle_filter', '', $force),
			'options' => ['options' => 'sanitize_search_string']
			]
	];

	validate_store_request_vars($filters, 'sess_cycle');
	// ================= input validation =================

	cycle_normalize_request_vars();
}

/**
 * Replaces any graphs-per-page, column, width, height, or delay request
 * value that is not one of the options offered in the filter toolbar
 * with a default, so a crafted request cannot make a page render an
 * unbounded number of graphs or pass a negative SQL LIMIT.
 *
 * @return void
 */
function cycle_normalize_request_vars(): void {
	global $graphs_ppage, $graph_cols, $cycle_width, $cycle_height, $page_refresh_interval;

	$limits = [
		'graphs' => [$graphs_ppage, 4],
		'cols'   => [$graph_cols, 2],
		'width'  => [$cycle_width, 400],
		'height' => [$cycle_height, 100],
		'delay'  => [$page_refresh_interval, 60],
	];

	foreach ($limits as $var => [$options, $fallback]) {
		if (!is_array($options) || !cacti_sizeof($options)) {
			continue;
		}

		$value = get_request_var($var);

		if (!is_numeric($value) || !array_key_exists((int) $value, $options)) {
			set_request_var($var, array_key_exists($fallback, $options) ? $fallback : array_key_first($options));
		}
	}
}

/**
 * Returns the requested graph tree id when the current user may view that
 * tree, otherwise the configured default tree when the user may view it,
 * otherwise the first tree the user may view.
 *
 * @param mixed $tree_id   The requested graph_tree.id.
 * @param array $tree_list The trees the current user may view, as returned
 *                         by get_allowed_trees().
 *
 * @return int The tree id to display, or 0 when the user may view no trees.
 */
function cycle_resolve_tree_id($tree_id, array $tree_list): int {
	$allowed = array_map('intval', array_column($tree_list, 'id'));

	foreach ([$tree_id, read_config_option('cycle_custom_graphs_tree')] as $candidate) {
		if (is_numeric($candidate) && in_array((int) $candidate, $allowed, true)) {
			return (int) $candidate;
		}
	}

	return cacti_sizeof($allowed) ? $allowed[0] : 0;
}

/**
 * Seeds this plugin's default per-user settings (delay, timespan,
 * columns, graphs, height, width, font, filter, legend, etc.) for the
 * current session user the first time they visit the Cycle page in a
 * session, without overwriting any values the user has already saved.
 * Called from cycle.php's main flow before validating request variables.
 *
 * @return void
 */
function cycle_set_defaults(): void {
	$user = $_SESSION['sess_user_id'];

	if (!isset($_SESSION['sess_cycle_defaults'])) {
		$defaults = [
			'cycle_delay'              => '60',
			'cycle_timespan'           => '5',
			'cycle_columns'            => '2',
			'cycle_graphs'             => '4',
			'cycle_height'             => '100',
			'cycle_width'              => '400',
			'cycle_font_size'          => '8',
			'cycle_font_face'          => '',
			'max_length'               => '100',
			'cycle_filter'             => '',
			'cycle_font_color'         => '1',
			'cycle_legend'             => '',
			'cycle_custom_graphs_type' => '2'
		];

		foreach ($defaults as $name => $value) {
			$current = db_fetch_cell_prepared('SELECT value
				FROM settings_user
				WHERE name = ?
				AND user_id = ?',
				[$name, $user]);

			if ($current === false) {
				db_execute_prepared('REPLACE INTO settings_user
					(user_id, name, value)
					VALUES (?, ?, ?)',
					[$user, $name, $value]);
			}
		}

		$_SESSION['sess_cycle_defaults'] = true;
	}
}

/**
 * Builds the WHERE clause and bound parameters for a pagination query, so
 * every pass of get_next_graphid() (forward, wraparound, and previous page)
 * stays inside the configured graph selection and regular expression
 * filter.
 *
 * @param string|null $id_operator      Comparison operator applied to the
 *                                      starting graph id ('>=' or '<'), or
 *                                      null for no starting point.
 * @param int         $graph_id         The starting graph id.
 * @param string      $filter           Regular expression matched against
 *                                      the graph title, or '' for none.
 * @param array       $local_graph_ids  Graph ids from the selected tree or
 *                                      leaf; empty when tree selection is
 *                                      not active.
 * @param array|null  $custom_graph_ids Graph ids from the custom graph list,
 *                                      or null when no custom list applies.
 *
 * @return array A two element array of the WHERE clause (or '') and its
 *               bound parameters.
 */
function cycle_graph_where(?string $id_operator, int $graph_id, string $filter, array $local_graph_ids, ?array $custom_graph_ids): array {
	$sql_where  = [];
	$sql_params = [];

	if ($id_operator === '>=' || $id_operator === '<') {
		$sql_where[]  = "gl.id $id_operator ?";
		$sql_params[] = $graph_id;
	}

	if ($filter != '') {
		$sql_where[]  = 'gtg.title_cache RLIKE ?';
		$sql_params[] = $filter;
	}

	// Ids come from graph_tree_items or the numeric custom list; cast to int
	// rather than binding so very large trees stay under the placeholder limit
	foreach ([$local_graph_ids, $custom_graph_ids ?? []] as $ids) {
		if (cacti_sizeof($ids)) {
			$sql_where[] = 'gl.id IN(' . implode(',', array_map('intval', $ids)) . ')';
		}
	}

	return [cacti_sizeof($sql_where) ? 'WHERE ' . implode(' AND ', $sql_where) : '', $sql_params];
}

/**
 * Builds the list of graphs to display on the current page of the Cycle
 * rotation (honoring the configured graph source - all graphs, a custom
 * list, or a tree/leaf selection - plus any regex title filter), and
 * determines the next/previous graph id to use when the rotation
 * advances or the user clicks Prev/Next. Called from cycle_graphs() for
 * every AJAX refresh of the cycled graphs.
 *
 * This function builds a graphs array of the number of graphs requested;
 * this graph array is used for rendering. In addition, when the user
 * hits next, or the graphs cycle, we need to know the next graph id to
 * display, calculated based upon the offset $graphpp. If we overflow, we
 * start from the beginning (the second section) until we either run out
 * of rows or reach the $graphpp limit. Finally, we don't grab all graphs
 * at once, since that takes too much memory on big systems.
 *
 * @param int    $graphpp    The number of graphs to display per page.
 * @param string $filter     A regular expression to filter graph titles
 *                           by (matched against title_cache via SQL
 *                           RLIKE); '' for no filter.
 * @param int    $graph_tree The graph tree id to scope graphs to, when
 *                           the plugin is configured for tree-based
 *                           selection.
 * @param int    $leaf_id    The tree leaf id to scope graphs to, when the
 *                           plugin is configured for tree-based
 *                           selection.
 *
 * @return void
 *
 * @global int   $id             Set from the request's 'id'; used as the
 *                                starting point for locating the current
 *                                graph.
 * @global int   $graph_id       Set to the current page's first graph id
 *                                for the caller to use.
 * @global array $graphs         Set to the map of local_graph_id => graph
 *                                detail for the current page, for the
 *                                caller to render.
 * @global int   $next_graph_id  Set to the graph id that should start the
 *                                next page/rotation, or 0 when none was
 *                                found.
 * @global int   $prev_graph_id  Set to the graph id that should start the
 *                                previous page when the user clicks Prev.
 */
function get_next_graphid($graphpp, $filter, $graph_tree, $leaf_id): void {
	global $id, $graph_id, $graphs, $next_graph_id, $prev_graph_id;
	$local_graph_ids  = [];
	$custom_graph_ids = null;

	// if no default graph list has been specified, default to 0
	$type = read_config_option('cycle_custom_graphs_type');
	$list = read_config_option('cycle_custom_graphs_list');

	if ($type == 1 && $list == '') {
		$type = 0;
	}

	switch($type) {
		case '0':
		case '1':
		case '2':
			$graph_id = (int) $id;
			$graphpp  = max(1, (int) $graphpp);

			if ($graph_id <= 0) {
				$graph_id = 0;
			}

			if ($type == 1) {
				$custom_graph_ids = [];

				foreach (explode(',', read_config_option('cycle_custom_graphs_list')) as $case) {
					$case = trim($case);

					if (ctype_digit($case)) {
						$custom_graph_ids[] = (int) $case;
					}
				}

				sort($custom_graph_ids);

				if (!cacti_sizeof($custom_graph_ids)) {
					$custom_graph_ids = [0];
				}
			} elseif ($type == 2) {
				$graph_data      = get_tree_graphs($graph_tree, $leaf_id);
				$local_graph_ids = [];

				if (sizeof($graph_data)) {
					$local_graph_ids = array_keys($graph_data);
					sort($local_graph_ids);
				}

				if (!sizeof($local_graph_ids)) {
					break;
				}
			}

			[$sql_where, $sql_params] = cycle_graph_where('>=', $graph_id, $filter, $local_graph_ids, $custom_graph_ids);

			$done          = false;
			$next_found    = false;
			$start         = 0;
			$next_graph_id = 0;
			$prev_graph_id = 0;
			$title         = '';
			$graphs        = [];
			$i             = 0;
			$curr_found    = false;

			/* Build a graphs array of the number of graphs requested
			 * this graph array will be used for rendering.  In addition
			 * when the user hit's next, or the graphs cycle, we need
			 * to know the next graph id to display.  Calculate that
			 * based upon the offset $graphpp.  If we overflow,  start
			 * from the beginning, which is the second section until
			 * we either run out of rows, or reach the $graphpp limit.
			 *
			 * Finally, don't try to grap all graphs at once.  It takes
			 * too much memory on big systems.
			 */

			// first pass is moving up in ids
			while (!$done) {
				$sql = "SELECT
				gl.id,
				gtg.title_cache
				FROM graph_local AS gl
				INNER JOIN graph_templates_graph AS gtg
				ON (gtg.local_graph_id=gl.id)
				$sql_where
				ORDER BY gl.id ASC
				LIMIT $start, $graphpp";

				$rows = db_fetch_assoc_prepared($sql, $sql_params);

				if (sizeof($rows)) {
					foreach ($rows as $row) {
						if (is_graph_allowed($row['id'])) {
							if (!$curr_found) {
								$graph_id   = $row['id'];
								$title      = $row['title_cache'];
								$curr_found = true;

								$graphs[$graph_id]['graph_id'] = $graph_id;
								$i++;
							} else {
								if (sizeof($graphs) < $graphpp) {
									$graphs[$row['id']]['graph_id'] = $row['id'];
									$i++;
								} else {
									$next_graph_id = $row['id'];
									$next_found    = true;

									break;
								}
							}
						}
					}
				}

				if ($next_graph_id > 0) {
					$done = true;
				} elseif (sizeof($rows) == 0) {
					$done = true;
				} else {
					$start += $graphpp;
				}
			}

			/* If we did not find all the graphs requested,
			 * move backwards from lowest graph id until the
			 * array is fully populated or we run out of graphs.
			 */
			if (sizeof($graphs) < $graphpp || $next_graph_id == 0) {
				// setup the standard filters less the starting range, in other words start from the first graph
				[$sql_where, $sql_params] = cycle_graph_where(null, 0, $filter, $local_graph_ids, $custom_graph_ids);

				$start      = 0;
				$done       = false;
				$next_found = false;

				while (!$done) {
					$sql = "SELECT
					gl.id,
					gtg.title_cache
					FROM graph_local AS gl
					INNER JOIN graph_templates_graph AS gtg
					ON (gtg.local_graph_id=gl.id)
					$sql_where
					ORDER BY gl.id ASC
					LIMIT $start, $graphpp";

					$rows = db_fetch_assoc_prepared($sql, $sql_params);

					if (sizeof($rows)) {
						foreach ($rows as $row) {
							if (is_graph_allowed($row['id'])) {
								if (!$curr_found) {
									$graph_id                      = $row['id'];
									$title                         = $row['title_cache'];
									$curr_found                    = true;
									$graphs[$graph_id]['graph_id'] = $graph_id;
									$i++;
								} else {
									if (sizeof($graphs) < $graphpp) {
										$graphs[$row['id']]['graph_id'] = $row['id'];
										$i++;
									} else {
										$next_graph_id = $row['id'];
										$next_found    = true;

										break;
									}
								}
							}
						}
					}

					if ($next_graph_id > 0) {
						$done = true;
					} elseif (sizeof($rows) == 0) {
						$done = true;
					} else {
						$start += $graphpp;
					}
				}
			}

			/* When a user hits the 'Prev' button, we have to go backwards.
			 * Therefore, find the graph_id that would have to be used as
			 * the starting point if the user were to hit the 'Prev' button.
			 *
			 * Just like the 'Next' button, we need to scan the database until
			 * we reach the $graphpp variable or until we run out of rows.  We
			 * also have to adjust for underflow in this case.
			 */
			[$sql_where, $sql_params] = cycle_graph_where('<', (int) $graph_id, $filter, $local_graph_ids, $custom_graph_ids);

			$done    = false;
			$start   = 0;
			$pgraphs = [];

			while (!$done) {
				$sql = "SELECT gl.id,
				gtg.title_cache
				FROM graph_local AS gl
				INNER JOIN graph_templates_graph AS gtg
				ON (gtg.local_graph_id=gl.id)
				$sql_where
				ORDER BY id DESC
				LIMIT $start, $graphpp";

				$rows = db_fetch_assoc_prepared($sql, $sql_params);

				if (sizeof($rows)) {
					foreach ($rows as $row) {
						if (is_graph_allowed($row['id'])) {
							if (sizeof($pgraphs) < ($graphpp - 1)) {
								$pgraphs[] = $row['id'];
							} else {
								$prev_graph_id = $row['id'];

								break;
							}
						}
					}
				}

				if ($prev_graph_id > 0) {
					$done = true;
				} elseif (sizeof($rows) == 0) {
					$done = true;
				} else {
					$start += $graphpp;
				}
			}

			/* Now handle the underflow case, when we have not
			 * completed building the $pgraphs array to the
			 * correct size.
			 */
			if ($prev_graph_id == 0) {
				[$sql_where, $sql_params] = cycle_graph_where(null, 0, $filter, $local_graph_ids, $custom_graph_ids);

				$start = 0;
				$done  = false;

				while (!$done) {
					$sql = "SELECT gl.id,
					gtg.title_cache
					FROM graph_local AS gl
					INNER JOIN graph_templates_graph AS gtg
					ON (gtg.local_graph_id=gl.id)
					$sql_where
					ORDER BY id DESC
					LIMIT $start, $graphpp";

					$rows = db_fetch_assoc_prepared($sql, $sql_params);

					if (sizeof($rows)) {
						foreach ($rows as $row) {
							if (is_graph_allowed($row['id'])) {
								if (sizeof($pgraphs) < ($graphpp - 1)) {
									$pgraphs[] = $row['id'];
								} else {
									$prev_graph_id = $row['id'];

									break;
								}
							}
						}
					}

					if ($prev_graph_id > 0) {
						$done = true;
					} elseif (sizeof($rows) == 0) {
						$done = true;
					} else {
						$start += $graphpp;
					}
				}
			}

			break;
	}
}

/**
 * Recursively collects the local_graph_id => title_cache map of every
 * graph reachable from a Cacti graph tree branch (a specific leaf, or
 * every leaf under the tree root), resolving both directly-attached
 * graphs and graphs belonging to attached hosts, and honoring the
 * current user's tree/device visibility permissions. Called from
 * get_next_graphid() when the plugin is configured for tree-based graph
 * selection.
 *
 * @param int $tree_id The graph_tree.id to collect graphs from.
 * @param int $leaf_id The graph_tree_items.id to start from: -2 selects
 *                     the tree's top-level items only; a positive id
 *                     selects that leaf's children; -1 (or any other
 *                     non-positive value) applies no parent filter,
 *                     selecting every item under the tree at all
 *                     levels.
 *
 * @return array Map of local_graph_id to its title_cache, for every
 *               allowed graph found under the given tree/leaf.
 */
function get_tree_graphs($tree_id, $leaf_id): array {
	$graphs   = [];
	$hosts    = [];
	$outArray = [];

	if (is_tree_allowed($tree_id)) {
		$sql_params = [];

		if ($leaf_id == -2) {
			$sql_leaf     = 'parent = ? AND';
			$sql_params[] = 0;
		} elseif ($leaf_id > 0) {
			$sql_leaf     = 'parent = ? AND';
			$sql_params[] = (int) $leaf_id;
		} else {
			$sql_leaf = '';
		}

		$sql_params[] = (int) $tree_id;

		$items = db_fetch_assoc_prepared('SELECT *
			FROM graph_tree_items AS gti
			WHERE ' . $sql_leaf . ' graph_tree_id = ?',
			$sql_params);

		if (sizeof($items)) {
			foreach ($items as $i) {
				if ((empty($i['title'])) && ($i['local_graph_id'] > 0)) {
					$graphs[$i['local_graph_id']] = $i['local_graph_id'];
				} elseif ($i['host_id'] > 0 && is_device_allowed($i['host_id'])) {
					$hosts[$i['host_id']] = $i['host_id'];
				} elseif ($leaf_id > -2) {
					$outArray += get_tree_graphs($tree_id, $i['id']);
				}
			}
		}

		$hosts  = array_map('intval', $hosts);
		$graphs = array_map('intval', $graphs);

		if (sizeof($hosts) && sizeof($graphs)) {
			$graphs = get_allowed_graphs('(h.id IN(' . implode(',', $hosts) . ') OR gl.id IN(' . implode(',', $graphs) . '))');
		} elseif (sizeof($hosts)) {
			$graphs = get_allowed_graphs('(h.id IN(' . implode(',', $hosts) . '))');
		} elseif (sizeof($graphs)) {
			$graphs = get_allowed_graphs('(gl.id IN(' . implode(',', $graphs) . '))');
		}
	}

	if (cacti_sizeof($graphs)) {
		foreach ($graphs as $i) {
			$outArray[$i['local_graph_id']] = $i['title_cache'];
		}
	}

	return ($outArray);
}

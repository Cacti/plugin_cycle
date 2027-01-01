<?php
/*
 +-------------------------------------------------------------------------+
 | Copyright (C) 2004-2026 The Cacti Group                                 |
 +-------------------------------------------------------------------------+
 | Cacti: The Complete RRDtool-based Graphing Solution                     |
 +-------------------------------------------------------------------------+
*/

// Unit coverage for save_settings() persisting the Save button's fields.

beforeAll(function () {
	require_once __DIR__ . '/../../includes/functions.php';
});

beforeEach(function () {
	// A leftover plugin_config fixture would otherwise trigger the upgrade
	// check, and its file prune, against the real checkout
	cycle_test_reset_db_mocks();
	cycle_test_reset_user_settings();
	$_REQUEST = [];
});

afterEach(function () {
	$_REQUEST = [];
	unset($_SERVER['REQUEST_METHOD']);
	test_set_request([]);
	test_set_config_option('cycle_custom_graphs_tree', '');

	foreach (['graphs_ppage', 'graph_cols', 'cycle_width', 'cycle_height', 'page_refresh_interval'] as $global) {
		unset($GLOBALS[$global]);
	}
});

it('saves the rotation delay posted by the Save button', function () {
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_REQUEST = ['delay' => '300', 'graphs' => '4', 'legend' => 'true'];
	test_set_request($_REQUEST);

	save_settings();

	expect($GLOBALS['__test_user_settings'])->toMatchArray([
		'cycle_delay'  => '300',
		'cycle_graphs' => '4',
		'cycle_legend' => 'on',
	]);
	expect(array_column($GLOBALS['__test_validated_request_vars'], 'prefix'))->toBe(['sess_cycle', 'sess_cycle']);
});

it('does not save settings from a GET request', function () {
	$_SERVER['REQUEST_METHOD'] = 'GET';
	$_REQUEST = ['delay' => '120', 'rfilter' => 'core'];
	test_set_request($_REQUEST);

	save_settings();

	expect($GLOBALS['__test_user_settings'])->toBe([]);
	expect($GLOBALS['__test_validated_request_vars'])->toBe([]);
});

it('replaces page size and dimension values that are not offered in the toolbar', function () {
	$GLOBALS['graphs_ppage']          = [4 => '4 Graphs', 10 => '10 Graphs'];
	$GLOBALS['graph_cols']            = [1 => '1 Column', 2 => '2 Columns'];
	$GLOBALS['cycle_width']           = [400 => '400 Pixels'];
	$GLOBALS['cycle_height']          = [100 => '100 Pixels'];
	$GLOBALS['page_refresh_interval'] = [60 => '1 Minute', 300 => '5 Minutes'];
	test_set_request(['graphs' => '1000000', 'cols' => '1', 'width' => '-5', 'height' => '100', 'delay' => '0']);

	cycle_normalize_request_vars();

	expect([get_request_var('graphs'), get_request_var('cols'), get_request_var('width'), get_request_var('height'), get_request_var('delay')])
		->toEqual([4, '1', 400, '100', 60]);
});

it('only resolves graph trees the user may view', function () {
	$trees = [['id' => '3', 'name' => 'A'], ['id' => '7', 'name' => 'B']];

	test_set_config_option('cycle_custom_graphs_tree', '7');
	expect(cycle_resolve_tree_id('3', $trees))->toBe(3);
	expect(cycle_resolve_tree_id('99', $trees))->toBe(7);

	test_set_config_option('cycle_custom_graphs_tree', '99');
	expect(cycle_resolve_tree_id('', $trees))->toBe(3);
	expect(cycle_resolve_tree_id('3', []))->toBe(0);
});

it('uses the setting of the administrator until the user saves one', function () {
	test_set_config_option('cycle_graphs', '10');
	test_set_config_option('cycle_delay', '300');
	test_set_config_option('cycle_height', '200');

	try {
		validate_request_vars();

		expect(array_map(fn ($name) => $GLOBALS['__test_validated_request_vars'][0]['filters'][$name]['default'], ['graphs', 'delay', 'height']))->toBe(['10', '300', '200']);

		set_user_setting('cycle_graphs', '4');
		validate_request_vars();

		expect(array_map(fn ($name) => $GLOBALS['__test_validated_request_vars'][1]['filters'][$name]['default'], ['graphs', 'delay', 'height']))->toBe(['4', '300', '200']);
	} finally {
		foreach (['cycle_graphs', 'cycle_delay', 'cycle_height'] as $name) {
			test_set_config_option($name, '');
		}
	}
});

it('stores nothing for a user who only opens the page', function () {
	expect(file_get_contents(__DIR__ . '/../../cycle.php'))->not->toContain('cycle_set_defaults')
		->and(file_get_contents(__DIR__ . '/../../includes/functions.php'))->not->toContain('INTO settings_user');
});

it('saves the selected tree and leaf, and opens the page with them', function (array $posted, array $saved, array $opened) {
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_REQUEST                  = $posted;
	test_set_request($_REQUEST);
	test_set_config_option('cycle_custom_graphs_tree', '7');

	save_settings();

	expect($GLOBALS['__test_user_settings'])->toBe($saved);

	$filters = array_pop($GLOBALS['__test_validated_request_vars'])['filters'];

	expect([$filters['tree_id']['default'], $filters['leaf_id']['default']])->toBe($opened);
})->with([
	'a tree and a leaf'      => [['rfilter' => 'core', 'tree_id' => '3', 'leaf_id' => '12'], ['cycle_filter' => 'core', 'cycle_tree_id' => '3', 'cycle_leaf_id' => '12'], ['3', '12']],
	'all levels'             => [['tree_id' => '3', 'leaf_id' => '-1'], ['cycle_tree_id' => '3', 'cycle_leaf_id' => '-1'], ['3', '-1']],
	'a tree without leaves'  => [['tree_id' => '3', 'leaf_id' => ''], ['cycle_tree_id' => '3', 'cycle_leaf_id' => '-2'], ['3', '-2']],
	'a list, without a tree' => [['tree_id' => '', 'leaf_id' => ''], [], ['7', '-2']],
]);

it('takes the top level for a leaf of another tree', function ($leaf_id, array $found, int $expected) {
	$asked = [];
	cycle_test_mock_db('db_fetch_cell_prepared', fn ($sql) => str_contains($sql, 'graph_tree_items'), function ($sql, $params) use (&$asked, $found) {
		$asked = $params;

		return $found[$params[0]] ?? '';
	});

	expect(cycle_resolve_leaf_id($leaf_id, 3))->toBe($expected);
	expect($asked)->toBe((int) $leaf_id > 0 ? [(int) $leaf_id, 3] : []);
})->with([
	'its own leaf'       => ['12', [12 => '12'], 12],
	'of another tree'    => ['13', [12 => '12'], -2],
	'all levels'         => ['-1', [], -1],
	'the top level'      => ['-2', [], -2],
	'no leaf'            => ['', [], -2],
]);

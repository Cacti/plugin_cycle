<?php
/*
 +-------------------------------------------------------------------------+
 | Copyright (C) 2004-2026 The Cacti Group                                 |
 +-------------------------------------------------------------------------+
 | Cacti: The Complete RRDtool-based Graphing Solution                     |
 +-------------------------------------------------------------------------+
*/

// Unit coverage for save_settings() persisting the Save button's fields.

if (!defined('FILTER_VALIDATE_IS_REGEX')) {
	define('FILTER_VALIDATE_IS_REGEX', 99999);
}

if (!function_exists('read_user_setting')) {
	function read_user_setting($name, $default = false, $force = false) {
		return $default;
	}
}

if (!function_exists('validate_store_request_vars')) {
	function validate_store_request_vars($filters, $sess_prefix = '') {
	}
}

if (!function_exists('set_user_setting')) {
	function set_user_setting($name, $value, $user = -1) {
		$GLOBALS['__test_user_settings'][$name] = $value;
	}
}

if (!function_exists('set_request_var')) {
	function set_request_var($name, $value) {
		$GLOBALS['__test_request'][$name] = $value;
	}
}

beforeAll(function () {
	require_once __DIR__ . '/../../includes/functions.php';
});

beforeEach(function () {
	$GLOBALS['__test_user_settings'] = [];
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
});

it('does not save settings from a GET request', function () {
	$_SERVER['REQUEST_METHOD'] = 'GET';
	$_REQUEST = ['delay' => '120', 'rfilter' => 'core'];
	test_set_request($_REQUEST);

	save_settings();

	expect($GLOBALS['__test_user_settings'])->toBe([]);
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

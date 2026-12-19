<?php
/*
 +-------------------------------------------------------------------------+
 | Copyright (C) 2004-2026 The Cacti Group                                 |
 +-------------------------------------------------------------------------+
 | Cacti: The Complete RRDtool-based Graphing Solution                     |
 +-------------------------------------------------------------------------+
*/

/*
 * Unit coverage for the plugin lifecycle contract functions in setup.php:
 * plugin_cycle_check_config(), plugin_cycle_upgrade(),
 * plugin_cycle_uninstall(), cycle_check_dependencies(), and
 * cycle_check_upgrade()'s page-guard and version-drift branches.
 */

beforeAll(function () {
	require_once __DIR__ . '/../../setup.php';
});

beforeEach(function () {
	cycle_test_reset_db_mocks();
	$GLOBALS['__test_db_calls']         = array();
	$GLOBALS['__test_registered_hooks'] = array();
	$_SERVER['PHP_SELF']                = '/cycle.php';
});

afterEach(function () {
	cycle_test_reset_db_mocks();
});

it('reports the config as always valid', function () {
	expect(plugin_cycle_check_config())->toBeTrue();
});

it('reports that no upgrade is pending', function () {
	expect(plugin_cycle_upgrade())->toBeFalse();
});

it('reports that its dependencies are always satisfied', function () {
	expect(cycle_check_dependencies())->toBeTrue();
});

it('performs no work on uninstall without raising an error', function () {
	expect(plugin_cycle_uninstall())->toBeNull();
});

it('skips the version check on pages that do not need it', function () {
	$_SERVER['PHP_SELF'] = '/graphs.php';

	cycle_check_upgrade();

	expect($GLOBALS['__test_db_calls'])->toBeEmpty();
});

it('does nothing when the plugin has never been installed', function () {
	cycle_check_upgrade();

	expect($GLOBALS['__test_registered_hooks'])->toBeEmpty();
});

it('re-registers hooks and updates plugin_config when an installed plugin version drifts', function () {
	$realBase = $GLOBALS['config']['base_path'];
	$info     = plugin_cycle_version();

	cycle_test_mock_db('db_fetch_row_prepared', 'plugin_config', array('version' => '0.0.0', 'status' => '1'));
	cycle_test_mock_db('db_fetch_cell_prepared', 'plugin_realms', '5');
	cycle_test_mock_db('db_fetch_cell_prepared', 'plugin_config', '42');

	// Sandbox base_path (a copy of the real INFO keeps the asserted params
	// identical) so the upgrade-time prune runs against a throwaway tree.
	$base = sys_get_temp_dir() . '/cycle-upg-' . uniqid();
	mkdir($base . '/plugins/cycle', 0777, true);
	copy($realBase . '/plugins/cycle/INFO', $base . '/plugins/cycle/INFO');
	$GLOBALS['config']['base_path'] = $base;

	try {
		cycle_check_upgrade();
	} finally {
		$GLOBALS['config']['base_path'] = $realBase;
	}

	expect($GLOBALS['__test_registered_hooks'])->not->toBeEmpty();
	expect($GLOBALS['__test_registered_realms'])->not->toBeEmpty();

	$updates = array_values(array_filter($GLOBALS['__test_db_calls'], function ($call) {
		return $call['fn'] === 'db_execute_prepared' && stripos($call['sql'], 'UPDATE plugin_config') !== false;
	}));

	expect($updates)->toHaveCount(1);
	expect($updates[0]['params'])->toBe(array($info['longname'], $info['author'], $info['homepage'], $info['version'], '42'));
});

/**
 * Runs cycle_check_upgrade() for a pre-1.0 install against a sandboxed
 * plugin directory and returns the user_auth_realm writes it made.
 *
 * @param string $realm_id The id the plugin_realms lookup returns.
 *
 * @return array The recorded db_execute_prepared() calls on user_auth_realm.
 */
$runLegacyUpgrade = function (string $realm_id): array {
	$realBase = $GLOBALS['config']['base_path'];

	cycle_test_mock_db('db_fetch_row_prepared', 'plugin_config', array('version' => '0.8', 'status' => '0'));
	cycle_test_mock_db('db_fetch_cell_prepared', function ($sql, $params) {
		return strpos($sql, 'plugin_realms') !== false && $params === array('cycle', 'cycle.php');
	}, $realm_id);
	cycle_test_mock_db('db_fetch_assoc_prepared', 'user_auth_realm', array(array('user_id' => '3')));

	$base = sys_get_temp_dir() . '/cycle-upg-' . uniqid();
	mkdir($base . '/plugins/cycle', 0777, true);
	copy($realBase . '/plugins/cycle/INFO', $base . '/plugins/cycle/INFO');
	$GLOBALS['config']['base_path'] = $base;

	try {
		cycle_check_upgrade();
	} finally {
		$GLOBALS['config']['base_path'] = $realBase;
	}

	return array_values(array_filter($GLOBALS['__test_db_calls'], function ($call) {
		return $call['fn'] === 'db_execute_prepared' && stripos($call['sql'], 'user_auth_realm') !== false;
	}));
};

it('moves pre-1.0 realm grants to the current realm on upgrade', function () use ($runLegacyUpgrade) {
	$realm_calls = $runLegacyUpgrade('5');

	expect($realm_calls)->toHaveCount(2);
	expect($realm_calls[0]['sql'])->toContain('INSERT INTO user_auth_realm');
	expect($realm_calls[0]['params'])->toBe(array(105, '3'));
	expect($realm_calls[1]['sql'])->toContain('DELETE FROM user_auth_realm');
	expect($realm_calls[1]['params'])->toBe(array('3', 42));
});

it('keeps pre-1.0 realm grants when the current realm is not registered', function () use ($runLegacyUpgrade) {
	expect($runLegacyUpgrade(''))->toBe(array());
});

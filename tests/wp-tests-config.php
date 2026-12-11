<?php
/**
 * WordPress test-suite configuration, driven by environment variables.
 *
 * Point WP_PHPUNIT__TESTS_CONFIG at this file (phpunit.xml.dist does). Override any value
 * with an environment variable, e.g. WP_TESTS_DB_HOST=127.0.0.1 composer test.
 *
 * The test suite DROPS AND RECREATES every table in WP_TESTS_DB_NAME: never point it at a
 * database you care about.
 *
 * @package WP101
 */

$wp101_env = static function ( $name, $default ) {
	$value = getenv( $name );

	return false === $value || '' === $value ? $default : $value;
};

define( 'ABSPATH', rtrim( $wp101_env( 'WP_CORE_DIR', dirname( __DIR__ ) . '/vendor/johnpbloch/wordpress-core' ), '/' ) . '/' );

define( 'DB_NAME', $wp101_env( 'WP_TESTS_DB_NAME', 'wp101_tests' ) );
define( 'DB_USER', $wp101_env( 'WP_TESTS_DB_USER', 'root' ) );
define( 'DB_PASSWORD', $wp101_env( 'WP_TESTS_DB_PASSWORD', '' ) );
define( 'DB_HOST', $wp101_env( 'WP_TESTS_DB_HOST', 'localhost' ) );
define( 'DB_CHARSET', 'utf8' );
define( 'DB_COLLATE', '' );

$table_prefix = 'wptests_'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Test Blog' );
define( 'WP_PHP_BINARY', 'php' );
define( 'WPLANG', '' );
define( 'WP_DEBUG', true );

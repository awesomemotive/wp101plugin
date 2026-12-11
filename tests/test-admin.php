<?php
/**
 * Tests for the plugin settings.
 *
 * @package WP101
 */

namespace WP101\Tests;

use WP_Error;
use WP101\Admin as Admin;
use WP101\API as API;

/**
 * Tests for the plugin settings UI, defined in includes/settings.php.
 */
class AdminTest extends TestCase {

	public function test_enqueue_scripts_registers_scripts() {
		$this->assertFalse( wp_style_is( 'wp101-admin', 'registered' ) );
		$this->assertFalse( wp_script_is( 'wp101-admin', 'registered' ) );

		Admin\enqueue_scripts( 'toplevel_page_wp101' );

		$this->assertTrue(
			wp_style_is( 'wp101-admin', 'enqueued' ),
			'The "wp101-admin" style should be enqueued on WP101 screens.'
		);
		$this->assertTrue(
			wp_script_is( 'wp101-admin', 'enqueued' ),
			'The "wp101-admin" script should be enqueued on WP101 screens.'
		);
	}

	public function test_enqueue_scripts_loads_compiled_assets() {
		Admin\enqueue_scripts( 'toplevel_page_wp101' );

		$script = wp_scripts()->registered['wp101-admin'];
		$style  = wp_styles()->registered['wp101-admin'];

		$this->assertStringEndsWith( '/build/admin.js', $script->src );
		$this->assertStringEndsWith( '/build/admin.css', $style->src );
		$this->assertSame( 'replace', $style->extra['rtl'], 'The right-to-left stylesheet should be registered.' );

		if ( file_exists( WP101_DIR . '/build/admin.asset.php' ) ) {
			$asset = require WP101_DIR . '/build/admin.asset.php';

			$this->assertSame( $asset['version'], $script->ver, 'The version should come from build/admin.asset.php.' );
			$this->assertSame( $asset['dependencies'], $script->deps );
		}
	}

	public function test_enqueue_scripts_passes_ajax_settings_to_the_script() {
		Admin\enqueue_scripts( 'toplevel_page_wp101' );

		$data = wp_scripts()->get_data( 'wp101-admin', 'data' );

		$this->assertStringContainsString( 'var wp101Admin', $data );
		$this->assertStringContainsString( 'admin-ajax.php', $data );
		$this->assertStringContainsString( '"nonce"', $data );
	}

	public function test_enqueue_scripts_only_runs_on_wp101_screens() {
		Admin\enqueue_scripts( 'edit.php' );

		$this->assertFalse( wp_style_is( 'wp101-admin', 'registered' ) );
		$this->assertFalse( wp_script_is( 'wp101-admin', 'registered' ) );
	}

	/**
	 * Ensure that WP101 assets are only enqueued on WP101 pages.
	 *
	 * @testWith ["some-hook", false]
	 *           ["wp101", true]
	 *           ["toplevel_page_wp101", true]
	 *           ["video-tutorials_page_wp101-settings", true]
	 *           ["video-tutorials_page_wp101-addons", true]
	 *           ["random-wp101", true]
	 *
	 * @param string $hook     The hook to be executed.
	 * @param bool   $enqueued Whether or not the assets should be enqueued for this hook.
	 */
	public function test_enqueue_scripts_enqueues_on_wp101_pages( $hook, bool $enqueued ) {
		Admin\enqueue_scripts( $hook );

		$this->assertSame( $enqueued, wp_style_is( 'wp101-admin', 'enqueued' ) );
		$this->assertSame( $enqueued, wp_script_is( 'wp101-admin', 'enqueued' ) );

		if ( $enqueued ) {
			$this->assertSame( 10, has_action( 'admin_notices', 'WP101\Admin\display_api_errors' ) );
		}
	}

	public function test_get_addon_capability() {
		$this->assertEquals(
			'publish_posts',
			Admin\get_addon_capability(),
			'Default should be "publish_posts".'
		);

		add_filter( 'wp101_addon_capability', function () {
			return 'my_capability';
		} );

		$this->assertEquals(
			'my_capability',
			Admin\get_addon_capability(),
			'Value should be overridden via the wp101_addon_capability filter.'
		);
	}

	public function test_register_menu_pages() {
		wp_set_current_user( $this->factory()->user->create( [
			'role' => 'administrator',
		] ) );

		$menu     = $this->get_menu_items();
		$children = array_values( array_unique( wp_list_pluck( $menu['children'], 2 ) ) );

		$this->assertEquals( 'wp101', $menu['parent'][2], 'Expected "wp101" as the menu slug.' );
		$this->assertSame( [ 'wp101', 'wp101-settings' ], $children, 'Expected the Lessons and Settings pages.' );

		// Ensure WordPress can generate corresponding menu page URLs.
		$this->assertNotEmpty( menu_page_url( 'wp101', false ) );
		$this->assertNotEmpty( menu_page_url( 'wp101-settings', false ) );
	}

	public function test_register_menu_pages_names_the_first_page_lessons() {
		wp_set_current_user( $this->factory()->user->create( [
			'role' => 'administrator',
		] ) );

		$menu = $this->get_menu_items();

		$this->assertSame( 'Lessons', $menu['children'][0][0] );
		$this->assertSame( 'read', $menu['children'][0][1], 'Any logged-in user may watch lessons.' );
		$this->assertSame( 'manage_options', $menu['children'][1][1], 'The wp101-settings page requires manage_options.' );
	}

	public function test_register_menu_pages_does_not_add_the_disabled_addons_page() {
		wp_set_current_user( $this->factory()->user->create( [
			'role' => 'administrator',
		] ) );

		$this->get_menu_items();

		$this->assertEmpty( menu_page_url( 'wp101-addons', false ) );
	}

	public function test_register_settings() {
		Admin\register_settings();

		$settings = get_registered_settings();

		$this->assertArrayHasKey( 'wp101_api_key', $settings );
		$this->assertEquals( 'wp101', $settings['wp101_api_key']['group'] );
		$this->assertEquals( 'WP101\Admin\sanitize_api_key', $settings['wp101_api_key']['sanitize_callback'] );
		$this->assertFalse( $settings['wp101_api_key']['show_in_rest'], 'The API key should never be exposed via the WP REST API.' );
	}

	/**
	 * Work around the well-known "when storing a new setting, the sanitize callback filter is
	 * is called twice" issue with the WordPress Settings API.
	 *
	 * @link   https://developer.wordpress.org/reference/functions/register_setting/#comment-content-2488
	 * @ticket https://github.com/liquidweb/wp101plugin/issues/73
	 */
	public function test_sanitize_api_key_is_only_called_once() {
		Admin\register_settings();

		$api = $this->mock_api();
		$api->shouldReceive( 'get_account' )
			->once()
			->andReturn( [ 'some-account-details' ] );

		// Call it twice, to mimic what we'd see when calling update_option() for a new option.
		sanitize_option( 'wp101_api_key', 'someKey' );
		sanitize_option( 'wp101_api_key', 'someKey' );

		ob_start();
		settings_errors();
		$output = ob_get_clean();

		$this->assertSelectorCount( 1, '#setting-error-api_key', $output );
	}

	public function test_settings_link_is_injected_into_plugin_action_links() {
		$actions = apply_filters( 'plugin_action_links_' . WP101_BASENAME, array() );

		$this->assertStringContainsString( get_admin_url( null, 'admin.php?page=wp101' ), $actions['settings'] );
	}

	public function test_is_relevant_series_without_restrictions() {
		$series = [
			'restrictions' => [
				'plugins' => [],
			],
		];

		$this->assertTrue(
			Admin\is_relevant_series( $series ),
			'Series without restrictions are always relevant.'
		);
	}

	public function test_is_relevant_series_with_unmet_restrictions() {
		$series = [
			'restrictions' => [
				'plugins' => [
					'some-plugin/some-plugin.php',
					'some-other-plugin/some-other-plugin.php',
				],
			],
		];

		update_option( 'active_plugins', [] );

		$this->assertFalse(
			Admin\is_relevant_series( $series ),
			'If requirements aren\'t met, the series is not relevant.'
		);
	}

	public function test_is_relevant_series_with_some_met_restrictions() {
		$series = [
			'restrictions' => [
				'plugins' => [
					'some-plugin/some-plugin.php',
					'some-other-plugin/some-other-plugin.php',
				],
			],
		];

		update_option( 'active_plugins', [
			'some-plugin/some-plugin.php',
		] );

		$this->assertTrue(
			Admin\is_relevant_series( $series ),
			'Only meeting a single requirement is necessary for relevancy.'
		);
	}

	public function test_is_relevant_series_with_all_met_restrictions() {
		$series = [
			'restrictions' => [
				'plugins' => [
					'some-plugin/some-plugin.php',
					'some-other-plugin/some-other-plugin.php',
				],
			],
		];

		update_option( 'active_plugins', [
			'some-plugin/some-plugin.php',
			'some-other-plugin/some-other-plugin.php',
		] );

		$this->assertTrue( Admin\is_relevant_series( $series ) );
	}

	public function test_is_relevant_series_can_be_overridden_via_filter() {
		$series = [
			'restrictions' => [
				'plugins' => [
					'some-plugin/some-plugin.php',
				],
			],
		];

		update_option( 'active_plugins', [] );

		add_filter( 'wp101_is_relevant_series', '__return_true' );

		$this->assertTrue( Admin\is_relevant_series( $series ) );
	}

	/**
	 * The Classic Editor course, as the API sends it.
	 */
	protected function classic_series() {
		return [
			'slug'         => 'wordpress-101',
			'restrictions' => [
				'plugins' => [
					'classic-editor/classic-editor.php',
					'fusion-core/fusion-core.php',
				],
			],
		];
	}

	/**
	 * A block editor course, as the API sends it.
	 */
	protected function block_series( $slug = 'wordpress101' ) {
		return [
			'slug'         => $slug,
			'restrictions' => [],
		];
	}

	/**
	 * @link https://github.com/awesomemotive/wp101plugin/issues/92
	 */
	public function test_block_editor_courses_are_hidden_when_the_block_editor_is_off() {
		update_option( 'active_plugins', [] );
		add_filter( 'use_block_editor_for_post_type', '__return_false' );

		$this->assertFalse( Admin\is_relevant_series( $this->block_series( 'wordpress101' ) ) );
		$this->assertFalse( Admin\is_relevant_series( $this->block_series( 'wordpress101-free' ) ) );
	}

	/**
	 * @link https://github.com/awesomemotive/wp101plugin/issues/92
	 */
	public function test_block_editor_courses_are_shown_when_the_block_editor_is_on() {
		update_option( 'active_plugins', [] );

		$this->assertTrue( Admin\is_relevant_series( $this->block_series( 'wordpress101' ) ) );
		$this->assertTrue( Admin\is_relevant_series( $this->block_series( 'wordpress101-free' ) ) );
	}

	/**
	 * @link https://github.com/awesomemotive/wp101plugin/issues/58
	 */
	public function test_classic_course_is_shown_when_the_block_editor_is_off_without_the_plugin() {
		update_option( 'active_plugins', [] );
		add_filter( 'use_block_editor_for_post_type', '__return_false' );

		$this->assertTrue( Admin\is_relevant_series( $this->classic_series() ) );
	}

	public function test_classic_course_is_hidden_when_only_the_block_editor_is_available() {
		update_option( 'active_plugins', [] );

		$this->assertFalse( Admin\is_relevant_series( $this->classic_series() ) );
	}

	/**
	 * Classic Editor set to let users switch editors leaves the block editor on: show both.
	 */
	public function test_both_courses_are_shown_when_users_can_switch_editors() {
		update_option( 'active_plugins', [ 'classic-editor/classic-editor.php' ] );
		update_option( 'classic-editor-allow-users', 'allow' );

		$this->assertTrue( Admin\is_relevant_series( $this->classic_series() ) );
		$this->assertTrue( Admin\is_relevant_series( $this->block_series() ) );
	}

	/**
	 * Classic Editor plugin active, block editor by default, users can't switch: nobody can
	 * reach the classic editor, so its course is hidden.
	 */
	public function test_classic_course_is_hidden_when_the_classic_editor_plugin_only_allows_blocks() {
		update_option( 'active_plugins', [ 'classic-editor/classic-editor.php' ] );
		update_option( 'classic-editor-replace', 'block' );
		update_option( 'classic-editor-allow-users', 'disallow' );

		$this->assertFalse( Admin\is_relevant_series( $this->classic_series() ) );
		$this->assertTrue( Admin\is_relevant_series( $this->block_series() ) );
	}

	public function test_classic_editor_plugin_settings_filter_is_respected() {
		update_option( 'active_plugins', [ 'classic-editor/classic-editor.php' ] );
		update_option( 'classic-editor-allow-users', 'disallow' );
		add_filter(
			'classic_editor_plugin_settings',
			function () {
				return [
					'editor'      => 'block',
					'allow-users' => true,
				];
			}
		);

		$this->assertTrue( Admin\is_relevant_series( $this->classic_series() ) );
	}

	/**
	 * Other plugins the Classic Editor course names, like Avada's Fusion Core, still show it.
	 */
	public function test_classic_course_is_shown_with_its_other_required_plugins() {
		update_option( 'active_plugins', [ 'fusion-core/fusion-core.php' ] );

		$this->assertTrue( Admin\is_relevant_series( $this->classic_series() ) );
	}

	public function test_series_editor_can_be_set_via_filter() {
		update_option( 'active_plugins', [] );
		add_filter( 'use_block_editor_for_post_type', '__return_false' );
		add_filter(
			'wp101_series_editor',
			function ( $editor, $series ) {
				return 'my-block-course' === $series['slug'] ? 'block' : $editor;
			},
			10,
			2
		);

		$this->assertFalse( Admin\is_relevant_series( $this->block_series( 'my-block-course' ) ) );
	}

	public function test_relevance_filter_runs_for_series_without_restrictions() {
		add_filter( 'wp101_is_relevant_series', '__return_false' );

		$this->assertFalse(
			Admin\is_relevant_series(
				[
					'slug'         => 'anything',
					'restrictions' => [],
				]
			)
		);
	}

	/**
	 * @link https://github.com/liquidweb/wp101plugin/issues/40
	 */
	public function test_render_addons_page_indicates_when_available_series_are_visible() {
		$api = $this->mock_api();
		$api->shouldReceive( 'get_playlist' )
			->andReturn( [
				'series' => [
					[
						'slug' => 'example-series',
					],
				],
			] );
		$api->shouldReceive( 'get_addons' )
			->andReturn( [
				'addons' => [
					[
						'title'              => 'Example Series',
						'slug'               => 'example-series',
						'meets_requirements' => true,
					],
				]
			] );

		ob_start();
		Admin\render_addons_page();
		$output = ob_get_clean();

		$this->assertStringContainsString( get_admin_url( null, 'admin.php?page=wp101' ), $output );
	}

	/**
	 * @link https://github.com/liquidweb/wp101plugin/issues/40
	 */
	public function test_render_addons_page_indicates_when_available_series_are_hidden() {
		$api = $this->mock_api();
		$api->shouldReceive( 'get_playlist' )
			->andReturn( [
				'series' => [
					[
						'slug' => 'example-series',
					],
				],
			] );
		$api->shouldReceive( 'get_addons' )
			->andReturn( [
				'addons' => [
					[
						'title'              => 'Example Series',
						'slug'               => 'example-series',
						'meets_requirements' => false,
					],
				]
			] );

		ob_start();
		Admin\render_addons_page();
		$output = ob_get_clean();

		$this->assertElementNotContains(
			get_admin_url( null, 'admin.php?page=wp101' ),
			'.wp101-addon-button a',
			$output
		);
		$this->assertSelectorCount( 1, '.wp101-addon .notice-info', $output );
	}

	/**
	 * @testWith ["wp101-no-api-key"]
	 * @link https://github.com/liquidweb/wp101plugin/issues/67
	 */
	public function test_special_wp_errors_are_skipped_in_error_output( $code ) {
		$api    = API::get_instance();
		$method = $this->get_accessible_method( $api, 'handle_error' );
		$method->invoke( $api, new WP_Error( $code, 'My error message' ) );

		ob_start();
		Admin\display_api_errors();
		$output = ob_get_clean();

		$this->assertStringNotContainsString( 'My error message', $output );
	}

	/**
	 * Retrieve the WP101 menu node(s) visible for the current user.
	 *
	 * @return array
	 */
	protected function get_menu_items() {
		global $menu, $submenu;

		do_action( 'admin_menu' );

		return [
			'parent'   => $menu[0],
			'children' => isset( $submenu['wp101'] ) ? $submenu['wp101'] : [],
		];
	}
}

<?php
/**
 * Tests for the redesigned WP101 admin app: views, notices, white label and watched lessons.
 *
 * @package WP101
 */

namespace WP101\Tests;

use WP101\Admin as Admin;
use WP101\Uninstall as Uninstall;

/**
 * Tests for the Lessons and Settings screens.
 */
class AppTest extends TestCase {

	public function set_up() {
		parent::set_up();

		wp_set_current_user( $this->factory()->user->create( [ 'role' => 'administrator' ] ) );
	}

	/**
	 * A playlist shaped like the /videos API response.
	 *
	 * @return array
	 */
	protected function playlist() {
		return [
			'series' => [
				[
					'title'        => 'WordPress 101',
					'slug'         => 'wordpress-101',
					'restrictions' => [],
					'topics'       => [
						[
							'title' => 'The Dashboard',
							'slug'  => 'the-dashboard',
							'url'   => 'https://example.test/watch/?v=1',
						],
						[
							'title' => 'Posts vs. Pages',
							'slug'  => 'posts-vs-pages',
							'url'   => 'https://example.test/watch/?v=2',
						],
					],
				],
				[
					'title'        => 'Only for some plugin',
					'slug'         => 'some-plugin-101',
					'restrictions' => [
						'plugins' => [ 'some-plugin/some-plugin.php' ],
					],
					'topics'       => [
						[
							'title' => 'Hidden lesson',
							'slug'  => 'hidden-lesson',
							'url'   => 'https://example.test/watch/?v=3',
						],
					],
				],
			],
		];
	}

	/**
	 * Render the Lessons screen with the given playlist.
	 *
	 * @param array|null $playlist Optional. Defaults to $this->playlist().
	 * @return string
	 */
	protected function render_lessons( $playlist = null ) {
		$this->set_static_property( \WP101\API::class, 'instance', null );
		$api = $this->mock_api();
		$api->shouldReceive( 'get_playlist' )->andReturn( null === $playlist ? $this->playlist() : $playlist );

		ob_start();
		Admin\render_listings_page();

		return ob_get_clean();
	}

	/**
	 * Render the Settings screen.
	 *
	 * @param array $playlist The playlist the API returns.
	 * @return string
	 */
	protected function render_settings( $playlist ) {
		$this->set_static_property( \WP101\API::class, 'instance', null );
		$api = $this->mock_api();
		$api->shouldReceive( 'get_playlist' )->andReturn( $playlist );

		ob_start();
		Admin\render_settings_page();

		return ob_get_clean();
	}

	/**
	 * Visible text of some markup, for "does this mention X" checks.
	 *
	 * @param string $html The markup.
	 * @return string
	 */
	protected function text_of( $html ) {
		return wp_strip_all_tags( $html );
	}

	public function test_lessons_screen_renders_the_app() {
		$this->set_api_key();
		$output = $this->render_lessons();

		$this->assertContainsSelector( '#wp101-app', $output );
		$this->assertContainsSelector( '.wp101-app--lessons', $output );
		$this->assertContainsSelector( '.wp101-app__header .is-active', $output );
		$this->assertContainsSelector( '#wp101-player', $output );
		$this->assertContainsSelector( '#wp101-theater-toggle', $output );
		$this->assertContainsSelector( '#wp101-fullscreen', $output );
		$this->assertContainsSelector( '#wp101-watch-toggle', $output );
		$this->assertContainsSelector( '#wp101-search', $output );
		$this->assertSelectorCount( 2, '.wp101-topic', $output, 'The plugin-specific series should be filtered out.' );
		$this->assertStringNotContainsString( 'data-media-slug="hidden-lesson"', $output );
	}

	public function test_lessons_carry_what_the_player_needs() {
		$this->set_api_key();
		$output = $this->render_lessons();

		$this->assertMatchesRegularExpression(
			'/<a href="#the-dashboard"\s+class="wp101-topic"\s+data-media-title="The Dashboard"\s+data-media-slug="the-dashboard"\s+data-media-src="[^"]+"\s+data-series-title="WordPress 101"\s+data-position="1"\s+data-series-count="2">/',
			$output
		);

		// The site is passed to the player so the API can check the domain.
		$this->assertStringContainsString( '&amp;host=' . site_url(), $output );
	}

	public function test_lessons_screen_shows_the_users_progress() {
		$this->set_api_key();
		update_user_meta( get_current_user_id(), 'wp101_watched_topics', [ 'posts-vs-pages' ] );

		$output = $this->render_lessons();

		$this->assertMatchesRegularExpression( '/class="wp101-topic is-watched"\s+data-media-title="Posts vs. Pages"/', $output );
		$this->assertMatchesRegularExpression( '/class="wp101-topic"\s+data-media-title="The Dashboard"/', $output );
		$this->assertStringContainsString( '1</span> of 2 watched', $output );
		$this->assertStringContainsString( 'width:50%', $output );
	}

	public function test_lessons_screen_explains_when_no_videos_load() {
		$this->set_api_key();
		$output = $this->render_lessons( [ 'series' => [] ] );

		$this->assertContainsSelector( '.wp101-empty', $output );
		$this->assertNotContainsSelector( '#wp101-player', $output );
	}

	public function test_settings_shows_connected_state() {
		$key    = $this->set_api_key();
		$output = $this->render_settings( $this->playlist() );

		$this->assertContainsSelector( '.wp101-status--connected', $output );
		$this->assertStringContainsString( '1 course is available', $this->text_of( $output ) );
		$this->assertStringContainsString( substr( $key, 0, 4 ), $output );
	}

	public function test_settings_shows_error_state_when_the_key_loads_nothing() {
		$this->set_api_key();
		$output = $this->render_settings( [ 'series' => [] ] );

		$this->assertContainsSelector( '.wp101-status--error', $output );
		$this->assertStringContainsString( 'wp101-key-display__hint is-error', $output );
	}

	public function test_settings_shows_disconnected_state_without_a_key() {
		$this->set_api_key( '' );
		$output = $this->render_settings( [ 'series' => [] ] );

		$this->assertContainsSelector( '.wp101-status--disconnected', $output );
		$this->assertContainsSelector( '.wp101-settings__aside', $output );
		$this->assertStringContainsString( 'href="https://wp101plugin.com"', $output );
	}

	/**
	 * White label: once a key is connected, nothing on either screen names the service.
	 */
	public function test_connected_screens_do_not_mention_the_service() {
		$this->set_api_key();

		foreach ( [ $this->render_lessons(), $this->render_settings( $this->playlist() ) ] as $output ) {
			$this->assertStringNotContainsStringIgnoringCase( 'wp101', $this->text_of( $output ) );
			$this->assertStringNotContainsString( 'wp101plugin.com', $output );
		}
	}

	public function test_disconnected_settings_tell_people_where_to_get_a_key() {
		$this->set_api_key( '' );
		$output = $this->render_settings( [ 'series' => [] ] );

		$this->assertStringContainsString( 'WP101', $this->text_of( $output ) );
	}

	public function test_admin_body_class_marks_wp101_screens() {
		set_current_screen( 'toplevel_page_wp101' );
		$this->assertStringContainsString( 'wp101-screen', Admin\admin_body_class( 'foo' ) );

		set_current_screen( 'dashboard' );
		$this->assertSame( 'foo', Admin\admin_body_class( 'foo' ) );
	}

	public function test_notices_are_removed_from_wp101_screens() {
		add_action( 'admin_notices', [ $this, 'third_party_notice' ] );
		add_action( 'all_admin_notices', [ $this, 'third_party_notice' ] );
		add_action( 'admin_notices', 'WP101\Admin\display_api_errors' );

		set_current_screen( 'toplevel_page_wp101' );
		Admin\isolate_admin_notices();

		$this->assertFalse( has_action( 'admin_notices' ), 'All admin_notices callbacks should be removed.' );
		$this->assertFalse( has_action( 'all_admin_notices' ) );
		$this->assertNotFalse(
			has_action( 'wp101_app_notices', 'WP101\Admin\display_api_errors' ),
			'The plugin\'s own notices should move into the app.'
		);
		$this->assertFalse( has_action( 'wp101_app_notices', [ $this, 'third_party_notice' ] ) );
	}

	public function test_notices_are_left_alone_on_other_screens() {
		add_action( 'admin_notices', [ $this, 'third_party_notice' ] );

		set_current_screen( 'dashboard' );
		Admin\isolate_admin_notices();

		$this->assertNotFalse( has_action( 'admin_notices', [ $this, 'third_party_notice' ] ) );
	}

	public function test_app_renders_its_own_notices_inside_the_app() {
		$this->set_api_key();
		add_action( 'wp101_app_notices', [ $this, 'third_party_notice' ] );

		$output = $this->render_lessons();

		$this->assertMatchesRegularExpression( '/<div class="wp101-app__notices">.*?<hr class="wp-header-end">.*?third-party-notice.*?<div class="wp101-app__body">/s', $output );
	}

	public function test_get_watched_topics_ignores_bad_data() {
		$user = $this->factory()->user->create();

		$this->assertSame( [], Admin\get_watched_topics( $user ) );

		update_user_meta( $user, 'wp101_watched_topics', 'not-an-array' );
		$this->assertSame( [], Admin\get_watched_topics( $user ) );

		update_user_meta( $user, 'wp101_watched_topics', [ 'a', 5, 'b' ] );
		$this->assertSame( [ 'a', 'b' ], Admin\get_watched_topics( $user ) );
	}

	public function test_uninstall_removes_watched_topics() {
		$user = $this->factory()->user->create();
		update_user_meta( $user, 'wp101_watched_topics', [ 'a' ] );

		Uninstall\uninstall_plugin();

		$this->assertSame( '', get_user_meta( $user, 'wp101_watched_topics', true ) );
	}

	public function test_invalid_api_responses_become_errors() {
		$this->set_api_key();

		add_filter(
			'pre_http_request',
			function () {
				return [
					'headers'  => [],
					'body'     => '<html>Bad gateway</html>',
					'response' => [ 'code' => 502 ],
					'cookies'  => [],
				];
			}
		);

		$method   = $this->get_accessible_method( \WP101\API::get_instance(), 'send_request' );
		$response = $method->invoke( \WP101\API::get_instance(), 'GET', '/videos' );

		remove_all_filters( 'pre_http_request' );

		$this->assertWPError( $response );
		$this->assertSame( 'wp101-api', $response->get_error_code() );
	}

	/**
	 * A stand-in for a notice from another plugin.
	 */
	public function third_party_notice() {
		echo '<div class="notice third-party-notice"><p>Buy my plugin!</p></div>';
	}
}

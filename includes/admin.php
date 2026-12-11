<?php
/**
 * Admin UI for WP101.
 *
 * @package WP101
 */

namespace WP101\Admin;

use WP101\API;
use WP101\Migrate as Migrate;
use WP101\TemplateTags as TemplateTags;

defined( 'ABSPATH' ) || exit;

/**
 * Register the plugin textdomain.
 */
function register_textdomain() {
	load_plugin_textdomain( 'wp101', false, basename( dirname( WP101_BASENAME ) ) . '/languages' );
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\register_textdomain' );

/**
 * Register scripts and styles to be used in WP admin.
 *
 * @param string $hook The page being loaded.
 */
function enqueue_scripts( $hook ) {
	// Only enqueue on WP101 pages.
	if ( false !== strpos( $hook, 'wp101' ) ) {
		$asset = TemplateTags\asset( 'admin' );

		TemplateTags\register_style( 'wp101-admin', 'admin' );

		wp_register_script(
			'wp101-admin',
			$asset['script'],
			$asset['dependencies'],
			$asset['version'],
			true
		);

		wp_localize_script(
			'wp101-admin',
			'wp101Admin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wp101-watched' ),
			)
		);

		wp_enqueue_style( 'wp101-admin' );
		wp_enqueue_script( 'wp101-admin' );

		add_action( 'admin_notices', __NAMESPACE__ . '\display_api_errors' );
	}
}

add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\enqueue_scripts' );

/**
 * Flag the WP101 screens so they can render as a full-width app.
 *
 * @param string $classes Space-separated admin body classes.
 *
 * @return string
 */
function admin_body_class( $classes ) {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	if ( $screen && false !== strpos( $screen->id, 'wp101' ) ) {
		$classes .= ' wp101-screen';
	}

	return $classes;
}

add_filter( 'admin_body_class', __NAMESPACE__ . '\admin_body_class' );

/**
 * Whether the current admin screen is one of the WP101 app screens.
 *
 * @return bool
 */
function is_wp101_screen() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	return $screen && false !== strpos( $screen->id, 'wp101' );
}

/**
 * Keep third-party and core notices (update nags, plugin promos, etc.) off the WP101 screens.
 *
 * Every callback on the admin notice hooks is removed. The plugin's own notice callbacks are
 * moved to the `wp101_app_notices` action, which the app renders in its own notices area.
 */
function isolate_admin_notices() {
	global $wp_filter;

	if ( ! is_wp101_screen() ) {
		return;
	}

	$hooks = array( 'admin_notices', 'all_admin_notices', 'network_admin_notices', 'user_admin_notices' );
	$ours  = array();

	foreach ( $hooks as $hook ) {
		if ( empty( $wp_filter[ $hook ] ) ) {
			continue;
		}

		foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( is_string( $callback['function'] ) && 0 === strpos( ltrim( $callback['function'], '\\' ), 'WP101\\' ) ) {
					$ours[] = array( $callback['function'], $priority );
				}
			}
		}

		remove_all_actions( $hook );
	}

	foreach ( $ours as $callback ) {
		add_action( 'wp101_app_notices', $callback[0], $callback[1] );
	}
}

add_action( 'in_admin_header', __NAMESPACE__ . '\isolate_admin_notices', PHP_INT_MAX );

/**
 * Retrieve the slugs of the topics the given user has marked as watched.
 *
 * @param int $user_id Optional. Defaults to the current user.
 *
 * @return string[]
 */
function get_watched_topics( $user_id = 0 ) {
	$watched = get_user_meta( $user_id ? $user_id : get_current_user_id(), 'wp101_watched_topics', true );

	return is_array( $watched ) ? array_values( array_filter( $watched, 'is_string' ) ) : array();
}

/**
 * AJAX: mark a topic as watched (or not) for the current user.
 */
function ajax_set_watched() {
	check_ajax_referer( 'wp101-watched', 'nonce' );

	if ( ! current_user_can( 'read' ) ) {
		wp_send_json_error( null, 403 );
	}

	$slug = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';

	if ( '' === $slug ) {
		wp_send_json_error( null, 400 );
	}

	$watched = get_watched_topics();
	$watched = array_values( array_diff( $watched, array( $slug ) ) );

	if ( ! empty( $_POST['watched'] ) && '0' !== $_POST['watched'] ) {
		$watched[] = $slug;
	}

	update_user_meta( get_current_user_id(), 'wp101_watched_topics', $watched );

	wp_send_json_success( array( 'watched' => $watched ) );
}

add_action( 'wp_ajax_wp101_set_watched', __NAMESPACE__ . '\ajax_set_watched' );

/**
 * Retrieve the capability necessary for users to view/purchase add-ons.
 *
 * @return string A WordPress capability name.
 */
function get_addon_capability() {

	/**
	 * Determine the capability a user must possess in order to purchase WP101 add-ons.
	 *
	 * @param string $capability The capability name.
	 */
	return apply_filters( 'wp101_addon_capability', 'publish_posts' );
}

/**
 * Register the WP101 settings page.
 */
function register_menu_pages() {
	add_menu_page(
		_x( 'Video Tutorials', 'page title', 'wp101' ),
		_x( 'Video Tutorials', 'menu title', 'wp101' ),
		'read',
		'wp101',
		__NAMESPACE__ . '\render_listings_page',
		'dashicons-video-alt3'
	);

	add_submenu_page(
		'wp101',
		_x( 'Video Tutorials', 'page title', 'wp101' ),
		_x( 'Lessons', 'menu title', 'wp101' ),
		'read',
		'wp101',
		__NAMESPACE__ . '\render_listings_page'
	);

	add_submenu_page(
		'wp101',
		_x( 'Video Tutorials Settings', 'page title', 'wp101' ),
		_x( 'Settings', 'menu title', 'wp101' ),
		'manage_options',
		'wp101-settings',
		__NAMESPACE__ . '\render_settings_page'
	);

//	$addons = TemplateTags\api()->get_addons();
//
//	if ( ! empty( $addons['addons'] ) ) {
//		add_submenu_page(
//			'wp101',
//			_x( 'WP101 Add-ons', 'page title', 'wp101' ),
//			_x( 'Add-ons', 'menu title', 'wp101' ),
//			get_addon_capability(),
//			'wp101-addons',
//			__NAMESPACE__ . '\render_addons_page'
//		);
//	}
}

add_action( 'admin_menu', __NAMESPACE__ . '\register_menu_pages' );

/**
 * Add a link to the WP101 plugin settings page on the plugin page.
 *
 * @param array $links Links currently being displayed for this plugin.
 *
 * @return array The filtered $links array.
 */
function plugin_settings_link( $links ) {
	$links['settings'] = sprintf(
		'<a href="%1$s">%2$s</a>',
		get_admin_url( null, 'admin.php?page=wp101-settings' ),
		_x( 'Settings', 'plugin links', 'wp101' )
	);

	return $links;
}

add_action( 'plugin_action_links_' . WP101_BASENAME, __NAMESPACE__ . '\plugin_settings_link' );

/**
 * Register the settings within WordPress.
 */
function register_settings() {
	register_setting(
		'wp101',
		'wp101_api_key',
		[
			'description'       => __( 'The key used to authenticate with WP101plugin.com.', 'wp101' ),
			'sanitize_callback' => __NAMESPACE__ . '\sanitize_api_key',
			'show_in_rest'      => false,
		]
	);
}

add_action( 'admin_init', __NAMESPACE__ . '\register_settings' );

/**
 * Sanitize callback for the wp101_api_key setting.
 *
 * @param string $key The provided API key.
 *
 * @return string The sanitized key.
 */
function sanitize_api_key( $key ) {
	static $sanitized_api_key;

	$key = sanitize_text_field( $key );

	// Simply return the key if it's already been sanitized once.
	if ( true === $sanitized_api_key ) {
		return $key;
	}

	// Ensure this won't be run in its entirety a second time.
	$sanitized_api_key = true;

	// Verify the API key against the API.
	$api = TemplateTags\api();
	$api->set_api_key( $key );

	// If the key is valid, inform the user.
	if ( $api->get_account() ) {
		add_settings_error(
			'wp101',
			'api_key',
			sprintf(

			/*
			 * Translators: %1$s is a confirmation message, %2$s is the playlist page URL, and %3$s
			 * is the link anchor text.
			 */
				'%1$s <a href="%2$s">%3$s</a>',
				esc_html__( 'Your API key ready to go:', 'wp101' ),
				esc_attr( get_admin_url( null, 'admin.php?page=wp101' ) ),
				esc_html__( 'start watching video tutorials!', 'wp101' )
			),
			'updated'
		);
	} else {
		add_settings_error( 'wp101', 'api_key', __( 'This API key is either invalid or has reached its maximum number of domains.', 'wp101' ), 'error' );
		$key = '';
	}

	return $key;
}

/**
 * Render the WP101 add-ons page.
 */
function render_addons_page() {
	$api       = TemplateTags\api();
	$addons    = $api->get_addons();
	$purchased = wp_list_pluck( $api->get_playlist()['series'], 'slug' );

	include WP101_VIEWS . '/add-ons.php';
}

/**
 * Render the WP101 listings page.
 */
function render_listings_page() {
	$api        = TemplateTags\api();
	$playlist   = $api->get_playlist();

	// Filter out irrelevant series.
	$playlist['series'] = array_filter( $playlist['series'], __NAMESPACE__ . '\is_relevant_series' );
	$watched            = get_watched_topics();

	include WP101_VIEWS . '/listings.php';
}

/**
 * Render the WP101 settings page.
 */
function render_settings_page() {
	$series_count = 0;

	if ( TemplateTags\api()->has_api_key() ) {
		$playlist     = TemplateTags\api()->get_playlist();
		$series_count = count( array_filter( $playlist['series'], __NAMESPACE__ . '\is_relevant_series' ) );
	}

	include WP101_VIEWS . '/settings.php';
}

/**
 * Flush the public key after saving the private key.
 */
function clear_public_api_key() {
	delete_transient( API::get_instance()->get_public_api_key_name() );

	// Prime the cache with the new public + private keys.
	$api = TemplateTags\api();
	$api->clear_api_key();
	$api->get_public_api_key();
}

add_action( 'update_option_wp101_api_key', __NAMESPACE__ . '\clear_public_api_key' );

/**
 * Determine whether or not a series is relevant to the current site.
 *
 * Relevancy is determined based on three factors:
 *
 * 1. Is the series written for one editor (block or classic)? If so, can this site use it?
 * 2. Does the series define any specific plugin requirements?
 * 3. If so, does this site meet those requirements?
 *
 * For example, a series about Jetpack might specify that it should only be displayed on sites
 * running Jetpack — if a site doesn't have Jetpack installed and activated, don't bother
 * displaying the series.
 *
 * @param array $series The series object, as returned from the API.
 *
 * @return bool Whether or not the series should be displayed.
 */
function is_relevant_series( $series ) {
	$editor       = series_editor( $series );
	$plugins      = isset( $series['restrictions']['plugins'] ) ? (array) $series['restrictions']['plugins'] : array();
	$plugins_met  = empty( $plugins ) || array_filter( $plugins, 'is_plugin_active' );
	$block_editor = site_uses_block_editor();

	if ( 'block' === $editor ) {
		$is_relevant = $block_editor && $plugins_met;
	} elseif ( 'classic' === $editor ) {
		$is_relevant = ! $block_editor || classic_editor_still_reachable( $plugins );
	} else {
		$is_relevant = (bool) $plugins_met;
	}

	/**
	 * Filter whether a series should be shown on this site.
	 *
	 * @param bool  $is_relevant Whether the series' editor and plugin requirements are met.
	 * @param array $series      The series.
	 */
	return (bool) apply_filters( 'wp101_is_relevant_series', $is_relevant, $series );
}

/**
 * Which editor a series is written for.
 *
 * The API doesn't say, so block editor series are known by slug, and any series that needs the
 * Classic Editor plugin is a classic editor series.
 *
 * @param array $series The series object, as returned from the API.
 *
 * @return string|null 'block', 'classic', or null when the series works with either editor.
 */
function series_editor( $series ) {
	$slug    = isset( $series['slug'] ) ? $series['slug'] : '';
	$plugins = isset( $series['restrictions']['plugins'] ) ? (array) $series['restrictions']['plugins'] : array();
	$editor  = null;

	if ( in_array( $slug, array( 'wordpress101', 'wordpress101-free' ), true ) ) {
		$editor = 'block';
	} elseif ( in_array( 'classic-editor/classic-editor.php', $plugins, true ) ) {
		$editor = 'classic';
	}

	/**
	 * Filter which editor a series is written for.
	 *
	 * @param string|null $editor 'block', 'classic', or null when the series works with either.
	 * @param array       $series The series.
	 */
	$editor = apply_filters( 'wp101_series_editor', $editor, $series );

	return in_array( $editor, array( 'block', 'classic' ), true ) ? $editor : null;
}

/**
 * Whether a classic editor series is still of use while the block editor is on for posts.
 *
 * With the block editor on, the classic editor is only reachable through the Classic Editor
 * plugin when it lets users switch editors. Any other plugin the series names (such as Avada's
 * Fusion Core) still counts as before.
 *
 * @param array $plugins The plugins the series names in its restrictions.
 *
 * @return bool
 */
function classic_editor_still_reachable( $plugins ) {
	$classic_editor = 'classic-editor/classic-editor.php';
	$other_plugins  = array_diff( $plugins, array( $classic_editor ) );

	if ( array_filter( $other_plugins, 'is_plugin_active' ) ) {
		return true;
	}

	return is_plugin_active( $classic_editor ) && classic_editor_users_can_switch();
}

/**
 * Whether the Classic Editor plugin lets users choose their editor.
 *
 * Mirrors how the plugin reads its own settings, which it keeps private: the
 * classic_editor_plugin_settings filter first, then the network options on multisite, then the
 * site option.
 *
 * @return bool
 */
function classic_editor_users_can_switch() {
	$settings = apply_filters( 'classic_editor_plugin_settings', false );

	if ( is_array( $settings ) ) {
		return ! empty( $settings['allow-users'] );
	}

	if ( is_multisite() ) {
		$defaults = apply_filters(
			'classic_editor_network_default_settings',
			array(
				'editor'      => 'block' === get_network_option( null, 'classic-editor-replace' ) ? 'block' : 'classic',
				'allow-users' => false,
			)
		);

		if ( 'allow' !== get_network_option( null, 'classic-editor-allow-sites' ) ) {
			return ! empty( $defaults['allow-users'] );
		}

		$site_option = get_option( 'classic-editor-allow-users' );

		return $site_option ? 'allow' === $site_option : ! empty( $defaults['allow-users'] );
	}

	return 'allow' === get_option( 'classic-editor-allow-users' );
}

/**
 * Whether posts on this site are edited with the block editor.
 *
 * This respects every way of turning the block editor off: the Classic Editor plugin (when users
 * can't switch editors), the Disable Gutenberg plugin, themes and the
 * use_block_editor_for_post_type filter.
 *
 * @return bool
 */
function site_uses_block_editor() {
	if ( ! function_exists( 'use_block_editor_for_post_type' ) ) {
		require_once ABSPATH . 'wp-admin/includes/post.php';
	}

	return (bool) use_block_editor_for_post_type( 'post' );
}

/**
 * Inject admin notices from the API into WP Admin, but only on WP101 pages.
 */
function display_api_errors() {
	$api  = TemplateTags\api();
	$skip = [
		'wp101-no-api-key',
	];

	foreach ( $api->get_errors() as $error ) {
		if ( in_array( $error->get_error_code(), $skip, true ) ) {
			continue;
		}

		// phpcs:disable Generic.WhiteSpace.ScopeIndent.IncorrectExact
		?>

		<div class="notice notice-error">
			<p><?php echo wp_kses_post( $error->get_error_message() ); ?></p>
		</div>

		<?php // phpcs:enable Generic.WhiteSpace.ScopeIndent.IncorrectExact
	}
}

<?php
/**
 * Shared header for the WP101 admin screens: title, tabs and a right-hand slot.
 *
 * @global string $wp101_current_tab   Either 'lessons' or 'settings'.
 * @global string $wp101_header_aside  Optional. Escaped HTML for the right side of the header.
 *
 * @package WP101
 */

defined( 'ABSPATH' ) || exit;

$wp101_tabs = array(
	'lessons' => array(
		'label' => _x( 'Lessons', 'admin tab', 'wp101' ),
		'url'   => admin_url( 'admin.php?page=wp101' ),
		'cap'   => 'read',
	),
	'settings' => array(
		'label' => _x( 'Settings', 'admin tab', 'wp101' ),
		'url'   => admin_url( 'admin.php?page=wp101-settings' ),
		'cap'   => 'manage_options',
	),
);

?>
<header class="wp101-app__header">
	<div class="wp101-app__brand">
		<h1 class="wp101-app__title">
			<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M10 9.5v5l4.5-2.5z" fill="currentColor"></path></svg>
			<?php echo esc_html_x( 'Video Tutorials', 'admin app title', 'wp101' ); ?>
		</h1>
		<nav class="wp101-app__tabs" aria-label="<?php esc_attr_e( 'Video tutorials sections', 'wp101' ); ?>">
			<?php foreach ( $wp101_tabs as $wp101_tab_id => $wp101_tab ) : ?>
				<?php if ( current_user_can( $wp101_tab['cap'] ) ) : ?>
					<a href="<?php echo esc_url( $wp101_tab['url'] ); ?>"
						class="wp101-app__tab<?php echo $wp101_tab_id === $wp101_current_tab ? ' is-active' : ''; ?>"
						<?php echo $wp101_tab_id === $wp101_current_tab ? 'aria-current="page"' : ''; ?>>
						<?php echo esc_html( $wp101_tab['label'] ); ?>
					</a>
				<?php endif; ?>
			<?php endforeach; ?>
		</nav>
	</div>
	<?php if ( ! empty( $wp101_header_aside ) ) : ?>
		<div class="wp101-app__header-aside">
			<?php echo $wp101_header_aside; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the caller. ?>
		</div>
	<?php endif; ?>
</header>
<div class="wp101-app__notices">
	<?php
	/*
	 * WordPress moves stray notices to just after .wp-header-end, so keeping it here makes
	 * anything that slips through land inside this area instead of breaking the layout.
	 */
	?>
	<hr class="wp-header-end">
	<?php
	if ( 'settings' === $wp101_current_tab ) {
		settings_errors();
	}

	/**
	 * Print notices inside the WP101 app. The plugin's own admin notices are moved here.
	 */
	do_action( 'wp101_app_notices' );
	?>
</div>

<?php
/**
 * WP101 settings page.
 *
 * @global int $series_count The number of series available with the current key, or 0.
 *
 * @package WP101
 */

use WP101\TemplateTags as TemplateTags;

defined( 'ABSPATH' ) || exit;

$api_key      = TemplateTags\get_api_key();
$via_constant = defined( 'WP101_API_KEY' );

/*
 * Mask the API key, showing only the first four characters.
 *
 * The rest should be replaced with "&#9679;", a Unicode black circle.
 *
 * Masked keys will look something like: "ABCD●●●●●●●●●●●●●●●●●●●●●●●●●●●●".
 */
$masked = str_pad(
	substr( $api_key, 0, 4 ),
	4 + 7 * ( strlen( $api_key ) - 4 ),
	'&#9679;',
	STR_PAD_RIGHT
);

if ( empty( $api_key ) ) {
	$status = 'disconnected';
	$status_label = __( 'Not connected', 'wp101' );
} elseif ( $series_count ) {
	$status = 'connected';
	$status_label = __( 'Connected', 'wp101' );
} else {
	$status = 'error';
	$status_label = __( 'Can’t reach your videos', 'wp101' );
}

$wp101_current_tab  = 'settings';
$wp101_header_aside = sprintf(
	'<span class="wp101-status wp101-status--%1$s"><span class="wp101-status__dot" aria-hidden="true"></span>%2$s</span>',
	esc_attr( $status ),
	esc_html( $status_label )
);

?>

<div class="wrap wp101-app wp101-app--settings wp101-settings">
	<?php require WP101_VIEWS . '/partials/app-header.php'; ?>

	<div class="wp101-app__body">
		<div class="wp101-settings__main">

			<section class="wp101-setting" id="api-key">
				<div class="wp101-setting__label">
					<h2><?php echo esc_html_x( 'API key', 'settings section heading', 'wp101' ); ?></h2>
					<?php if ( empty( $api_key ) ) : ?>
						<p><?php esc_html_e( 'Your API key enables your WordPress site to connect to WP101 and retrieve all of your videos.', 'wp101' ); ?></p>
					<?php else : ?>
						<p><?php esc_html_e( 'Your API key connects this site to your video library.', 'wp101' ); ?></p>
					<?php endif; ?>
				</div>

				<div class="wp101-setting__control">
					<?php if ( $via_constant ) : ?>

						<div id="wp101-api-key-set-via-constant-notice" class="wp101-inline-note">
							<p><strong><?php esc_html_e( 'Your API key is defined in your wp-config.php file.', 'wp101' ); ?></strong></p>
							<p><?php esc_html_e( 'To make changes, please open your wp-config.php file in a text editor and look for the line that includes:', 'wp101' ); ?></p>
							<pre><code>define( 'WP101_API_KEY', '...' );</code></pre>
						</div>

					<?php else : ?>

						<div id="wp101-settings-api-key-form" <?php echo ! empty( $api_key ) ? 'class="hide-if-js"' : ''; ?>>
							<form method="post" action="options.php" class="wp101-key-form">
								<?php settings_fields( 'wp101' ); ?>

								<label for="wp101-api-key" class="wp101-key-form__label"><?php esc_html_e( 'Paste your API key', 'wp101' ); ?></label>
								<input name="wp101_api_key" id="wp101-api-key" type="text" class="regular-text code" autocomplete="off" spellcheck="false" />

								<div class="wp101-key-form__actions">
									<?php submit_button( __( 'Save and connect', 'wp101' ), 'primary', 'submit', false ); ?>
									<?php if ( ! empty( $api_key ) ) : ?>
										<button type="button" class="button" id="wp101-settings-cancel-replace" hidden><?php esc_html_e( 'Cancel', 'wp101' ); ?></button>
									<?php endif; ?>
								</div>
							</form>
						</div>

					<?php endif; ?>

					<?php if ( ! empty( $api_key ) ) : ?>

						<div id="wp101-settings-api-key-display" class="wp101-key-display">
							<div class="wp101-key-display__row">
								<code><?php echo esc_html( $masked ); ?></code>
								<?php if ( ! $via_constant ) : ?>
									<button id="wp101-settings-replace-api-key" type="button" class="button"><?php esc_html_e( 'Replace key', 'wp101' ); ?></button>
								<?php endif; ?>
							</div>

							<?php if ( 'connected' === $status ) : ?>
								<p class="wp101-key-display__hint is-ok">
									<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
									<span>
									<?php
									echo wp_kses_post(
										sprintf(
											/* Translators: %1$s is the number of courses, %2$s is the URL of the lessons page. */
											_n( '%1$s course is available under <a href="%2$s">Lessons</a>.', '%1$s courses are available under <a href="%2$s">Lessons</a>.', $series_count, 'wp101' ),
											number_format_i18n( $series_count ),
											esc_url( admin_url( 'admin.php?page=wp101' ) )
										)
									);
									?>
									</span>
								</p>
							<?php elseif ( 'error' === $status ) : ?>
								<p class="wp101-key-display__hint is-error">
									<?php esc_html_e( 'This key is saved, but no videos could be loaded with it. Check that it’s still active and that this site’s domain is allowed in your account.', 'wp101' ); ?>
								</p>
							<?php endif; ?>
						</div>

					<?php endif; ?>
				</div>
			</section>

			<?php if ( empty( $api_key ) ) : ?>
				<section class="wp101-setting">
					<div class="wp101-setting__label">
						<h2><?php esc_html_e( 'Managing many sites?', 'wp101' ); ?></h2>
						<p><?php esc_html_e( 'Set the key once in wp-config.php. This page then shows it as locked.', 'wp101' ); ?></p>
					</div>
					<div class="wp101-setting__control">
						<pre class="wp101-code"><code>define( 'WP101_API_KEY', '...' );</code></pre>
					</div>
				</section>
			<?php endif; ?>
		</div>

		<?php if ( empty( $api_key ) ) : ?>
		<aside class="wp101-settings__aside">
			<h2><?php esc_html_e( 'Don’t have an API key?', 'wp101' ); ?></h2>
			<p><?php esc_html_e( 'Get one with a WP101 Plugin subscription. It takes about a minute.', 'wp101' ); ?></p>
			<a href="https://wp101plugin.com" class="button wp101-button-outline" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Get your key', 'wp101' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'wp101' ); ?></span>
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17L17 7M9 7h8v8"></path></svg>
			</a>
		</aside>
		<?php endif; ?>
	</div>
</div>

<?php
/**
 * Show available content from WP101.
 *
 * @global $api      An instance of WP101\API;
 * @global $playlist An array of media from the WP101 API.
 * @global $watched  Slugs of the topics the current user has marked as watched.
 *
 * @package WP101
 */

defined( 'ABSPATH' ) || exit;

$query_args = array(
	'host' => site_url(),
);

$total_topics = 0;
foreach ( $playlist['series'] as $series ) {
	$total_topics += count( $series['topics'] );
}

$watched_count = 0;
foreach ( $playlist['series'] as $series ) {
	foreach ( $series['topics'] as $topic ) {
		if ( in_array( $topic['slug'], $watched, true ) ) {
			++$watched_count;
		}
	}
}

$wp101_current_tab  = 'lessons';
$wp101_header_aside = '';

if ( $total_topics ) {
	$wp101_header_aside = sprintf(
		'<div class="wp101-progress"><span class="wp101-progress__label">%1$s</span><span class="wp101-progress__bar" aria-hidden="true"><span class="wp101-progress__fill" style="width:%2$s%%"></span></span><span class="wp101-progress__count">%3$s</span></div>',
		esc_html__( 'Your progress', 'wp101' ),
		esc_attr( (string) round( $watched_count / $total_topics * 100 ) ),
		sprintf(
			/* Translators: %1$s is the number of watched lessons, %2$s is the total number of lessons. */
			esc_html__( '%1$s of %2$s watched', 'wp101' ),
			'<span data-wp101-watched-count>' . esc_html( number_format_i18n( $watched_count ) ) . '</span>',
			esc_html( number_format_i18n( $total_topics ) )
		)
	);

	$wp101_header_aside = sprintf(
		'<div class="wp101-lesson-nav"><button type="button" class="button wp101-lesson-nav__prev" id="wp101-prev" aria-label="%1$s" title="%1$s"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 6l-6 6 6 6"></path></svg></button><button type="button" class="button button-primary wp101-lesson-nav__next" id="wp101-next"><span class="wp101-lesson-nav__next-label">%2$s</span><span class="wp101-lesson-nav__next-title" id="wp101-next-title"></span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6"></path></svg></button></div>',
		esc_attr__( 'Previous lesson', 'wp101' ),
		esc_html__( 'Next:', 'wp101' )
	) . $wp101_header_aside;
}

?>

<div class="wrap wp101-app wp101-app--lessons" id="wp101-app">
	<?php
	// Apply the saved view mode before first paint, so theater mode doesn't flash.
	wp_print_inline_script_tag( "try{if('1'===localStorage.getItem('wp101Theater')){document.getElementById('wp101-app').classList.add('is-theater');}}catch(e){}" );
	?>
	<?php require WP101_VIEWS . '/partials/app-header.php'; ?>

	<?php if ( ! empty( $playlist['series'] ) ) : ?>

		<div class="wp101-app__body">
			<main class="wp101-stage" data-total="<?php echo esc_attr( $total_topics ); ?>">
				<div class="wp101-stage__screen">
					<div class="wp101-player-wrap">
						<div class="wp101-player__loading" aria-hidden="true"><span class="wp101-player__spinner"></span></div>
						<iframe id="wp101-player" title="<?php esc_attr_e( 'Video player', 'wp101' ); ?>" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>
					</div>
				</div>

				<div class="wp101-stage__details">
					<div class="wp101-stage__heading">
						<div class="wp101-stage__titles">
							<p class="wp101-stage__meta" id="wp101-player-meta"></p>
							<h2 class="wp101-stage__title" id="wp101-player-title"></h2>
						</div>
						<div class="wp101-stage__actions">
						<button type="button" class="button wp101-view-button wp101-theater-toggle" id="wp101-theater-toggle" aria-pressed="false">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="2.5" y="6" width="19" height="12" rx="1.5"></rect></svg>
							<span class="wp101-theater-toggle__label" data-label-off="<?php esc_attr_e( 'Theater mode', 'wp101' ); ?>" data-label-on="<?php esc_attr_e( 'Default view', 'wp101' ); ?>"><?php esc_html_e( 'Theater mode', 'wp101' ); ?></span>
						</button>
						<button type="button" class="button wp101-view-button" id="wp101-fullscreen" hidden>
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5"></path></svg>
							<?php esc_html_e( 'Full screen', 'wp101' ); ?>
						</button>
						<button type="button" class="button wp101-watch-toggle" id="wp101-watch-toggle" aria-pressed="false">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
							<span class="wp101-watch-toggle__label" data-label-off="<?php esc_attr_e( 'Mark as watched', 'wp101' ); ?>" data-label-on="<?php esc_attr_e( 'Watched', 'wp101' ); ?>"><?php esc_html_e( 'Mark as watched', 'wp101' ); ?></span>
						</button>
						</div>
					</div>
				</div>
			</main>

			<nav class="wp101-playlist" aria-label="<?php esc_attr_e( 'Lessons', 'wp101' ); ?>">
				<div class="wp101-playlist__search">
					<label for="wp101-search"><?php esc_html_e( 'Find a lesson', 'wp101' ); ?></label>
					<div class="wp101-search-field">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="6.5"></circle><path d="M16 16l4 4"></path></svg>
						<input type="search" id="wp101-search" autocomplete="off" placeholder="<?php esc_attr_e( 'Search lessons', 'wp101' ); ?>">
					</div>
				</div>

				<div class="wp101-playlist__scroll">
					<?php foreach ( array_values( $playlist['series'] ) as $series_index => $series ) : ?>
						<?php
						$series_id      = 'wp101-series-' . $series_index;
						$series_watched = 0;
						foreach ( $series['topics'] as $topic ) {
							if ( in_array( $topic['slug'], $watched, true ) ) {
								++$series_watched;
							}
						}
						?>
						<section class="wp101-series" data-series="<?php echo esc_attr( $series['slug'] ); ?>">
							<h3 class="wp101-series__heading">
								<button type="button" class="wp101-series__toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $series_id ); ?>">
									<span class="wp101-series__text">
										<span class="wp101-series__title"><?php echo esc_html( $series['title'] ); ?></span>
										<span class="wp101-series__meta">
											<?php
											printf(
												/* Translators: %1$s is the number of lessons, %2$s is the number watched. */
												esc_html__( '%1$s lessons · %2$s watched', 'wp101' ),
												esc_html( number_format_i18n( count( $series['topics'] ) ) ),
												'<span data-wp101-series-watched>' . esc_html( number_format_i18n( $series_watched ) ) . '</span>'
											);
											?>
										</span>
									</span>
									<svg class="wp101-series__chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6"></path></svg>
								</button>
							</h3>
							<ol class="wp101-topics-list" id="<?php echo esc_attr( $series_id ); ?>" hidden>
								<?php foreach ( array_values( $series['topics'] ) as $topic_index => $topic ) : ?>
									<?php $is_watched = in_array( $topic['slug'], $watched, true ); ?>
									<li>
										<a href="#<?php echo esc_attr( $topic['slug'] ); ?>"
											class="wp101-topic<?php echo $is_watched ? ' is-watched' : ''; ?>"
											data-media-title="<?php echo esc_attr( $topic['title'] ); ?>"
											data-media-slug="<?php echo esc_attr( $topic['slug'] ); ?>"
											data-media-src="<?php echo esc_attr( add_query_arg( $query_args, $topic['url'] ) ); ?>"
											data-series-title="<?php echo esc_attr( $series['title'] ); ?>"
											data-position="<?php echo esc_attr( $topic_index + 1 ); ?>"
											data-series-count="<?php echo esc_attr( count( $series['topics'] ) ); ?>">
											<span class="wp101-topic__marker" aria-hidden="true">
												<span class="wp101-topic__num"><?php echo esc_html( number_format_i18n( $topic_index + 1 ) ); ?></span>
												<svg class="wp101-topic__check" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
												<svg class="wp101-topic__play" width="10" height="10" viewBox="0 0 24 24" fill="currentColor" focusable="false"><path d="M7 4.5v15l13-7.5z"></path></svg>
											</span>
											<span class="wp101-topic__title"><?php echo esc_html( $topic['title'] ); ?></span>
											<span class="wp101-topic__status">
												<span class="wp101-topic__playing"><?php esc_html_e( 'Playing', 'wp101' ); ?></span>
												<span class="screen-reader-text wp101-topic__watched-sr"><?php esc_html_e( '(watched)', 'wp101' ); ?></span>
											</span>
										</a>
									</li>
								<?php endforeach; ?>
							</ol>
						</section>
					<?php endforeach; ?>

					<div class="wp101-playlist__empty" id="wp101-search-empty" hidden>
						<p class="wp101-playlist__empty-title"><?php esc_html_e( 'No lessons match your search.', 'wp101' ); ?></p>
						<p><?php esc_html_e( 'Try a shorter word, like “page” or “theme”.', 'wp101' ); ?></p>
					</div>
				</div>
			</nav>
		</div>

	<?php else : ?>

		<div class="wp101-app__body wp101-app__body--empty">
			<div class="wp101-empty">
				<h2><?php esc_html_e( 'There was a problem retrieving your video tutorials.', 'wp101' ); ?></h2>
				<p>
					<?php
					if ( current_user_can( 'manage_options' ) ) {
						echo wp_kses_post(
							sprintf(
							/* Translators: %1$s is the "WP101 Settings" admin page. */
								__( '<a href="%1$s">Please verify your API key</a> and ensure your account has access to the desired content.', 'wp101' ),
								esc_url( menu_page_url( 'wp101-settings', false ) )
							)
						);
					} else {
						esc_html_e( 'Please contact a site administrator for further assistance.', 'wp101' );
					}
					?>
				</p>
			</div>
		</div>

	<?php endif; ?>
</div>

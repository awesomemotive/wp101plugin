/**
 * Minimal copies of the markup rendered by views/listings.php and views/settings.php.
 */

const topic = ( series, slug, title, position, count, watched = false ) => `
	<li>
		<a href="#${ slug }" class="wp101-topic${ watched ? ' is-watched' : '' }"
			data-media-title="${ title }" data-media-slug="${ slug }"
			data-media-src="https://example.test/watch/?v=${ slug }"
			data-series-title="${ series }" data-position="${ position }" data-series-count="${ count }">
			<span class="wp101-topic__title">${ title }</span>
		</a>
	</li>`;

export const lessonsMarkup = ( { watched = [] } = {} ) => `
<div class="wrap wp101-app wp101-app--lessons" id="wp101-app">
	<span data-wp101-watched-count>${ watched.length }</span>
	<span class="wp101-progress__fill"></span>
	<div class="wp101-app__body">
		<main class="wp101-stage">
			<div class="wp101-player-wrap"><iframe id="wp101-player"></iframe></div>
			<p id="wp101-player-meta"></p>
			<h2 id="wp101-player-title"></h2>
			<button type="button" id="wp101-theater-toggle" aria-pressed="false">
				<span class="wp101-theater-toggle__label" data-label-off="Theater mode" data-label-on="Default view">Theater mode</span>
			</button>
			<button type="button" id="wp101-fullscreen" hidden>Full screen</button>
			<button type="button" id="wp101-watch-toggle" aria-pressed="false">
				<span class="wp101-watch-toggle__label" data-label-off="Mark as watched" data-label-on="Watched">Mark as watched</span>
			</button>
			<button type="button" id="wp101-prev">Previous</button>
			<button type="button" id="wp101-next"><span id="wp101-next-title"></span></button>
		</main>
		<nav class="wp101-playlist">
			<input type="search" id="wp101-search">
			<div class="wp101-playlist__scroll">
				<section class="wp101-series" data-series="basics">
					<h3><button type="button" class="wp101-series__toggle" aria-expanded="false">
						Basics <span data-wp101-series-watched>0</span>
					</button></h3>
					<ol class="wp101-topics-list" hidden>
						${ topic( 'Basics', 'the-dashboard', 'The Dashboard', 1, 2, watched.includes( 'the-dashboard' ) ) }
						${ topic( 'Basics', 'posts-vs-pages', 'Posts vs. Pages', 2, 2, watched.includes( 'posts-vs-pages' ) ) }
					</ol>
				</section>
				<section class="wp101-series" data-series="menus">
					<h3><button type="button" class="wp101-series__toggle" aria-expanded="false">
						Menus <span data-wp101-series-watched>0</span>
					</button></h3>
					<ol class="wp101-topics-list" hidden>
						${ topic( 'Menus', 'custom-menus', 'Creating Custom Menus', 1, 1 ) }
					</ol>
				</section>
				<div id="wp101-search-empty" hidden>No lessons match your search.</div>
			</div>
		</nav>
	</div>
</div>`;

export const settingsMarkup = ( { hasKey = true } = {} ) => `
<div id="wp101-settings-api-key-form" ${ hasKey ? 'class="hide-if-js"' : '' }>
	<form><input id="wp101-api-key" name="wp101_api_key">
		${ hasKey ? '<button type="button" id="wp101-settings-cancel-replace" hidden>Cancel</button>' : '' }
	</form>
</div>
${
	hasKey
		? `<div id="wp101-settings-api-key-display">
			<code>ABCD●●●●</code>
			<button type="button" id="wp101-settings-replace-api-key">Replace key</button>
		</div>`
		: ''
}`;

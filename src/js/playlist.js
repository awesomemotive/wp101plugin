/**
 * The WP101 lessons screen: lesson list, player, navigation, search, watched state and view modes.
 *
 * @package
 */

const OPEN_SERIES_KEY = 'wp101OpenSeries';
const CURRENT_VIDEO_KEY = 'wp101CurrentVideo';
export const THEATER_KEY = 'wp101Theater';

/**
 * Read a value from Web Storage without throwing (private mode, disabled storage).
 *
 * @param {Storage} storage The storage area.
 * @param {string}  key     The key to read.
 * @return {string|null} The stored value.
 */
function readStorage( storage, key ) {
	try {
		return storage.getItem( key );
	} catch {
		return null;
	}
}

/**
 * Write a value to Web Storage without throwing.
 *
 * @param {Storage} storage The storage area.
 * @param {string}  key     The key to write.
 * @param {string}  value   The value.
 */
function writeStorage( storage, key, value ) {
	try {
		storage.setItem( key, value );
	} catch {
		// Storage is unavailable; the UI still works for this visit.
	}
}

/**
 * Set up the lessons screen.
 *
 * @param {Object}   [options]          Options.
 * @param {Document} [options.document] The document to work with.
 * @param {Window}   [options.window]   The window to work with.
 * @return {Object|null} A small API (used by tests), or null when not on the lessons screen.
 */
export function initPlaylist( options = {} ) {
	const doc = options.document || document;
	const win = options.window || window;
	const playlist = doc.querySelector( '.wp101-playlist' );
	const player = doc.getElementById( 'wp101-player' );

	// Abort if we're not on the WP101 lessons screen.
	if ( ! playlist || ! player ) {
		return null;
	}

	const title = doc.getElementById( 'wp101-player-title' );
	const meta = doc.getElementById( 'wp101-player-meta' );
	const nextTitle = doc.getElementById( 'wp101-next-title' );
	const prevBtn = doc.getElementById( 'wp101-prev' );
	const nextBtn = doc.getElementById( 'wp101-next' );
	const watchBtn = doc.getElementById( 'wp101-watch-toggle' );
	const search = doc.getElementById( 'wp101-search' );
	const emptyState = doc.getElementById( 'wp101-search-empty' );
	const app = doc.getElementById( 'wp101-app' );
	const appBody = doc.querySelector( '.wp101-app__body' );
	const listScroll = doc.querySelector( '.wp101-playlist__scroll' );
	const theaterBtn = doc.getElementById( 'wp101-theater-toggle' );
	const fullscreenBtn = doc.getElementById( 'wp101-fullscreen' );
	const topics = Array.from( playlist.querySelectorAll( '.wp101-topic' ) );
	const allSeries = () =>
		Array.from( playlist.querySelectorAll( '.wp101-series' ) );
	const seriesOf = ( el ) => el.closest( '.wp101-series' );

	let current = null;

	function setSeriesOpen( series, open ) {
		series
			.querySelector( '.wp101-series__toggle' )
			.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		series.querySelector( '.wp101-topics-list' ).hidden = ! open;
	}

	function storeOpenSeries() {
		const open = Array.from(
			playlist.querySelectorAll(
				'.wp101-series__toggle[aria-expanded="true"]'
			)
		).map( ( toggle ) => seriesOf( toggle ).dataset.series );

		writeStorage(
			win.sessionStorage,
			OPEN_SERIES_KEY,
			JSON.stringify( open )
		);
	}

	function restoreOpenSeries() {
		let open = [];

		try {
			open =
				JSON.parse(
					readStorage( win.sessionStorage, OPEN_SERIES_KEY )
				) || [];
		} catch {
			open = [];
		}

		allSeries().forEach( ( series ) => {
			if ( open.includes( series.dataset.series ) ) {
				setSeriesOpen( series, true );
			}
		} );
	}

	/**
	 * The topic named by the URL hash, else the last one viewed, else the first one.
	 *
	 * @return {HTMLElement} The topic link.
	 */
	function getCurrentTopic() {
		let hash = win.location.hash.substring( 1 );
		const stored = readStorage( win.sessionStorage, CURRENT_VIDEO_KEY );

		if ( ! hash && stored ) {
			hash = stored;
			win.history.replaceState( win.history.state, '', '#' + hash );
		}

		return (
			topics.find( ( el ) => el.dataset.mediaSlug === hash ) ||
			topics[ 0 ]
		);
	}

	const isWatched = ( el ) => el.classList.contains( 'is-watched' );
	const isTheater = () => !! app && app.classList.contains( 'is-theater' );

	function updateWatchButton() {
		const on = isWatched( current );
		const label = watchBtn.querySelector( '.wp101-watch-toggle__label' );

		watchBtn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		watchBtn.classList.toggle( 'is-on', on );
		label.textContent = on ? label.dataset.labelOn : label.dataset.labelOff;
	}

	function updateCounts() {
		const watchedCount = playlist.querySelectorAll(
			'.wp101-topic.is-watched'
		).length;
		const total = doc.querySelector( '[data-wp101-watched-count]' );
		const fill = doc.querySelector( '.wp101-progress__fill' );

		allSeries().forEach( ( series ) => {
			const target = series.querySelector(
				'[data-wp101-series-watched]'
			);

			if ( target ) {
				target.textContent = series.querySelectorAll(
					'.wp101-topic.is-watched'
				).length;
			}
		} );

		if ( total ) {
			total.textContent = watchedCount;
		}

		if ( fill ) {
			fill.style.width =
				Math.round( ( watchedCount / topics.length ) * 100 ) + '%';
		}
	}

	/**
	 * Scroll the lesson list (only the list, never the page) so the current lesson is visible.
	 */
	function keepCurrentVisible() {
		if ( ! listScroll || isTheater() || search.value ) {
			return;
		}

		const top = current.offsetTop;
		const bottom = top + current.offsetHeight;

		if (
			top < listScroll.scrollTop + 56 ||
			bottom > listScroll.scrollTop + listScroll.clientHeight
		) {
			listScroll.scrollTop = Math.max(
				0,
				top - listScroll.clientHeight / 3
			);
		}
	}

	/**
	 * Load a topic into the player.
	 *
	 * @param {HTMLElement} [el] The topic link. Defaults to the one named by the URL.
	 */
	function loadTopic( el ) {
		el = el || getCurrentTopic();

		if ( ! el ) {
			return;
		}

		if ( current ) {
			current.classList.remove( 'is-current' );
			current.removeAttribute( 'aria-current' );
		}

		current = el;
		current.classList.add( 'is-current' );
		current.setAttribute( 'aria-current', 'true' );
		setSeriesOpen( seriesOf( current ), true );
		storeOpenSeries();

		if ( player.getAttribute( 'src' ) !== el.dataset.mediaSrc ) {
			player.setAttribute( 'src', el.dataset.mediaSrc );
		}

		title.textContent = el.dataset.mediaTitle;
		meta.textContent = `${ el.dataset.seriesTitle } · ${ el.dataset.position } / ${ el.dataset.seriesCount }`;

		const index = topics.indexOf( el );
		const next = topics[ index + 1 ];

		prevBtn.disabled = 0 === index;
		nextBtn.disabled = ! next;
		nextTitle.textContent = next ? next.dataset.mediaTitle : '';

		updateWatchButton();
		keepCurrentVisible();

		writeStorage(
			win.sessionStorage,
			CURRENT_VIDEO_KEY,
			el.dataset.mediaSlug
		);
	}

	function goTo( el ) {
		if ( el ) {
			win.location.hash = el.dataset.mediaSlug;
		}
	}

	function saveWatched( el, watched ) {
		const settings = win.wp101Admin;

		if ( ! settings || ! win.fetch ) {
			return Promise.resolve();
		}

		const body = new win.FormData();

		body.append( 'action', 'wp101_set_watched' );
		body.append( 'nonce', settings.nonce );
		body.append( 'slug', el.dataset.mediaSlug );
		body.append( 'watched', watched ? '1' : '0' );

		return win
			.fetch( settings.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body,
			} )
			.then( ( response ) => {
				if ( ! response.ok ) {
					throw new Error( response.status );
				}
			} )
			.catch( () => {
				// Roll back so the UI matches what is saved.
				el.classList.toggle( 'is-watched', ! watched );
				updateWatchButton();
				updateCounts();
			} );
	}

	function toggleWatched() {
		const watched = ! isWatched( current );

		current.classList.toggle( 'is-watched', watched );
		updateWatchButton();
		updateCounts();

		return saveWatched( current, watched );
	}

	function filterTopics() {
		const query = search.value.trim().toLowerCase();
		let anyVisible = false;

		allSeries().forEach( ( series ) => {
			let visible = 0;

			series.querySelectorAll( '.wp101-topic' ).forEach( ( el ) => {
				const match =
					! query ||
					el.dataset.mediaTitle.toLowerCase().includes( query );

				el.parentElement.hidden = ! match;
				visible += match ? 1 : 0;
			} );

			series.hidden = 0 === visible;
			anyVisible = anyVisible || visible > 0;

			if ( query ) {
				setSeriesOpen( series, visible > 0 );
			}
		} );

		if ( ! query ) {
			allSeries().forEach( ( series ) => setSeriesOpen( series, false ) );
			restoreOpenSeries();
			setSeriesOpen( seriesOf( current ), true );
		}

		emptyState.hidden = anyVisible;
	}

	function updateTheaterButton() {
		if ( ! theaterBtn ) {
			return;
		}

		const on = isTheater();
		const label = theaterBtn.querySelector(
			'.wp101-theater-toggle__label'
		);

		theaterBtn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		label.textContent = on ? label.dataset.labelOn : label.dataset.labelOff;
	}

	function setTheater( on ) {
		app.classList.toggle( 'is-theater', on );
		appBody.scrollTop = 0;
		writeStorage( win.localStorage, THEATER_KEY, on ? '1' : '0' );
		updateTheaterButton();
		keepCurrentVisible();
	}

	playlist.addEventListener( 'click', ( e ) => {
		const toggle = e.target.closest( '.wp101-series__toggle' );

		if ( toggle ) {
			setSeriesOpen(
				seriesOf( toggle ),
				'true' !== toggle.getAttribute( 'aria-expanded' )
			);
			storeOpenSeries();
		}
	} );

	prevBtn.addEventListener( 'click', () =>
		goTo( topics[ topics.indexOf( current ) - 1 ] )
	);
	nextBtn.addEventListener( 'click', () =>
		goTo( topics[ topics.indexOf( current ) + 1 ] )
	);
	watchBtn.addEventListener( 'click', toggleWatched );
	search.addEventListener( 'input', filterTopics );

	if ( theaterBtn && app ) {
		theaterBtn.addEventListener( 'click', () =>
			setTheater( ! isTheater() )
		);
	}

	if (
		fullscreenBtn &&
		( doc.fullscreenEnabled || doc.webkitFullscreenEnabled )
	) {
		fullscreenBtn.hidden = false;
		fullscreenBtn.addEventListener( 'click', () => {
			const request =
				player.requestFullscreen || player.webkitRequestFullscreen;

			if ( request ) {
				request.call( player );
			}
		} );
	}

	win.addEventListener( 'hashchange', () => {
		loadTopic();

		// In theater mode the list sits below the video: bring the video back into view.
		if ( isTheater() && appBody && appBody.scrollTo ) {
			appBody.scrollTo( { top: 0, behavior: 'smooth' } );
		}
	} );

	restoreOpenSeries();
	loadTopic();
	updateTheaterButton();

	return {
		loadTopic,
		toggleWatched,
		getCurrent: () => current,
	};
}

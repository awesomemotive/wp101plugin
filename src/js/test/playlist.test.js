/**
 * Tests for the lessons screen script.
 */
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { initPlaylist, THEATER_KEY } from '../playlist';
import { lessonsMarkup } from './fixtures/markup';

const $ = ( selector ) => document.querySelector( selector );
const topicLink = ( slug ) => $( `.wp101-topic[data-media-slug="${ slug }"]` );
const flush = () => new Promise( ( resolve ) => setTimeout( resolve, 0 ) );

/**
 * Change the URL hash and wait for the hashchange handlers to run.
 *
 * @param {string} hash The new hash, without "#".
 */
const navigate = ( hash ) =>
	new Promise( ( resolve ) => {
		window.addEventListener( 'hashchange', () => resolve(), {
			once: true,
		} );
		window.location.hash = hash;
	} );

function setup( options = {} ) {
	document.body.innerHTML = lessonsMarkup( options );
	return initPlaylist();
}

beforeEach( () => {
	window.history.replaceState( null, '', '/' );
	window.sessionStorage.clear();
	window.localStorage.clear();
	delete window.wp101Admin;
	delete window.fetch;
} );

describe( 'initPlaylist', () => {
	it( 'does nothing outside the lessons screen', () => {
		document.body.innerHTML = '<div class="wrap"></div>';

		expect( initPlaylist() ).toBeNull();
	} );

	it( 'loads the first lesson by default', () => {
		setup();

		expect( $( '#wp101-player' ).getAttribute( 'src' ) ).toBe(
			'https://example.test/watch/?v=the-dashboard'
		);
		expect( $( '#wp101-player-title' ).textContent ).toBe(
			'The Dashboard'
		);
		expect( $( '#wp101-player-meta' ).textContent ).toBe(
			'Basics · 1 / 2'
		);
		expect(
			topicLink( 'the-dashboard' ).getAttribute( 'aria-current' )
		).toBe( 'true' );
		expect( $( '#wp101-prev' ).disabled ).toBe( true );
		expect( $( '#wp101-next-title' ).textContent ).toBe(
			'Posts vs. Pages'
		);
	} );

	it( 'opens the series of the current lesson', () => {
		setup();

		const [ basics, menus ] = document.querySelectorAll( '.wp101-series' );

		expect( basics.querySelector( '.wp101-topics-list' ).hidden ).toBe(
			false
		);
		expect( menus.querySelector( '.wp101-topics-list' ).hidden ).toBe(
			true
		);
	} );

	it( 'loads the lesson named in the URL hash', () => {
		window.location.hash = 'custom-menus';
		setup();

		expect( $( '#wp101-player-title' ).textContent ).toBe(
			'Creating Custom Menus'
		);
		expect( $( '#wp101-next' ).disabled ).toBe( true );
	} );

	it( 'resumes the last lesson viewed in this session', () => {
		window.sessionStorage.setItem( 'wp101CurrentVideo', 'posts-vs-pages' );
		setup();

		expect( $( '#wp101-player-title' ).textContent ).toBe(
			'Posts vs. Pages'
		);
		expect( window.location.hash ).toBe( '#posts-vs-pages' );
	} );

	it( 'moves to the next and previous lessons', async () => {
		setup();

		const changed = navigate( 'posts-vs-pages' );
		$( '#wp101-next' ).click();
		await changed;

		expect( $( '#wp101-player-title' ).textContent ).toBe(
			'Posts vs. Pages'
		);
		expect( $( '#wp101-prev' ).disabled ).toBe( false );

		const back = navigate( 'the-dashboard' );
		$( '#wp101-prev' ).click();
		await back;

		expect( $( '#wp101-player-title' ).textContent ).toBe(
			'The Dashboard'
		);
	} );

	it( 'closes the current series and reopens it without changing lesson', () => {
		setup();

		const [ basics ] = document.querySelectorAll( '.wp101-series' );
		const toggle = basics.querySelector( '.wp101-series__toggle' );
		const list = basics.querySelector( '.wp101-topics-list' );

		toggle.click();
		expect( toggle.getAttribute( 'aria-expanded' ) ).toBe( 'false' );
		expect( list.hidden ).toBe( true );

		toggle.click();
		expect( toggle.getAttribute( 'aria-expanded' ) ).toBe( 'true' );
		expect( list.hidden ).toBe( false );
		expect( window.location.hash ).toBe( '' );
	} );

	it( 'keeps only one series open and starts its first lesson', async () => {
		setup();

		const [ basics, menus ] = document.querySelectorAll( '.wp101-series' );
		const changed = navigate( 'custom-menus' );

		menus.querySelector( '.wp101-series__toggle' ).click();

		expect( menus.querySelector( '.wp101-topics-list' ).hidden ).toBe(
			false
		);
		expect( basics.querySelector( '.wp101-topics-list' ).hidden ).toBe(
			true
		);

		await changed;

		expect( $( '#wp101-player-title' ).textContent ).toBe(
			'Creating Custom Menus'
		);
		expect( basics.querySelector( '.wp101-topics-list' ).hidden ).toBe(
			true
		);
	} );

	it( 'closes the other series when moving into a new one', async () => {
		window.location.hash = 'posts-vs-pages';
		setup();

		const [ basics, menus ] = document.querySelectorAll( '.wp101-series' );
		const changed = navigate( 'custom-menus' );

		$( '#wp101-next' ).click();
		await changed;

		expect( menus.querySelector( '.wp101-topics-list' ).hidden ).toBe(
			false
		);
		expect( basics.querySelector( '.wp101-topics-list' ).hidden ).toBe(
			true
		);
	} );

	it( 'covers the player while a lesson loads', async () => {
		setup();

		const wrap = $( '.wp101-player-wrap' );

		expect( wrap.classList.contains( 'is-loading' ) ).toBe( true );
		expect( wrap.getAttribute( 'aria-busy' ) ).toBe( 'true' );

		$( '#wp101-player' ).dispatchEvent( new Event( 'load' ) );

		expect( wrap.classList.contains( 'is-loading' ) ).toBe( false );
		expect( wrap.getAttribute( 'aria-busy' ) ).toBe( 'false' );

		const changed = navigate( 'posts-vs-pages' );
		$( '#wp101-next' ).click();
		await changed;

		expect( wrap.classList.contains( 'is-loading' ) ).toBe( true );
	} );

	it( 'stops showing the loading cover if the player never reports back', () => {
		vi.useFakeTimers();

		try {
			setup();
			vi.advanceTimersByTime( 15000 );

			expect(
				$( '.wp101-player-wrap' ).classList.contains( 'is-loading' )
			).toBe( false );
		} finally {
			vi.useRealTimers();
		}
	} );

	it( 'filters lessons by search and shows an empty state', () => {
		setup();

		const search = $( '#wp101-search' );
		const [ basics, menus ] = document.querySelectorAll( '.wp101-series' );

		search.value = 'menu';
		search.dispatchEvent( new Event( 'input' ) );

		expect( basics.hidden ).toBe( true );
		expect( menus.hidden ).toBe( false );
		expect( menus.querySelector( '.wp101-topics-list' ).hidden ).toBe(
			false
		);
		expect( $( '#wp101-search-empty' ).hidden ).toBe( true );

		search.value = 'nothing matches this';
		search.dispatchEvent( new Event( 'input' ) );

		expect( $( '#wp101-search-empty' ).hidden ).toBe( false );

		search.value = '';
		search.dispatchEvent( new Event( 'input' ) );

		expect( basics.hidden ).toBe( false );
		expect( menus.hidden ).toBe( false );
	} );

	it( 'marks a lesson as watched and saves it', async () => {
		window.wp101Admin = {
			ajaxUrl: '/wp-admin/admin-ajax.php',
			nonce: 'abc123',
		};
		window.fetch = vi.fn( () => Promise.resolve( { ok: true } ) );
		setup();

		$( '#wp101-watch-toggle' ).click();
		await flush();

		expect(
			topicLink( 'the-dashboard' ).classList.contains( 'is-watched' )
		).toBe( true );
		expect(
			$( '#wp101-watch-toggle' ).getAttribute( 'aria-pressed' )
		).toBe( 'true' );
		expect( $( '.wp101-watch-toggle__label' ).textContent ).toBe(
			'Watched'
		);
		expect( $( '[data-wp101-watched-count]' ).textContent ).toBe( '1' );
		expect( $( '[data-wp101-series-watched]' ).textContent ).toBe( '1' );
		expect( $( '.wp101-progress__fill' ).style.width ).toBe( '33%' );

		expect( window.fetch ).toHaveBeenCalledTimes( 1 );

		const [ url, request ] = window.fetch.mock.calls[ 0 ];

		expect( url ).toBe( '/wp-admin/admin-ajax.php' );
		expect( request.method ).toBe( 'POST' );
		expect( request.body.get( 'action' ) ).toBe( 'wp101_set_watched' );
		expect( request.body.get( 'nonce' ) ).toBe( 'abc123' );
		expect( request.body.get( 'slug' ) ).toBe( 'the-dashboard' );
		expect( request.body.get( 'watched' ) ).toBe( '1' );
	} );

	it( 'rolls back the watched state when saving fails', async () => {
		window.wp101Admin = {
			ajaxUrl: '/wp-admin/admin-ajax.php',
			nonce: 'abc123',
		};
		window.fetch = vi.fn( () =>
			Promise.resolve( { ok: false, status: 403 } )
		);
		setup();

		$( '#wp101-watch-toggle' ).click();
		await flush();
		await flush();

		expect(
			topicLink( 'the-dashboard' ).classList.contains( 'is-watched' )
		).toBe( false );
		expect(
			$( '#wp101-watch-toggle' ).getAttribute( 'aria-pressed' )
		).toBe( 'false' );
		expect( $( '[data-wp101-watched-count]' ).textContent ).toBe( '0' );
	} );

	it( 'un-marks a lesson that was already watched', async () => {
		window.wp101Admin = {
			ajaxUrl: '/wp-admin/admin-ajax.php',
			nonce: 'abc123',
		};
		window.fetch = vi.fn( () => Promise.resolve( { ok: true } ) );
		setup( { watched: [ 'the-dashboard' ] } );

		expect(
			$( '#wp101-watch-toggle' ).getAttribute( 'aria-pressed' )
		).toBe( 'true' );

		$( '#wp101-watch-toggle' ).click();
		await flush();

		expect( window.fetch.mock.calls[ 0 ][ 1 ].body.get( 'watched' ) ).toBe(
			'0'
		);
		expect(
			topicLink( 'the-dashboard' ).classList.contains( 'is-watched' )
		).toBe( false );
	} );

	it( 'toggles theater mode and remembers it', () => {
		setup();

		const button = $( '#wp101-theater-toggle' );

		button.click();
		expect( $( '#wp101-app' ).classList.contains( 'is-theater' ) ).toBe(
			true
		);
		expect( button.getAttribute( 'aria-pressed' ) ).toBe( 'true' );
		expect( $( '.wp101-theater-toggle__label' ).textContent ).toBe(
			'Default view'
		);
		expect( window.localStorage.getItem( THEATER_KEY ) ).toBe( '1' );

		button.click();
		expect( $( '#wp101-app' ).classList.contains( 'is-theater' ) ).toBe(
			false
		);
		expect( window.localStorage.getItem( THEATER_KEY ) ).toBe( '0' );
	} );

	it( 'reflects theater mode applied before the script ran', () => {
		document.body.innerHTML = lessonsMarkup();
		$( '#wp101-app' ).classList.add( 'is-theater' );
		initPlaylist();

		expect(
			$( '#wp101-theater-toggle' ).getAttribute( 'aria-pressed' )
		).toBe( 'true' );
	} );

	it( 'keeps the full screen button hidden when the browser cannot go full screen', () => {
		setup();

		expect( $( '#wp101-fullscreen' ).hidden ).toBe( true );
	} );

	it( 'puts the player in full screen', () => {
		Object.defineProperty( document, 'fullscreenEnabled', {
			value: true,
			configurable: true,
		} );
		document.body.innerHTML = lessonsMarkup();

		const player = $( '#wp101-player' );
		player.requestFullscreen = vi.fn();
		initPlaylist();

		expect( $( '#wp101-fullscreen' ).hidden ).toBe( false );

		$( '#wp101-fullscreen' ).click();
		expect( player.requestFullscreen ).toHaveBeenCalledTimes( 1 );

		delete document.fullscreenEnabled;
	} );
} );

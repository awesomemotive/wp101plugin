/**
 * Scripts for the WP101 lessons screen within WP Admin.
 *
 * @package WP101
 */
/* globals wp101Admin */

(function () {
	'use strict';

	var playlist = document.querySelector('.wp101-playlist'),
		player = document.getElementById('wp101-player'),
		title = document.getElementById('wp101-player-title'),
		meta = document.getElementById('wp101-player-meta'),
		nextTitle = document.getElementById('wp101-next-title'),
		prevBtn = document.getElementById('wp101-prev'),
		nextBtn = document.getElementById('wp101-next'),
		watchBtn = document.getElementById('wp101-watch-toggle'),
		search = document.getElementById('wp101-search'),
		emptyState = document.getElementById('wp101-search-empty'),
		app = document.getElementById('wp101-app'),
		appBody = document.querySelector('.wp101-app__body'),
		listScroll = document.querySelector('.wp101-playlist__scroll'),
		theaterBtn = document.getElementById('wp101-theater-toggle'),
		fullscreenBtn = document.getElementById('wp101-fullscreen'),
		topics,
		current;

	// Abort if we're not on the WP101 lessons screen.
	if (! playlist || ! player) {
		return;
	}

	topics = Array.prototype.slice.call(playlist.querySelectorAll('.wp101-topic'));

	function seriesOf(el) {
		return el.closest('.wp101-series');
	}

	function setSeriesOpen(series, open) {
		var toggle = series.querySelector('.wp101-series__toggle'),
			list = series.querySelector('.wp101-topics-list');

		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		list.hidden = ! open;
	}

	function storeOpenSeries() {
		var open = Array.prototype.map.call(
			playlist.querySelectorAll('.wp101-series__toggle[aria-expanded="true"]'),
			function (toggle) {
				return seriesOf(toggle).dataset.series;
			}
		);

		window.sessionStorage.setItem('wp101OpenSeries', JSON.stringify(open));
	}

	function restoreOpenSeries() {
		var open = [];

		try {
			open = JSON.parse(window.sessionStorage.getItem('wp101OpenSeries')) || [];
		} catch (e) {
			open = [];
		}

		Array.prototype.forEach.call(playlist.querySelectorAll('.wp101-series'), function (series) {
			if (-1 !== open.indexOf(series.dataset.series)) {
				setSeriesOpen(series, true);
			}
		});
	}

	/**
	 * Read window.location.hash and return the element representing that topic.
	 *
	 * If no match is found, fall back to the last viewed topic, then the first topic.
	 */
	function getCurrentTopic() {
		var hash = window.location.hash.substring(1),
			match;

		if (! hash && window.sessionStorage.wp101CurrentVideo) {
			hash = window.sessionStorage.wp101CurrentVideo;

			if (window.history) {
				window.history.replaceState(history.state, '', '#' + hash);
			}
		}

		match = topics.filter(function (el) {
			return el.dataset.mediaSlug === hash;
		})[0];

		return match || topics[0];
	}

	function isWatched(el) {
		return el.classList.contains('is-watched');
	}

	function updateWatchButton() {
		var on = isWatched(current),
			label = watchBtn.querySelector('.wp101-watch-toggle__label');

		watchBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
		watchBtn.classList.toggle('is-on', on);
		label.textContent = on ? label.dataset.labelOn : label.dataset.labelOff;
	}

	function updateCounts() {
		var total = document.querySelector('[data-wp101-watched-count]'),
			fill = document.querySelector('.wp101-progress__fill');

		Array.prototype.forEach.call(playlist.querySelectorAll('.wp101-series'), function (series) {
			var count = series.querySelectorAll('.wp101-topic.is-watched').length,
				target = series.querySelector('[data-wp101-series-watched]');

			if (target) {
				target.textContent = count;
			}
		});

		if (total) {
			total.textContent = playlist.querySelectorAll('.wp101-topic.is-watched').length;
		}

		if (fill) {
			fill.style.width = Math.round(playlist.querySelectorAll('.wp101-topic.is-watched').length / topics.length * 100) + '%';
		}
	}

	/**
	 * Load a topic based on its playlist node.
	 *
	 * @param HTMLElement el - The playlist node.
	 */
	function loadTopic(el) {
		var index,
			next;

		el = el || getCurrentTopic();

		if (! el) {
			return;
		}

		if (current) {
			current.classList.remove('is-current');
			current.removeAttribute('aria-current');
		}

		current = el;
		current.classList.add('is-current');
		current.setAttribute('aria-current', 'true');
		setSeriesOpen(seriesOf(current), true);
		storeOpenSeries();

		if (player.src !== el.dataset.mediaSrc) {
			player.src = el.dataset.mediaSrc;
		}

		title.textContent = el.dataset.mediaTitle;
		meta.textContent = el.dataset.seriesTitle + ' · ' + el.dataset.position + ' / ' + el.dataset.seriesCount;

		index = topics.indexOf(el);
		next = topics[index + 1];
		prevBtn.disabled = 0 === index;
		nextBtn.disabled = ! next;
		nextTitle.textContent = next ? next.dataset.mediaTitle : '';

		updateWatchButton();

		keepCurrentVisible();

		// Store the latest video in sessionStorage.
		window.sessionStorage.wp101CurrentVideo = el.dataset.mediaSlug;
	}

	function isTheater() {
		return app.classList.contains('is-theater');
	}

	/**
	 * Scroll the lesson list (only the list, never the page) so the current lesson is visible.
	 */
	function keepCurrentVisible() {
		var top = current.offsetTop,
			bottom = top + current.offsetHeight;

		if (isTheater() || search.value) {
			return;
		}

		if (top < listScroll.scrollTop + 56 || bottom > listScroll.scrollTop + listScroll.clientHeight) {
			listScroll.scrollTop = Math.max(0, top - (listScroll.clientHeight / 3));
		}
	}

	function updateTheaterButton() {
		var on = isTheater(),
			label = theaterBtn.querySelector('.wp101-theater-toggle__label');

		theaterBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
		label.textContent = on ? label.dataset.labelOn : label.dataset.labelOff;
	}

	function setTheater(on) {
		app.classList.toggle('is-theater', on);
		appBody.scrollTop = 0;

		try {
			window.localStorage.setItem('wp101Theater', on ? '1' : '0');
		} catch (e) {

			// Storage may be unavailable (private mode); the toggle still works for this visit.
		}

		updateTheaterButton();
		keepCurrentVisible();
	}

	function requestFullscreen(el) {
		var request = el.requestFullscreen || el.webkitRequestFullscreen;

		if (request) {
			request.call(el);
		}
	}

	function goTo(el) {
		if (el) {
			window.location.hash = el.dataset.mediaSlug;
		}
	}

	function saveWatched(el, watched) {
		var body;

		if (! window.wp101Admin) {
			return;
		}

		body = new window.FormData();
		body.append('action', 'wp101_set_watched');
		body.append('nonce', wp101Admin.nonce);
		body.append('slug', el.dataset.mediaSlug);
		body.append('watched', watched ? '1' : '0');

		window.fetch(wp101Admin.ajaxUrl, {method: 'POST', credentials: 'same-origin', body: body})
			.then(function (response) {
				if (! response.ok) {
					throw new Error(response.status);
				}
			})
			.catch(function () {

				// Roll back so the UI matches what is saved.
				el.classList.toggle('is-watched', ! watched);
				updateWatchButton();
				updateCounts();
			});
	}

	function filterTopics() {
		var query = search.value.trim().toLowerCase(),
			anyVisible = false;

		Array.prototype.forEach.call(playlist.querySelectorAll('.wp101-series'), function (series) {
			var visible = 0;

			Array.prototype.forEach.call(series.querySelectorAll('.wp101-topic'), function (el) {
				var match = ! query || -1 !== el.dataset.mediaTitle.toLowerCase().indexOf(query);

				el.parentElement.hidden = ! match;
				visible += match ? 1 : 0;
			});

			series.hidden = 0 === visible;
			anyVisible = anyVisible || 0 < visible;

			if (query) {
				setSeriesOpen(series, 0 < visible);
			}
		});

		if (! query) {
			Array.prototype.forEach.call(playlist.querySelectorAll('.wp101-series'), function (series) {
				setSeriesOpen(series, false);
			});
			restoreOpenSeries();
			setSeriesOpen(seriesOf(current), true);
		}

		emptyState.hidden = anyVisible;
	}

	playlist.addEventListener('click', function (e) {
		var toggle = e.target.closest('.wp101-series__toggle');

		if (toggle) {
			setSeriesOpen(seriesOf(toggle), 'true' !== toggle.getAttribute('aria-expanded'));
			storeOpenSeries();
		}
	});

	prevBtn.addEventListener('click', function () {
		goTo(topics[topics.indexOf(current) - 1]);
	});

	nextBtn.addEventListener('click', function () {
		goTo(topics[topics.indexOf(current) + 1]);
	});

	watchBtn.addEventListener('click', function () {
		var watched = ! isWatched(current);

		current.classList.toggle('is-watched', watched);
		updateWatchButton();
		updateCounts();
		saveWatched(current, watched);
	});

	search.addEventListener('input', filterTopics);

	theaterBtn.addEventListener('click', function () {
		setTheater(! isTheater());
	});

	if (document.fullscreenEnabled || document.webkitFullscreenEnabled) {
		fullscreenBtn.hidden = false;
		fullscreenBtn.addEventListener('click', function () {
			requestFullscreen(player);
		});
	}

	// Detect changes to window.location.hash.
	window.addEventListener('hashchange', function () {
		loadTopic();

		// In theater mode the list sits below the video: bring the video back into view.
		if (isTheater() && appBody.scrollTo) {
			appBody.scrollTo({top: 0, behavior: 'smooth'});
		}
	});

	updateTheaterButton();

	restoreOpenSeries();
	loadTopic();
}());

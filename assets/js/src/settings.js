/**
 * Scripts for the WP101 settings screen within WP Admin.
 *
 * @package WP101
 */

(function () {
	'use strict';

	var settingsForm = document.getElementById('wp101-settings-api-key-form'),
		settingsDisplay = document.getElementById('wp101-settings-api-key-display'),
		replaceButton = document.getElementById('wp101-settings-replace-api-key'),
		cancelButton = document.getElementById('wp101-settings-cancel-replace');

	// Abort if we're not on the WP101 Settings screen.
	if (! settingsForm) {
		return;
	}

	/*
	 * If an API key has already been set, we'll display a masked version.
	 *
	 * "Replace key" swaps the display for the previously-hidden form; "Cancel" swaps it back.
	 */
	if (settingsDisplay && replaceButton && settingsForm.classList.contains('hide-if-js')) {
		settingsForm.setAttribute('hidden', '');
		settingsForm.classList.remove('hide-if-js');

		replaceButton.addEventListener('click', function () {
			settingsDisplay.setAttribute('hidden', '');
			settingsForm.removeAttribute('hidden');

			if (cancelButton) {
				cancelButton.removeAttribute('hidden');
			}

			document.getElementById('wp101-api-key').focus();
		});

		if (cancelButton) {
			cancelButton.addEventListener('click', function () {
				settingsForm.setAttribute('hidden', '');
				settingsDisplay.removeAttribute('hidden');
				replaceButton.focus();
			});
		}
	}
}());

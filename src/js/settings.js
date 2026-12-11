/**
 * The WP101 settings screen: swap between the saved (masked) key and the key form.
 *
 * @package
 */

/**
 * Set up the settings screen.
 *
 * @param {Document} [doc] The document to work with.
 * @return {boolean} Whether the screen was set up.
 */
export function initSettings( doc = document ) {
	const settingsForm = doc.getElementById( 'wp101-settings-api-key-form' );

	// Abort if we're not on the WP101 Settings screen.
	if ( ! settingsForm ) {
		return false;
	}

	const settingsDisplay = doc.getElementById(
		'wp101-settings-api-key-display'
	);
	const replaceButton = doc.getElementById(
		'wp101-settings-replace-api-key'
	);

	/*
	 * If an API key has already been set, we'll display a masked version.
	 *
	 * "Replace key" swaps the display for the previously-hidden form; "Cancel" swaps it back.
	 */
	if (
		! settingsDisplay ||
		! replaceButton ||
		! settingsForm.classList.contains( 'hide-if-js' )
	) {
		return true;
	}

	const cancelButton = doc.getElementById( 'wp101-settings-cancel-replace' );

	settingsForm.setAttribute( 'hidden', '' );
	settingsForm.classList.remove( 'hide-if-js' );

	replaceButton.addEventListener( 'click', () => {
		settingsDisplay.setAttribute( 'hidden', '' );
		settingsForm.removeAttribute( 'hidden' );

		if ( cancelButton ) {
			cancelButton.removeAttribute( 'hidden' );
		}

		doc.getElementById( 'wp101-api-key' ).focus();
	} );

	if ( cancelButton ) {
		cancelButton.addEventListener( 'click', () => {
			settingsForm.setAttribute( 'hidden', '' );
			settingsDisplay.removeAttribute( 'hidden' );
			replaceButton.focus();
		} );
	}

	return true;
}

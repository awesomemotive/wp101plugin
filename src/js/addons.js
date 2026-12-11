/**
 * Save dismissed WP101 add-on notifications.
 *
 * @package
 */
/* global jQuery, ajaxurl, wp101Addons */

document.addEventListener( 'click', ( e ) => {
	if (
		'BUTTON' !== e.target.tagName ||
		! e.target.classList.contains( 'notice-dismiss' )
	) {
		return;
	}

	jQuery.post( ajaxurl, {
		action: 'wp101_dismiss_notice',
		addons: e.target.parentElement.dataset.wp101AddonSlug.split( ',' ),
		nonce: wp101Addons.nonce,
	} );
} );

/**
 * Tests for the settings screen script.
 */
import { describe, expect, it } from 'vitest';
import { initSettings } from '../settings';
import { settingsMarkup } from './fixtures/markup';

const $ = ( selector ) => document.querySelector( selector );

describe( 'initSettings', () => {
	it( 'does nothing outside the settings screen', () => {
		document.body.innerHTML = '<div class="wrap"></div>';

		expect( initSettings() ).toBe( false );
	} );

	it( 'shows the form straight away when no key is saved', () => {
		document.body.innerHTML = settingsMarkup( { hasKey: false } );
		initSettings();

		expect( $( '#wp101-settings-api-key-form' ).hidden ).toBe( false );
	} );

	it( 'hides the form behind "Replace key" when a key is saved', () => {
		document.body.innerHTML = settingsMarkup();
		initSettings();

		const form = $( '#wp101-settings-api-key-form' );
		const display = $( '#wp101-settings-api-key-display' );

		expect( form.hidden ).toBe( true );
		expect( form.classList.contains( 'hide-if-js' ) ).toBe( false );
		expect( display.hidden ).toBe( false );

		$( '#wp101-settings-replace-api-key' ).click();

		expect( form.hidden ).toBe( false );
		expect( display.hidden ).toBe( true );
		expect( $( '#wp101-settings-cancel-replace' ).hidden ).toBe( false );
		expect( document.activeElement ).toBe( $( '#wp101-api-key' ) );
	} );

	it( 'returns to the saved key on "Cancel"', () => {
		document.body.innerHTML = settingsMarkup();
		initSettings();

		$( '#wp101-settings-replace-api-key' ).click();
		$( '#wp101-settings-cancel-replace' ).click();

		expect( $( '#wp101-settings-api-key-form' ).hidden ).toBe( true );
		expect( $( '#wp101-settings-api-key-display' ).hidden ).toBe( false );
		expect( document.activeElement ).toBe(
			$( '#wp101-settings-replace-api-key' )
		);
	} );
} );

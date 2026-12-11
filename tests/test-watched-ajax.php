<?php
/**
 * Tests for saving watched lessons over admin-ajax.
 *
 * @package WP101
 */

namespace WP101\Tests;

use WP_Ajax_UnitTestCase;
use WPAjaxDieContinueException;
use WPAjaxDieStopException;

/**
 * Tests for the wp101_set_watched AJAX action.
 *
 * Not tagged "ajax": the WordPress test bootstrap skips that group unless asked for it.
 */
class WatchedAjaxTest extends WP_Ajax_UnitTestCase {

	/**
	 * Call the action with the given POST data and return the decoded JSON response.
	 *
	 * @param array $data POST data.
	 * @return array|null
	 */
	protected function call( array $data ) {
		$_POST = array_merge( [ 'nonce' => wp_create_nonce( 'wp101-watched' ) ], $data );

		try {
			$this->_handleAjax( 'wp101_set_watched' );
		} catch ( WPAjaxDieContinueException $e ) {
			// wp_send_json_*() ends the request this way in tests.
		} catch ( WPAjaxDieStopException $e ) {
			// Nonce failures end the request this way.
		}

		return json_decode( $this->_last_response, true );
	}

	public function set_up() {
		parent::set_up();
		$this->_setRole( 'subscriber' );
	}

	public function test_marks_and_unmarks_a_lesson() {
		$response = $this->call( [ 'slug' => 'the-dashboard', 'watched' => '1' ] );

		$this->assertTrue( $response['success'] );
		$this->assertSame( [ 'the-dashboard' ], get_user_meta( get_current_user_id(), 'wp101_watched_topics', true ) );

		$this->_last_response = '';
		$this->call( [ 'slug' => 'the-dashboard', 'watched' => '0' ] );

		$this->assertSame( [], get_user_meta( get_current_user_id(), 'wp101_watched_topics', true ) );
	}

	public function test_does_not_store_duplicates() {
		$this->call( [ 'slug' => 'the-dashboard', 'watched' => '1' ] );
		$this->_last_response = '';
		$this->call( [ 'slug' => 'the-dashboard', 'watched' => '1' ] );

		$this->assertSame( [ 'the-dashboard' ], get_user_meta( get_current_user_id(), 'wp101_watched_topics', true ) );
	}

	public function test_sanitizes_the_slug() {
		$this->call( [ 'slug' => '<b>Bad Slug</b>', 'watched' => '1' ] );

		$this->assertSame( [ 'bad-slug' ], get_user_meta( get_current_user_id(), 'wp101_watched_topics', true ) );
	}

	public function test_rejects_an_empty_slug() {
		$response = $this->call( [ 'slug' => '', 'watched' => '1' ] );

		$this->assertFalse( $response['success'] );
		$this->assertSame( '', get_user_meta( get_current_user_id(), 'wp101_watched_topics', true ) );
	}

	public function test_rejects_a_bad_nonce() {
		$this->call( [ 'nonce' => 'nope', 'slug' => 'the-dashboard', 'watched' => '1' ] );

		$this->assertSame( '', get_user_meta( get_current_user_id(), 'wp101_watched_topics', true ) );
	}

	public function test_keeps_each_users_progress_separate() {
		$this->call( [ 'slug' => 'the-dashboard', 'watched' => '1' ] );
		$first = get_current_user_id();

		$this->_setRole( 'editor' );
		$this->_last_response = '';
		$this->call( [ 'slug' => 'posts-vs-pages', 'watched' => '1' ] );

		$this->assertSame( [ 'the-dashboard' ], get_user_meta( $first, 'wp101_watched_topics', true ) );
		$this->assertSame( [ 'posts-vs-pages' ], get_user_meta( get_current_user_id(), 'wp101_watched_topics', true ) );
	}
}

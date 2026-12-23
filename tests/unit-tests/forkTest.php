<?php

class ForkTest extends EO_UnitTestCase {

	public function test_extension_package_must_use_api_origin() {
		$extension = new class() extends EO_Extension {
			public function hooks() {}

			public function allows( $url ) {
				return $this->is_allowed_package_url( $url );
			}
		};
		$this->assertTrue( $extension->allows( 'https://wp-event-organiser.com/package.zip' ) );
		$this->assertFalse( $extension->allows( 'http://wp-event-organiser.com/package.zip' ) );
		$this->assertFalse( $extension->allows( 'https://example.org/package.zip' ) );
		$this->assertFalse( $extension->allows( array() ) );
	}

	public function test_cached_license_uses_plain_data() {
		$extension     = new class() extends EO_Extension {
			public function hooks() {}
		};
		$extension->id = 'example';
		update_site_option( 'example_plm_local_key', array( 'response' => maybe_serialize( new WP_Error() ) ) );
		$this->assertWPError( $extension->is_valid( '' ) );
		$this->assertIsArray( $extension->key_data );
	}

	public function test_same_day_changes_preserve_later_occurrence_ids() {
		$start = new DateTime( '2031-02-01 10:00', eo_get_blog_timezone() );
		$next  = ( clone $start )->modify( '+1 day' );
		$id    = eo_insert_event(
			array(
				'start'    => $start,
				'end'      => ( clone $start )->modify( '+1 hour' ),
				'schedule' => 'daily',
				'until'    => $next,
			)
		);

		$original = eo_get_the_occurrences( $id );
		$this->assertCount( 2, $original );
		$schedule                = eo_get_event_schedule( $id );
		$schedule['occurrences'] = array( $start, ( clone $start )->modify( '+2 hours' ), $next );
		_eventorganiser_insert_occurrences( $id, $schedule );
		$expanded = eo_get_the_occurrences( $id );
		$this->assertCount( 3, $expanded );
		$this->assertEquals( $next, $expanded[ array_key_last( $original ) ] );

		$schedule['occurrences'] = array( $start, $next );
		_eventorganiser_insert_occurrences( $id, $schedule );
		wp_cache_delete( 'eventorganiser_occurrences_' . $id );
		$this->assertEquals( $original, eo_get_the_occurrences( $id ) );
	}

	public function test_invalid_start_with_included_date_keeps_schedule() {
		require_once EVENT_ORGANISER_DIR . 'event-organiser-edit.php';
		$GLOBALS['EO_Errors'] = new WP_Error();
		wp_set_current_user( $this->factory->user->create( array( 'role' => 'administrator' ) ) );
		$id       = $this->factory->event->create();
		$original = eo_get_the_occurrences( $id );

		$_POST['_eononce'] = wp_create_nonce( 'eventorganiser_event_update_' . $id . '_' . get_current_blog_id() );
		$_POST['eo_input'] = array(
			'StartDate'   => 'invalid',
			'event-venue' => $this->factory->event_venue->create(),
			'include'     => '2031-02-02',
		);
		eventorganiser_details_save( $id );
		$this->assertTrue( $GLOBALS['EO_Errors']->has_errors() );
		$this->assertEquals( $original, eo_get_the_occurrences( $id ) );
	}

	public function test_site_notice_requires_admin_even_with_valid_nonce() {
		foreach ( array( 'subscriber', 'administrator' ) as $role ) {
			wp_set_current_user( $this->factory->user->create( array( 'role' => $role ) ) );
			$_POST['action']   = 'eventorganiser-dismiss-notice';
			$_POST['notice']   = 'example';
			$_POST['_wpnonce'] = wp_create_nonce( 'eventorganiser-dismiss-example' );
			EO_Admin_Notice_Handler::dismiss_handler();
			$this->assertSame( 'administrator' === $role, in_array( 'example', get_option( 'eventorganiser_admin_notices', array() ), true ) );
		}
	}

	public function test_calendar_setting_requires_permission_and_nonce() {
		require_once EVENT_ORGANISER_DIR . 'includes/event-organiser-ajax.php';
		$user          = wp_set_current_user( $this->factory->user->create() );
		$_POST['is24'] = 'false';
		foreach ( array( 'subscriber', 'missing_nonce', 'authorized' ) as $case ) {
			if ( 'subscriber' !== $case ) {
				$user->add_cap( 'edit_events' );
			}
			$_REQUEST['_wpnonce'] = 'missing_nonce' === $case ? '' : wp_create_nonce( 'edit_events' );
			try {
				eventorganiser_admin_cal_time_format();
				$this->fail( 'Expected the AJAX handler to terminate.' );
			} catch ( WPDieException $exception ) {
				$this->assertSame( 'authorized' === $case ? '1' : '', get_user_meta( $user->ID, 'eofc_time_format', true ) );
			}
		}
	}

	public function test_extension_metadata_must_be_plain_data() {
		$extension     = new class() extends EO_Extension {
			public function hooks() {}
		};
		$extension->id = 'example';
		add_filter(
			'pre_http_request',
			static function () {
				return array(
					'response' => array( 'code' => 200 ),
					'body'     => maybe_serialize( new WP_Error() ),
				);
			}
		);
		$this->assertFalse( $extension->get_remote_plugin_info() );
	}
}

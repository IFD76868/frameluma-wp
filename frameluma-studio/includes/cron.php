<?php
/**
 * תזמון: תזכורות ביום 3 וביום 10, וסגירה ביום 14. רץ כל שעה.
 *
 * @package frameluma-studio
 */

add_action(
	'fls_daily',
	function () {
		if ( fls_pilot_mode() ) {
			// הסטודיו כבוי: אין תזכורות ללקוחות על עבודות בוורדפרס.
			update_option( 'fls_last_cron', array( 'at' => FL_Clock::mysql(), 'result' => 'skipped: pilot mode' ), false );
			return;
		}
		$out = FL_Works::run_reminders( 'fls_notify_reminder' );
		update_option( 'fls_last_cron', array( 'at' => FL_Clock::mysql(), 'result' => $out ), false );
	}
);

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'fls_daily' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'fls_daily' );
		}
	}
);

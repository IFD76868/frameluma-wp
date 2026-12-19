<?php
/**
 * יומן שינויים: מי שינה מה ומתי.
 *
 * @package frameluma-studio
 */

/** יומן. */
class FL_Audit {
	/**
	 * @param string $type סוג אובייקט.
	 * @param int    $id מזהה.
	 * @param string $action פעולה.
	 * @param array  $data פרטים (בלי פרטי קשר).
	 * @param int    $actor מבצע.
	 */
	public static function log( $type, $id, $action, $data = array(), $actor = null ) {
		global $wpdb;
		$wpdb->insert(
			FL_DB::t( 'audit' ),
			array(
				'actor_id'    => null === $actor ? get_current_user_id() : (int) $actor,
				'object_type' => $type,
				'object_id'   => (int) $id,
				'action'      => $action,
				'data'        => $data ? wp_json_encode( $data ) : null,
				'created_at'  => FL_Clock::mysql(),
			)
		);
	}

	/**
	 * @param string $type סוג.
	 * @param int    $id מזהה.
	 * @param int    $limit כמה.
	 * @return array
	 */
	public static function for_object( $type, $id, $limit = 50 ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'audit' ) . ' WHERE object_type=%s AND object_id=%d ORDER BY id DESC LIMIT %d', $type, $id, $limit ) );
	}
}

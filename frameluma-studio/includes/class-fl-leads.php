<?php
/**
 * פניות: בדיקת התאמה (fit) ויצירת קשר (contact). כל שליחה נשמרת פעם אחת לפי submit_key.
 *
 * @package frameluma-studio
 */

/** פניות. */
class FL_Leads {
	const STATUSES = array(
		'new'         => 'ממתינה לטיפול',
		'in_progress' => 'בטיפול',
		'sample'      => 'דוגמאות בהכנה',
		'won'         => 'נסגרה · לקוח',
		'lost'        => 'נסגרה · לא רלוונטי',
	);

	/**
	 * שמירת פנייה. אותו submit_key מחזיר את אותה פנייה (לחיצה כפולה, רענון, ניסיון חוזר).
	 *
	 * @return array{id:int, created:bool}
	 */
	public static function create( $kind, $data, $submit_key ) {
		global $wpdb;
		$now = FL_Clock::mysql();
		$id  = FL_DB::insert_ignore(
			FL_DB::t( 'leads' ),
			array(
				'kind'         => $kind,
				'shop_url'     => (string) ( $data['shop_url'] ?? '' ),
				'contact_pref' => (string) ( $data['contact_pref'] ?? '' ),
				'contact'      => (string) ( $data['contact'] ?? '' ),
				'name'         => (string) ( $data['name'] ?? '' ),
				'subject'      => (string) ( $data['subject'] ?? '' ),
				'message'      => (string) ( $data['message'] ?? '' ),
				'status'       => 'new',
				'submit_key'   => $submit_key,
				'created_at'   => $now,
				'updated_at'   => $now,
			)
		);
		if ( $id ) {
			FL_Audit::log( 'lead', $id, 'created', array( 'kind' => $kind ), 0 );
			return array( 'id' => $id, 'created' => true );
		}
		return array( 'id' => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . FL_DB::t( 'leads' ) . ' WHERE submit_key=%s', $submit_key ) ), 'created' => false );
	}

	/** @return object|null */
	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'leads' ) . ' WHERE id=%d', $id ) );
	}

	/** @return array */
	public static function query( $status = '', $kind = '', $limit = 100 ) {
		global $wpdb;
		$where = array( '1=1' );
		$args  = array();
		if ( $status ) {
			$where[] = 'status=%s';
			$args[]  = $status;
		}
		if ( $kind ) {
			$where[] = 'kind=%s';
			$args[]  = $kind;
		}
		$sql = 'SELECT * FROM ' . FL_DB::t( 'leads' ) . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY created_at DESC, id DESC LIMIT ' . (int) $limit;
		return $args ? $wpdb->get_results( $wpdb->prepare( $sql, $args ) ) : $wpdb->get_results( $sql ); // phpcs:ignore
	}

	/** @return array מספר פניות לפי מצב. */
	public static function counts() {
		global $wpdb;
		$out = array_fill_keys( array_keys( self::STATUSES ), 0 );
		foreach ( $wpdb->get_results( 'SELECT status, COUNT(*) AS c FROM ' . FL_DB::t( 'leads' ) . ' GROUP BY status' ) as $r ) {
			$out[ $r->status ] = (int) $r->c;
		}
		return $out;
	}

	/** עדכון סטטוס, אחראי והערת מעקב, עם תיעוד. */
	public static function update( $id, $fields, $actor ) {
		global $wpdb;
		$allowed = array_intersect_key( $fields, array_flip( array( 'status', 'owner_id', 'follow_note', 'store_id' ) ) );
		if ( isset( $allowed['status'] ) && ! isset( self::STATUSES[ $allowed['status'] ] ) ) {
			unset( $allowed['status'] );
		}
		if ( ! $allowed ) {
			return;
		}
		$allowed['updated_at'] = FL_Clock::mysql();
		$wpdb->update( FL_DB::t( 'leads' ), $allowed, array( 'id' => (int) $id ) );
		FL_Audit::log( 'lead', $id, 'updated', array_diff_key( $allowed, array( 'follow_note' => 1, 'updated_at' => 1 ) ), $actor );
	}
}

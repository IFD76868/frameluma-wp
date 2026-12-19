<?php
/**
 * בקשות של בעלי חנות שמחכות לצוות: החזר, שינוי מסלול.
 *
 * @package frameluma-studio
 */

/** בקשות. */
class FL_Requests {
	const TYPES    = array( 'refund' => 'בקשת החזר', 'plan_change' => 'שינוי מסלול' );
	const STATUSES = array( 'open' => 'פתוחה', 'done' => 'בוצעה', 'rejected' => 'נדחתה' );

	/**
	 * בקשת החזר על יחידות זמינות בחבילה חד־פעמית. בודק זכאות לפני יצירה.
	 *
	 * @return int
	 * @throws FL_Error אין זכאות.
	 */
	public static function refund( $store_id, $grant_id, $qty, $user_id ) {
		$can = FL_Units::refundable( $store_id, $grant_id );
		$qty = (int) $qty;
		if ( $can['qty'] < 1 ) {
			throw new FL_Error( 'NOT_REFUNDABLE', 'אין בחבילה הזו יחידות זמינות להחזר.' );
		}
		if ( $qty < 1 || $qty > $can['qty'] ) {
			throw new FL_Error( 'BAD_QTY', 'אפשר לבקש החזר על 1 עד ' . $can['qty'] . ' יחידות.' );
		}
		if ( self::open_for( $store_id, 'refund', $grant_id ) ) {
			throw new FL_Error( 'DUPLICATE', 'כבר יש בקשת החזר פתוחה לחבילה הזו.' );
		}
		$g = $GLOBALS['wpdb']->get_row( $GLOBALS['wpdb']->prepare( 'SELECT unit_price FROM ' . FL_DB::t( 'grants' ) . ' WHERE id=%d', $grant_id ) );
		return self::create( $store_id, 'refund', array( 'grant_id' => $grant_id, 'qty' => $qty, 'amount' => $qty * (int) $g->unit_price ), $user_id );
	}

	/** @return int */
	public static function create( $store_id, $type, $fields, $user_id ) {
		global $wpdb;
		$now = FL_Clock::mysql();
		$wpdb->insert(
			FL_DB::t( 'requests' ),
			array(
				'store_id'    => (int) $store_id,
				'grant_id'    => (int) ( $fields['grant_id'] ?? 0 ),
				'type'        => $type,
				'qty'         => (int) ( $fields['qty'] ?? 0 ),
				'amount'      => (int) ( $fields['amount'] ?? 0 ),
				'target_plan' => (string) ( $fields['target_plan'] ?? '' ),
				'user_id'     => (int) $user_id,
				'note'        => (string) ( $fields['note'] ?? '' ),
				'created_at'  => $now,
				'updated_at'  => $now,
			)
		);
		$id = (int) $wpdb->insert_id;
		FL_Audit::log( 'store', $store_id, 'request_' . $type, array( 'request' => $id ), $user_id );
		return $id;
	}

	/** @return object|null */
	public static function open_for( $store_id, $type, $grant_id = 0 ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'requests' ) . " WHERE store_id=%d AND type=%s AND grant_id=%d AND status='open'", $store_id, $type, $grant_id ) );
	}

	/** @return array */
	public static function query( $store_id = 0, $status = '' ) {
		global $wpdb;
		$sql  = 'SELECT * FROM ' . FL_DB::t( 'requests' ) . ' WHERE 1=1';
		$args = array();
		if ( $store_id ) {
			$sql   .= ' AND store_id=%d';
			$args[] = (int) $store_id;
		}
		if ( $status ) {
			$sql   .= ' AND status=%s';
			$args[] = $status;
		}
		$sql .= ' ORDER BY id DESC LIMIT 100';
		return $args ? $wpdb->get_results( $wpdb->prepare( $sql, $args ) ) : $wpdb->get_results( $sql ); // phpcs:ignore
	}

	/** @return object|null */
	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'requests' ) . ' WHERE id=%d', $id ) );
	}

	/**
	 * הצוות מטפל בבקשה. החזר מאושר רושם תנועת החזר ביומן (וב-Woo אם יש הזמנה).
	 *
	 * @throws FL_Error בקשה סגורה.
	 */
	public static function handle( $id, $approve, $actor, $note = '' ) {
		global $wpdb;
		$r = self::get( $id );
		if ( ! $r || 'open' !== $r->status ) {
			throw new FL_Error( 'CLOSED', 'הבקשה כבר טופלה.' );
		}
		$amount = (int) $r->amount;
		if ( $approve && 'refund' === $r->type ) {
			$amount = FL_Units::refund( $r->store_id, $r->grant_id, $r->qty, $r->id, $actor );
			do_action( 'fls_refund_approved', $r, $amount );
		}
		$wpdb->update(
			FL_DB::t( 'requests' ),
			array(
				'status'     => $approve ? 'done' : 'rejected',
				'amount'     => $amount,
				'handled_by' => (int) $actor,
				'note'       => trim( $r->note . "\n" . $note ),
				'updated_at' => FL_Clock::mysql(),
			),
			array( 'id' => (int) $id )
		);
		FL_Audit::log( 'store', $r->store_id, 'request_' . ( $approve ? 'done' : 'rejected' ), array( 'request' => (int) $id ), $actor );
	}
}

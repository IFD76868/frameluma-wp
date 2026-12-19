<?php
/**
 * יתרת יחידות: הקצאות (חבילה, מחזור מנוי, זיכוי) ויומן תנועות עם מפתח אידמפוטנטיות לכל תנועה.
 *
 * מחזור חיים: שריון בתחילת הפקה, ניצול באישור / ויתור / סגירה ללא מענה,
 * שחרור בכשל סופי, ובכשל באחריות FrameLuma גם זיכוי של יחידה אחת.
 *
 * זמין = הוקצה − שוריין + שוחרר − הוחזר. משוריין = שוריין − שוחרר − נוצל. נוצל = נוצל.
 * הקצאה שפג תוקפה: הזמין שלה נספר כפג, ושריונות קיימים עדיין ננצלים או משתחררים.
 *
 * @package frameluma-studio
 */

/** יחידות. */
class FL_Units {
	const PLANS = array(
		'FL-ONCE-20'  => array( 'kind' => 'once', 'units' => 20, 'label' => 'חד־פעמי · 20 תמונות' ),
		'FL-ONCE-50'  => array( 'kind' => 'once', 'units' => 50, 'label' => 'חד־פעמי · 50 תמונות' ),
		'FL-MONTH-20' => array( 'kind' => 'monthly', 'units' => 20, 'label' => 'מנוי חודשי · 20 תמונות' ),
		'FL-MONTH-50' => array( 'kind' => 'monthly', 'units' => 50, 'label' => 'מנוי חודשי · 50 תמונות' ),
	);

	/**
	 * תוקף לפי סוג. חד־פעמי 12 חודשים; מחזור חודשי: המחזור ועוד שני מחזורים.
	 *
	 * @param string $kind סוג.
	 * @param int    $start התחלה.
	 * @return int
	 */
	public static function expiry_for( $kind, $start ) {
		$d = ( new DateTimeImmutable( '@' . $start ) );
		if ( 'monthly' === $kind ) {
			return $d->modify( '+3 months' )->getTimestamp();
		}
		return $d->modify( '+12 months' )->getTimestamp();
	}

	/**
	 * הקצאה חדשה. אידמפוטנטי לפי source_key (למשל order:12:item:3).
	 *
	 * @param int    $store_id חנות.
	 * @param string $kind once|monthly|credit|trial.
	 * @param int    $units יחידות.
	 * @param string $source_key מפתח מקור ייחודי.
	 * @param array  $extra plan, unit_price (אגורות, נטו), order_id, starts_at, expires_at (חותמות), terms_version.
	 * @return int מזהה ההקצאה (קיימת או חדשה).
	 * @throws FL_Error כמות לא תקינה.
	 */
	public static function grant( $store_id, $kind, $units, $source_key, $extra = array() ) {
		global $wpdb;
		$units = (int) $units;
		if ( $units < 1 ) {
			throw new FL_Error( 'BAD_QTY', 'כמות היחידות חייבת להיות חיובית.' );
		}
		return FL_DB::tx(
			function () use ( $wpdb, $store_id, $kind, $units, $source_key, $extra ) {
				$start  = isset( $extra['starts_at'] ) ? (int) $extra['starts_at'] : FL_Clock::now();
				$expire = isset( $extra['expires_at'] ) ? (int) $extra['expires_at'] : self::expiry_for( $kind, $start );
				$id     = FL_DB::insert_ignore(
					FL_DB::t( 'grants' ),
					array(
						'store_id'      => (int) $store_id,
						'kind'          => $kind,
						'plan'          => (string) ( $extra['plan'] ?? '' ),
						'units'         => $units,
						'unit_price'    => (int) ( $extra['unit_price'] ?? 0 ),
						'currency'      => (string) ( $extra['currency'] ?? 'ILS' ),
						'order_id'      => isset( $extra['order_id'] ) ? (int) $extra['order_id'] : null,
						'source_key'    => $source_key,
						'starts_at'     => FL_Clock::mysql( $start ),
						'expires_at'    => FL_Clock::mysql( $expire ),
						'renews_at'     => 'monthly' === $kind ? FL_Clock::mysql( ( new DateTimeImmutable( '@' . $start ) )->modify( '+1 month' )->getTimestamp() ) : null,
						'terms_version' => (string) ( $extra['terms_version'] ?? get_option( 'fls_terms_version', '0.1' ) ),
						'created_at'    => FL_Clock::mysql(),
					)
				);
				if ( ! $id ) {
					return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . FL_DB::t( 'grants' ) . ' WHERE source_key=%s', $source_key ) );
				}
				self::entry( $store_id, $id, 'grant', $units, 'grant', $id, 'grant:' . $id, (int) ( $extra['actor'] ?? 0 ), (string) ( $extra['note'] ?? '' ) );
				FL_Audit::log( 'store', $store_id, 'units_granted', array( 'grant' => $id, 'kind' => $kind, 'units' => $units, 'source' => $source_key ) );
				return $id;
			}
		);
	}

	/**
	 * תנועה ביומן. מפתח כפול לא נרשם פעמיים.
	 *
	 * @return bool נרשמה עכשיו.
	 */
	private static function entry( $store_id, $grant_id, $type, $qty, $ref_type, $ref_id, $idem, $actor = 0, $note = '' ) {
		return FL_DB::insert_ignore(
			FL_DB::t( 'ledger' ),
			array(
				'store_id'   => (int) $store_id,
				'grant_id'   => (int) $grant_id,
				'type'       => $type,
				'qty'        => (int) $qty,
				'ref_type'   => $ref_type,
				'ref_id'     => (int) $ref_id,
				'idem_key'   => $idem,
				'actor_id'   => (int) $actor,
				'note'       => mb_substr( (string) $note, 0, 250 ),
				'created_at' => FL_Clock::mysql(),
			)
		) > 0;
	}

	/**
	 * יתרה לפי הקצאה ובסך הכול.
	 *
	 * @param int  $store_id חנות.
	 * @param bool $lock נעילת שורות (בתוך עסקה).
	 * @return array{grants: array, available: int, reserved: int, used: int, expired: int, refunded: int}
	 */
	public static function balance( $store_id, $lock = false ) {
		global $wpdb;
		$grants = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'grants' ) . ' WHERE store_id=%d ORDER BY expires_at ASC, id ASC' . ( $lock ? ' FOR UPDATE' : '' ), $store_id ) );
		$sums   = $wpdb->get_results( $wpdb->prepare( 'SELECT grant_id, type, SUM(qty) AS q FROM ' . FL_DB::t( 'ledger' ) . ' WHERE store_id=%d GROUP BY grant_id, type', $store_id ) );
		$by     = array();
		foreach ( $sums as $s ) {
			$by[ (int) $s->grant_id ][ $s->type ] = (int) $s->q;
		}
		$now = FL_Clock::now();
		$tot = array( 'available' => 0, 'reserved' => 0, 'used' => 0, 'expired' => 0, 'refunded' => 0 );
		$out = array();
		foreach ( $grants as $g ) {
			$m        = $by[ (int) $g->id ] ?? array();
			$get      = function ( $k ) use ( $m ) {
				return $m[ $k ] ?? 0;
			};
			$raw      = $get( 'grant' ) - $get( 'reserve' ) + $get( 'release' ) - $get( 'refund' );
			$reserved = $get( 'reserve' ) - $get( 'release' ) - $get( 'use' );
			$expired  = FL_Clock::ts( $g->expires_at ) <= $now;
			$row      = array(
				'grant'     => $g,
				'available' => $expired ? 0 : max( 0, $raw ),
				'expired'   => $expired ? max( 0, $raw ) : 0,
				'reserved'  => $reserved,
				'used'      => $get( 'use' ),
				'refunded'  => $get( 'refund' ),
			);
			foreach ( $tot as $k => $v ) {
				$tot[ $k ] += $row[ $k ];
			}
			$out[ (int) $g->id ] = $row;
		}
		return array_merge( $tot, array( 'grants' => $out ) );
	}

	/**
	 * שריון יחידה לעבודה, מההקצאה שתפוג ראשונה. חייב לרוץ בתוך עסקה.
	 *
	 * @param int $store_id חנות.
	 * @param int $work_id עבודה.
	 * @param int $actor מבצע.
	 * @return int מזהה ההקצאה.
	 * @throws FL_Error אין יתרה.
	 */
	public static function reserve( $store_id, $work_id, $actor = 0 ) {
		$existing = self::reservation_of( $work_id );
		if ( $existing ) {
			return (int) $existing->grant_id;
		}
		$bal = self::balance( $store_id, true );
		foreach ( $bal['grants'] as $gid => $row ) {
			if ( $row['available'] > 0 ) {
				self::entry( $store_id, $gid, 'reserve', 1, 'work', $work_id, 'reserve:work:' . $work_id, $actor );
				return (int) $gid;
			}
		}
		throw new FL_Error( 'NO_UNITS', 'אין יתרה זמינה. אפשר לרכוש חבילה או לחכות לחידוש.' );
	}

	/** @return object|null שורת השריון של העבודה. */
	public static function reservation_of( $work_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'ledger' ) . " WHERE idem_key=%s", 'reserve:work:' . (int) $work_id ) );
	}

	/** @return string|null מצב השריון: open, used, released, או null. */
	public static function reservation_state( $work_id ) {
		global $wpdb;
		$keys = $wpdb->get_col( $wpdb->prepare( 'SELECT type FROM ' . FL_DB::t( 'ledger' ) . " WHERE ref_type='work' AND ref_id=%d", $work_id ) );
		if ( in_array( 'use', $keys, true ) ) {
			return 'used';
		}
		if ( in_array( 'release', $keys, true ) ) {
			return 'released';
		}
		return in_array( 'reserve', $keys, true ) ? 'open' : null;
	}

	/**
	 * ניצול השריון של עבודה. פעם אחת בלבד.
	 *
	 * @throws FL_Error אין שריון פתוח.
	 */
	public static function consume( $work_id, $actor = 0, $note = '' ) {
		$r = self::reservation_of( $work_id );
		if ( ! $r ) {
			throw new FL_Error( 'NO_RESERVATION', 'לעבודה אין יחידה משוריינת.' );
		}
		$state = self::reservation_state( $work_id );
		if ( 'released' === $state ) {
			throw new FL_Error( 'RELEASED', 'השריון של העבודה כבר שוחרר.' );
		}
		return self::entry( $r->store_id, $r->grant_id, 'use', 1, 'work', $work_id, 'use:work:' . $work_id, $actor, $note );
	}

	/**
	 * שחרור השריון של עבודה. פעם אחת, ורק אם לא נוצל.
	 *
	 * @throws FL_Error השריון כבר נוצל.
	 */
	public static function release( $work_id, $actor = 0, $note = '' ) {
		$r = self::reservation_of( $work_id );
		if ( ! $r ) {
			return false;
		}
		if ( 'used' === self::reservation_state( $work_id ) ) {
			throw new FL_Error( 'ALREADY_USED', 'היחידה כבר נוצלה ואי אפשר לשחרר אותה.' );
		}
		return self::entry( $r->store_id, $r->grant_id, 'release', 1, 'work', $work_id, 'release:work:' . $work_id, $actor, $note );
	}

	/**
	 * זיכוי על כשל סופי באחריות FrameLuma: יחידה אחת, בתוקף עד המאוחר מבין התוקף המקורי לבין 30 ימים מעכשיו.
	 *
	 * @return int מזהה הקצאת הזיכוי.
	 */
	public static function credit_for_failure( $work_id, $actor = 0 ) {
		global $wpdb;
		$r = self::reservation_of( $work_id );
		if ( ! $r ) {
			return 0;
		}
		$orig   = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'grants' ) . ' WHERE id=%d', $r->grant_id ) );
		$expiry = max( FL_Clock::ts( $orig->expires_at ), FL_Clock::now() + 30 * DAY_IN_SECONDS );
		return self::grant(
			(int) $r->store_id,
			'credit',
			1,
			'credit:work:' . (int) $work_id,
			array(
				'expires_at' => $expiry,
				'actor'      => $actor,
				'note'       => 'זיכוי על כשל סופי בעבודה ' . (int) $work_id,
			)
		);
	}

	/**
	 * כמה אפשר להחזיר בהקצאה חד־פעמית: יחידות זמינות כפול המחיר נטו ליחידה.
	 *
	 * @return array{qty:int, amount:int}
	 */
	public static function refundable( $store_id, $grant_id ) {
		$bal = self::balance( $store_id );
		$row = $bal['grants'][ (int) $grant_id ] ?? null;
		if ( ! $row || 'once' !== $row['grant']->kind ) {
			return array( 'qty' => 0, 'amount' => 0 );
		}
		return array( 'qty' => $row['available'], 'amount' => $row['available'] * (int) $row['grant']->unit_price );
	}

	/**
	 * החזר יחידות זמינות מהקצאה חד־פעמית. אידמפוטנטי לפי בקשה.
	 *
	 * @throws FL_Error כמות גבוהה מהזמין, או סוג שאינו בר החזר.
	 */
	public static function refund( $store_id, $grant_id, $qty, $request_id, $actor = 0 ) {
		return FL_DB::tx(
			function () use ( $store_id, $grant_id, $qty, $request_id, $actor ) {
				$bal = self::balance( $store_id, true );
				$row = $bal['grants'][ (int) $grant_id ] ?? null;
				if ( ! $row || 'once' !== $row['grant']->kind ) {
					throw new FL_Error( 'NOT_REFUNDABLE', 'רק חבילה חד־פעמית ניתנת להחזר.' );
				}
				$qty = (int) $qty;
				if ( $qty < 1 || $qty > $row['available'] ) {
					throw new FL_Error( 'BAD_QTY', 'אפשר להחזיר עד ' . (int) $row['available'] . ' יחידות זמינות.' );
				}
				self::entry( $store_id, $grant_id, 'refund', $qty, 'request', $request_id, 'refund:request:' . (int) $request_id, $actor );
				return $qty * (int) $row['grant']->unit_price;
			}
		);
	}

	/** @return array תנועות אחרונות לחנות. */
	public static function ledger( $store_id, $limit = 100, $grant_id = 0 ) {
		global $wpdb;
		if ( $grant_id ) {
			return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'ledger' ) . ' WHERE store_id=%d AND grant_id=%d ORDER BY id DESC LIMIT %d', $store_id, $grant_id, $limit ) );
		}
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'ledger' ) . ' WHERE store_id=%d ORDER BY id DESC LIMIT %d', $store_id, $limit ) );
	}

	/** @return object|null המנוי החודשי הפעיל האחרון. */
	public static function current_subscription( $store_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'grants' ) . " WHERE store_id=%d AND kind='monthly' ORDER BY starts_at DESC, id DESC LIMIT 1", $store_id ) );
	}

	/** ביטול חידוש: בתוקף בחיוב הבא, בלי החזר. */
	public static function cancel_renewal( $store_id, $actor ) {
		global $wpdb;
		$sub = self::current_subscription( $store_id );
		if ( ! $sub ) {
			throw new FL_Error( 'NO_SUB', 'אין מנוי פעיל.' );
		}
		$wpdb->update( FL_DB::t( 'grants' ), array( 'cancel_at_renewal' => 1 ), array( 'id' => $sub->id ) );
		FL_Audit::log( 'store', $store_id, 'renewal_cancelled', array( 'grant' => (int) $sub->id ), $actor );
		return $sub;
	}

	/** @return string תווית סוג. */
	public static function kind_label( $kind ) {
		$map = array( 'once' => 'חד־פעמי', 'monthly' => 'מחזור מנוי', 'credit' => 'זיכוי', 'trial' => 'דוגמאות' );
		return $map[ $kind ] ?? $kind;
	}

	/** @return string תווית תנועה. */
	public static function type_label( $type ) {
		$map = array( 'grant' => 'הקצאה', 'reserve' => 'שריון', 'release' => 'שחרור', 'use' => 'ניצול', 'refund' => 'החזר' );
		return $map[ $type ] ?? $type;
	}
}

<?php
/**
 * חנויות, חברות בחנות והזמנות לצוות.
 *
 * תפקידים בחנות: owner (בעלים), approver (מאשר), producer (מפיק מורשה), member (צפייה).
 *
 * @package frameluma-studio
 */

/** חנויות. */
class FL_Stores {
	const ROLES = array(
		'owner'    => 'בעלים',
		'approver' => 'מאשר',
		'producer' => 'מפיק מורשה',
		'member'   => 'צפייה',
	);

	const STEPS = array(
		'reference'    => 'איסוף רפרנס',
		'check3'       => 'בדיקת שלושה דגמים',
		'trial4'       => 'הפקה רביעית בהרשאת ניסיון',
		'self_service' => 'שירות עצמי',
	);

	/** @return object|null */
	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'stores' ) . ' WHERE id=%d', $id ) );
	}

	/** @return array כל החנויות. */
	public static function all() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . FL_DB::t( 'stores' ) . ' ORDER BY name ASC' );
	}

	/**
	 * חנות חדשה. אם ניתן בעלים, הוא מצורף כבעלים.
	 *
	 * @return int
	 * @throws FL_Error שם חסר.
	 */
	public static function create( $name, $owner_user_id = 0, $args = array() ) {
		global $wpdb;
		$name = trim( (string) $name );
		if ( '' === $name ) {
			throw new FL_Error( 'NAME_REQUIRED', 'צריך שם חנות.' );
		}
		$wpdb->insert(
			FL_DB::t( 'stores' ),
			array(
				'name'         => mb_substr( $name, 0, 190 ),
				'site_url'     => esc_url_raw( (string) ( $args['site_url'] ?? '' ) ),
				'notify_email' => sanitize_email( (string) ( $args['notify_email'] ?? '' ) ),
				'created_at'   => FL_Clock::mysql(),
			)
		);
		$id = (int) $wpdb->insert_id;
		if ( $owner_user_id ) {
			self::add_member( $id, $owner_user_id, 'owner' );
		}
		FL_Audit::log( 'store', $id, 'created', array( 'name' => $name ) );
		return $id;
	}

	/** עדכון שדות חנות. */
	public static function update( $id, $fields ) {
		global $wpdb;
		$allowed = array_intersect_key( $fields, array_flip( array( 'name', 'site_url', 'onboard_step', 'style_name', 'style_status', 'style_brief', 'notify_email' ) ) );
		if ( $allowed ) {
			$wpdb->update( FL_DB::t( 'stores' ), $allowed, array( 'id' => (int) $id ) );
			FL_Audit::log( 'store', $id, 'updated', array_keys( $allowed ) );
		}
	}

	/** @return object|null חברות פעילה. */
	public static function membership( $store_id, $user_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'members' ) . " WHERE store_id=%d AND user_id=%d AND status='active'", $store_id, $user_id ) );
	}

	/** @return array חנויות שהמשתמש חבר בהן, עם התפקיד. */
	public static function for_user( $user_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT s.*, m.role AS member_role FROM ' . FL_DB::t( 'stores' ) . ' s JOIN ' . FL_DB::t( 'members' ) . " m ON m.store_id=s.id WHERE m.user_id=%d AND m.status='active' ORDER BY s.name", $user_id ) );
	}

	/** @return array חברי חנות פעילים. */
	public static function members( $store_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'members' ) . " WHERE store_id=%d AND status='active' ORDER BY id", $store_id ) );
	}

	/**
	 * צירוף או החזרה לחנות. אידמפוטנטי.
	 *
	 * @throws FL_Error תפקיד לא מוכר.
	 */
	public static function add_member( $store_id, $user_id, $role ) {
		global $wpdb;
		if ( ! isset( self::ROLES[ $role ] ) ) {
			throw new FL_Error( 'BAD_ROLE', 'תפקיד לא מוכר.' );
		}
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'members' ) . ' WHERE store_id=%d AND user_id=%d', $store_id, $user_id ) );
		if ( $row ) {
			if ( 'active' !== $row->status ) {
				$wpdb->update( FL_DB::t( 'members' ), array( 'status' => 'active', 'role' => $role ), array( 'id' => $row->id ) );
				FL_Audit::log( 'store', $store_id, 'member_restored', array( 'user' => (int) $user_id, 'role' => $role ) );
			}
			return (int) $row->id;
		}
		$wpdb->insert(
			FL_DB::t( 'members' ),
			array(
				'store_id'   => (int) $store_id,
				'user_id'    => (int) $user_id,
				'role'       => $role,
				'created_at' => FL_Clock::mysql(),
			)
		);
		FL_Audit::log( 'store', $store_id, 'member_added', array( 'user' => (int) $user_id, 'role' => $role ) );
		return (int) $wpdb->insert_id;
	}

	/** @return int מספר בעלים פעילים. */
	private static function owner_count( $store_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . FL_DB::t( 'members' ) . " WHERE store_id=%d AND role='owner' AND status='active'", $store_id ) );
	}

	/**
	 * שינוי תפקיד. אין הורדה של הבעלים האחרון.
	 *
	 * @throws FL_Error בעלים אחרון או חבר לא קיים.
	 */
	public static function set_role( $store_id, $user_id, $role ) {
		global $wpdb;
		$m = self::membership( $store_id, $user_id );
		if ( ! $m ) {
			throw new FL_Error( 'NOT_MEMBER', 'המשתמש אינו חבר בחנות.' );
		}
		if ( ! isset( self::ROLES[ $role ] ) ) {
			throw new FL_Error( 'BAD_ROLE', 'תפקיד לא מוכר.' );
		}
		if ( 'owner' === $m->role && 'owner' !== $role && self::owner_count( $store_id ) <= 1 ) {
			throw new FL_Error( 'LAST_OWNER', 'אי אפשר להוריד את הבעלים האחרון. מנו בעלים נוסף קודם.' );
		}
		$wpdb->update( FL_DB::t( 'members' ), array( 'role' => $role ), array( 'id' => $m->id ) );
		FL_Audit::log( 'store', $store_id, 'role_changed', array( 'user' => (int) $user_id, 'from' => $m->role, 'to' => $role ) );
	}

	/**
	 * ביטול גישה. משפיע מיד, גם על סשן פעיל (כל בקשה בודקת חברות מחדש).
	 *
	 * @throws FL_Error בעלים אחרון.
	 */
	public static function revoke( $store_id, $user_id ) {
		global $wpdb;
		$m = self::membership( $store_id, $user_id );
		if ( ! $m ) {
			return;
		}
		if ( 'owner' === $m->role && self::owner_count( $store_id ) <= 1 ) {
			throw new FL_Error( 'LAST_OWNER', 'אי אפשר להסיר את הבעלים האחרון.' );
		}
		$wpdb->update( FL_DB::t( 'members' ), array( 'status' => 'revoked' ), array( 'id' => $m->id ) );
		FL_Audit::log( 'store', $store_id, 'member_revoked', array( 'user' => (int) $user_id ) );
	}

	/**
	 * הזמנה לצוות. מחזירה את הטוקן הגלוי (נשמר רק גיבוב).
	 *
	 * @return array{id:int, token:string}
	 * @throws FL_Error אימייל או תפקיד לא תקינים.
	 */
	public static function invite( $store_id, $email, $role, $actor ) {
		global $wpdb;
		$email = sanitize_email( $email );
		if ( ! is_email( $email ) ) {
			throw new FL_Error( 'BAD_EMAIL', 'כתובת אימייל לא תקינה.' );
		}
		if ( ! isset( self::ROLES[ $role ] ) ) {
			throw new FL_Error( 'BAD_ROLE', 'בחרו תפקיד.' );
		}
		$token = bin2hex( random_bytes( 24 ) );
		$wpdb->insert(
			FL_DB::t( 'invites' ),
			array(
				'store_id'   => (int) $store_id,
				'email'      => strtolower( $email ),
				'role'       => $role,
				'token_hash' => hash( 'sha256', $token ),
				'expires_at' => FL_Clock::mysql( FL_Clock::now() + 7 * DAY_IN_SECONDS ),
				'created_by' => (int) $actor,
				'created_at' => FL_Clock::mysql(),
			)
		);
		FL_Audit::log( 'store', $store_id, 'invited', array( 'role' => $role ), $actor );
		return array( 'id' => (int) $wpdb->insert_id, 'token' => $token );
	}

	/** @return object|null הזמנה לפי טוקן גלוי. */
	public static function invite_by_token( $token ) {
		global $wpdb;
		if ( ! is_string( $token ) || ! preg_match( '/^[a-f0-9]{48}$/', $token ) ) {
			return null;
		}
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'invites' ) . ' WHERE token_hash=%s', hash( 'sha256', $token ) ) );
	}

	/** @return array הזמנות פתוחות. */
	public static function open_invites( $store_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'invites' ) . ' WHERE store_id=%d AND accepted_at IS NULL AND revoked_at IS NULL AND expires_at > %s ORDER BY id DESC', $store_id, FL_Clock::mysql() ) );
	}

	/** ביטול הזמנה פתוחה. */
	public static function revoke_invite( $store_id, $invite_id ) {
		global $wpdb;
		$wpdb->update( FL_DB::t( 'invites' ), array( 'revoked_at' => FL_Clock::mysql() ), array( 'id' => (int) $invite_id, 'store_id' => (int) $store_id ) );
	}

	/**
	 * קבלת הזמנה: אימייל תואם, בתוקף, לא בוטלה. קישור משומש לא משכפל חברות.
	 *
	 * @return int מזהה החנות.
	 * @throws FL_Error הזמנה לא תקפה.
	 */
	public static function accept_invite( $token, $user ) {
		global $wpdb;
		$inv = self::invite_by_token( $token );
		if ( ! $inv || $inv->revoked_at ) {
			throw new FL_Error( 'INVITE_INVALID', 'ההזמנה לא תקפה. בקשו מבעלי החנות הזמנה חדשה.' );
		}
		if ( $inv->accepted_at ) {
			if ( (int) $inv->accepted_by === (int) $user->ID ) {
				return (int) $inv->store_id; // כבר התקבלה על ידי אותו משתמש.
			}
			throw new FL_Error( 'INVITE_USED', 'ההזמנה כבר נוצלה.' );
		}
		if ( FL_Clock::ts( $inv->expires_at ) <= FL_Clock::now() ) {
			throw new FL_Error( 'INVITE_EXPIRED', 'פג תוקף ההזמנה. בקשו מבעלי החנות הזמנה חדשה.' );
		}
		if ( strtolower( $user->user_email ) !== strtolower( $inv->email ) ) {
			throw new FL_Error( 'INVITE_EMAIL', 'ההזמנה נשלחה לכתובת אחרת. היכנסו עם החשבון של הכתובת שהוזמנה.' );
		}
		return FL_DB::tx(
			function () use ( $wpdb, $inv, $user ) {
				self::add_member( $inv->store_id, $user->ID, $inv->role );
				$wpdb->update( FL_DB::t( 'invites' ), array( 'accepted_by' => (int) $user->ID, 'accepted_at' => FL_Clock::mysql() ), array( 'id' => $inv->id ) );
				return (int) $inv->store_id;
			}
		);
	}
}

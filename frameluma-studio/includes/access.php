<?php
/**
 * תפקידים, הרשאות וחנות נוכחית.
 *
 * תפקידי צוות (WordPress): fl_ops (עירית), fl_production (צוות הפקה), fl_sales (נריה).
 * תפקידים בחנות: ראו FL_Stores::ROLES. כל בקשה בודקת חברות מחדש, כך שביטול גישה משפיע מיד.
 *
 * @package frameluma-studio
 */

/** יצירת תפקידי הצוות. */
function fls_install_roles() {
	add_role( 'fl_ops', 'FrameLuma · תפעול', array( 'read' => true, 'fl_ops' => true, 'fl_production' => true, 'fl_sales' => true, 'upload_files' => true ) );
	add_role( 'fl_production', 'FrameLuma · הפקה', array( 'read' => true, 'fl_production' => true, 'upload_files' => true ) );
	add_role( 'fl_sales', 'FrameLuma · מכירות', array( 'read' => true, 'fl_sales' => true ) );
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( array( 'fl_ops', 'fl_production', 'fl_sales' ) as $cap ) {
			$admin->add_cap( $cap );
		}
	}
}

/** @return bool המשתמש בצוות (כל תפקיד). */
function fls_is_staff( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	return user_can( $user_id, 'fl_ops' ) || user_can( $user_id, 'fl_production' ) || user_can( $user_id, 'fl_sales' );
}

/**
 * החנות הנוכחית של המשתמש: לפי בחירה שמורה, ואם אינה תקפה, החנות הראשונה שלו.
 *
 * @return object|null החנות עם member_role.
 */
function fls_current_store() {
	static $cache = array();
	$uid = get_current_user_id();
	if ( ! $uid ) {
		return null;
	}
	if ( array_key_exists( $uid, $cache ) ) {
		return $cache[ $uid ];
	}
	$stores = FL_Stores::for_user( $uid );
	$pick   = (int) get_user_meta( $uid, 'fls_store', true );
	$out    = null;
	foreach ( $stores as $s ) {
		if ( (int) $s->id === $pick ) {
			$out = $s;
		}
	}
	if ( ! $out && $stores ) {
		$out = $stores[0];
	}
	$cache[ $uid ] = $out;
	return $out;
}

/**
 * האם לתפקיד בחנות מותרת הפעולה.
 *
 * @param string $action view|decide|produce|style|team|balance|orders|store_settings|refund.
 * @param string $role תפקיד בחנות.
 * @return bool
 */
function fls_role_allows( $action, $role ) {
	$map = array(
		'view'           => array( 'owner', 'approver', 'producer', 'member' ),
		'decide'         => array( 'owner', 'approver' ),
		'produce'        => array( 'owner', 'producer' ),
		'style'          => array( 'owner' ),
		'team'           => array( 'owner' ),
		'balance'        => array( 'owner', 'producer' ),
		'refund'         => array( 'owner' ),
		'orders'         => array( 'owner' ),
		'store_settings' => array( 'owner' ),
	);
	return in_array( $role, $map[ $action ] ?? array(), true );
}

/**
 * הרשאה בחנות הנוכחית.
 *
 * @return bool
 */
function fls_can( $action, $store = null ) {
	$store = $store ? $store : fls_current_store();
	if ( ! $store ) {
		return false;
	}
	$m = FL_Stores::membership( $store->id, get_current_user_id() );
	return $m && fls_role_allows( $action, $m->role );
}

/**
 * הפקה עצמית מותרת? בפיילוט רק לצוות, אלא אם החנות עברה לשירות עצמי (או בהרשאת ניסיון לדגם הרביעי).
 *
 * @return bool
 */
function fls_self_service_open( $store ) {
	return $store && in_array( $store->onboard_step, array( 'trial4', 'self_service' ), true );
}

/** 404 בלי לחשוף שהמשאב קיים. */
function fls_not_found() {
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
	include get_query_template( '404' );
	exit;
}

/** הודעת חד־פעמית אחרי הפניה (PRG). */
function fls_flash( $msg = null, $type = 'ok' ) {
	$uid = get_current_user_id();
	$key = 'fls_flash_' . ( $uid ? $uid : 'anon' );
	if ( null !== $msg ) {
		if ( $uid ) {
			set_transient( $key, array( 'msg' => $msg, 'type' => $type ), 120 );
		}
		return null;
	}
	$f = $uid ? get_transient( $key ) : false;
	if ( $f ) {
		delete_transient( $key );
	}
	return $f ? $f : null;
}

/** מספר בפורמט ש״ח מאגורות. */
function fls_money( $agorot, $currency = 'ILS' ) {
	$sym = 'ILS' === $currency ? '₪' : $currency;
	return number_format( $agorot / 100, ( $agorot % 100 ) ? 2 : 0 ) . ' ' . $sym;
}

/** תאריך מקומי מתאריך UTC. */
function fls_date( $mysql, $with_time = false ) {
	if ( ! $mysql ) {
		return '—';
	}
	return wp_date( $with_time ? 'j.n.Y H:i' : 'j.n.Y', FL_Clock::ts( $mysql ) );
}

/** @return string שם תצוגה של משתמש. */
function fls_user_name( $user_id ) {
	if ( ! $user_id ) {
		return 'המערכת';
	}
	$u = get_userdata( $user_id );
	return $u ? $u->display_name : 'משתמש שנמחק';
}

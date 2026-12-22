<?php
/**
 * הודעות במייל. כל פונקציה מחזירה אם השליחה הצליחה (משמש לאישור מסירה ביום 14).
 *
 * @package frameluma-studio
 */

/**
 * מייל RTL פשוט.
 *
 * @param string|string[] $to נמענים.
 * @param string          $subject נושא.
 * @param string[]        $lines שורות.
 * @param string          $link קישור לפעולה.
 * @param string          $link_label תווית.
 * @return bool
 */
function fls_mail( $to, $subject, $lines, $link = '', $link_label = 'לפתיחה' ) {
	$to = array_filter( array_unique( (array) $to ) );
	if ( ! $to ) {
		return false;
	}
	$body = '<div dir="rtl" style="font-family:Arial,sans-serif;font-size:16px;line-height:1.6;color:#1a1a1a">';
	foreach ( $lines as $l ) {
		$body .= '<p>' . esc_html( $l ) . '</p>';
	}
	if ( $link ) {
		$body .= '<p><a href="' . esc_url( $link ) . '" style="display:inline-block;background:#fec603;color:#1a1a1a;padding:12px 24px;text-decoration:none;font-weight:bold">' . esc_html( $link_label ) . '</a></p>';
	}
	$body .= '<p style="color:#6b6b6b;font-size:13px">FrameLuma · סטודיו צילום דיגיטלי של IF Digital Pros</p></div>';
	return (bool) wp_mail( $to, $subject, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
}

/** @return string[] נמעני אישורים של חנות: הנמען שהוגדר, ואם אין, הבעלים והמאשרים. */
function fls_store_recipients( $store_id ) {
	$store = FL_Stores::get( $store_id );
	if ( $store && $store->notify_email ) {
		return array( $store->notify_email );
	}
	$out = array();
	foreach ( FL_Stores::members( $store_id ) as $m ) {
		if ( in_array( $m->role, array( 'owner', 'approver' ), true ) ) {
			$u = get_userdata( $m->user_id );
			if ( $u ) {
				$out[] = $u->user_email;
			}
		}
	}
	return $out;
}

/** @return string[] */
function fls_staff_emails( $which ) {
	$opt = get_option( 'sales' === $which ? 'fls_sales_email' : 'fls_ops_email', '' );
	$out = array_filter( array_map( 'trim', explode( ',', (string) $opt ) ) );
	return $out ? $out : array( get_option( 'admin_email' ) );
}

/** גרסה חדשה מוכנה לבדיקה. */
function fls_notify_version( $work ) {
	return fls_mail(
		fls_store_recipients( $work->store_id ),
		'תמונה חדשה מחכה לאישור: ' . $work->title,
		array( 'גרסה ' . (int) $work->current_version . ' של ' . $work->title . ' מוכנה.', 'אפשר לאשר ולהוריד, או לבקש תיקון. עד שתי הרצות תיקון לכל תמונה.' ),
		home_url( '/studio/work/' . (int) $work->id . '/' ),
		'לבדיקת התמונה'
	);
}

/** תזכורת יום 3 / יום 10. */
function fls_notify_reminder( $work, $n ) {
	$lines = array( $work->title . ' עדיין מחכה להחלטה.' );
	if ( 2 === (int) $n ) {
		$lines[] = 'אם לא תתקבל החלטה עד יום 14 ממועד המסירה, העבודה תיסגר ״ללא מענה״, היחידה תנוצל והגרסה תישאר זמינה להורדה.';
	}
	return fls_mail( fls_store_recipients( $work->store_id ), 'תזכורת: תמונה מחכה לאישור', $lines, home_url( '/studio/work/' . (int) $work->id . '/' ), 'לבדיקת התמונה' );
}

/** הזמנה לצוות. */
function fls_notify_invite( $store, $email, $role, $token ) {
	return fls_mail(
		$email,
		'הוזמנת לסטודיו של ' . $store->name . ' ב-FrameLuma',
		array( 'הוזמנת להצטרף לסטודיו של ' . $store->name . ' בתפקיד ' . ( FL_Stores::ROLES[ $role ] ?? $role ) . '.', 'הקישור בתוקף 7 ימים ומיועד לכתובת הזו בלבד.' ),
		home_url( '/invite/?token=' . $token ),
		'קבלת ההזמנה'
	);
}

/** פנייה חדשה ללוח נריה (העתק לעירית). בלי לשלוח לכלי מדידה. */
function fls_notify_lead( $lead_id, $kind ) {
	return fls_mail(
		array_merge( fls_staff_emails( 'sales' ), fls_staff_emails( 'ops' ) ),
		'fit' === $kind ? 'בדיקת התאמה חדשה ממתינה לטיפול' : 'פנייה חדשה מטופס יצירת קשר',
		array( 'fit' === $kind ? 'נכנסה בדיקת התאמה חדשה.' : 'נכנסה פנייה כללית.', 'הפרטים בלוח הפניות.' ),
		home_url( '/accounts/?lead=' . (int) $lead_id ),
		'ללוח הפניות'
	);
}

/** אירוע שדורש את הצוות: בקשת תיקון, חריג, בקשת החזר. */
function fls_notify_ops( $subject, $line, $link ) {
	return fls_mail( fls_staff_emails( 'ops' ), $subject, array( $line ), $link, 'לפתיחה' );
}

<?php
/**
 * טיפול בשליחת טפסים בסטודיו, בלוח ההפקות ובלוח הפניות.
 * כל פעולה: nonce, בדיקת תפקיד וחנות בשרת, ואז הפניה (PRG) עם הודעה.
 *
 * @package frameluma-studio
 */

/** @return int|string ערך מהטופס. */
function fls_post( $key, $int = false ) {
	$v = wp_unslash( $_POST[ $key ] ?? '' );
	return $int ? (int) $v : sanitize_textarea_field( (string) $v );
}

/** חזרה לעמוד הנוכחי עם הודעה. */
function fls_back( $msg, $type = 'ok', $url = '' ) {
	fls_flash( $msg, $type );
	wp_safe_redirect( $url ? $url : home_url( add_query_arg( array() ) ) );
	exit;
}

/**
 * עבודה + חנות + תפקיד, או 404.
 *
 * @return array{0: object, 1: object|null}
 */
function fls_work_for_member( $work_id, $action = 'view' ) {
	$w = FL_Works::get( $work_id );
	if ( ! $w ) {
		fls_not_found();
	}
	$m = FL_Stores::membership( $w->store_id, get_current_user_id() );
	if ( ! $m ) {
		fls_not_found();
	}
	if ( ! fls_role_allows( $action, $m->role ) ) {
		fls_back( 'אין לך הרשאה לפעולה הזו בחנות.', 'error' );
	}
	return array( $w, $m );
}

/** @param string $route הנתיב. */
function fls_handle_post( $route ) {
	$action = sanitize_key( $_POST['fls_action'] ?? '' );
	if ( ! $action ) {
		return;
	}
	$gates = array( 'login', 'register', 'invite', 'forgot', 'reset' );
	$nonce = in_array( $action, $gates, true ) ? 'fls_gate_' . $action : 'fls_' . $action;
	if ( ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', $nonce ) ) {
		if ( in_array( $action, $gates, true ) ) {
			fls_form_error( 'פג תוקף הטופס. נסו שוב.' );
			return;
		}
		fls_back( 'פג תוקף הטופס. נסו שוב.', 'error' );
	}
	if ( in_array( $action, $gates, true ) ) {
		call_user_func( 'fls_handle_' . $action );
		return;
	}
	if ( fls_pilot_mode() && ! in_array( $action, fls_pilot_allowed_actions(), true ) ) {
		fls_back( 'הסטודיו בוורדפרס כבוי. חנויות, יתרות והפקות מנוהלות במערכת: ' . fls_pilot_url() . '/pilot/admin', 'error' );
	}
	$uid = get_current_user_id();
	try {
		switch ( $action ) {
			case 'switch_store':
				$sid = fls_post( 'store_id', true );
				if ( FL_Stores::membership( $sid, $uid ) ) {
					update_user_meta( $uid, 'fls_store', $sid );
				}
				wp_safe_redirect( home_url( '/studio/' ) );
				exit;

			case 'decide':
				list( $w ) = fls_work_for_member( fls_post( 'work_id', true ), 'decide' );
				$version   = fls_post( 'version', true );
				$decision  = fls_post( 'decision' );
				if ( 'approve' === $decision ) {
					FL_Works::approve( $w->id, $uid, $version );
					fls_back( 'התמונה אושרה. יחידה אחת נוצלה, וההורדה פתוחה.' );
				} elseif ( 'waive' === $decision ) {
					FL_Works::waive( $w->id, $uid, $version );
					fls_back( 'התמונה התקבלה כפי שהיא. יחידה אחת נוצלה, וההורדה פתוחה.' );
				} elseif ( 'fix' === $decision ) {
					$st = FL_Works::request_fix( $w->id, $uid, $version, fls_post( 'fix_type' ), fls_post( 'note' ) );
					if ( 'exception' === $st ) {
						fls_notify_ops( 'בקשת תיקון שלישית: ' . $w->title, 'החנות ביקשה תיקון שלישי. העבודה עברה לחריג, בלי ריצה ובלי חיוב.', home_url( '/ops/work/' . (int) $w->id . '/' ) );
						fls_back( 'זו בקשת התיקון השלישית. הצוות יבדוק אותה ויחזור אליכם, בלי חיוב נוסף.', 'info' );
					}
					fls_notify_ops( 'בקשת תיקון: ' . $w->title, 'התבקש תיקון לגרסה ' . (int) $version . '.', home_url( '/ops/work/' . (int) $w->id . '/' ) );
					fls_back( 'בקשת התיקון נשלחה. נעדכן כשהגרסה החדשה מוכנה.' );
				}
				break;

			case 'new_work':
				$store = fls_current_store();
				if ( ! $store || ! fls_can( 'produce', $store ) || ! fls_self_service_open( $store ) ) {
					fls_back( 'בפיילוט הצוות מפיק עבורכם. אפשר לשלוח לנו תמונות מקור.', 'error' );
				}
				$src = fls_store_upload( $_FILES['source'] ?? array(), $store->id );
				$id  = FL_Works::create( $store->id, fls_post( 'title' ), $uid, 'self:' . fls_post( 'form_key' ), array( 'sku' => fls_post( 'sku' ), 'source_file' => $src, 'style_name' => $store->style_name ) );
				fls_notify_ops( 'הפקה חדשה בשירות עצמי', $store->name . ': ' . fls_post( 'title' ), home_url( '/ops/work/' . $id . '/' ) );
				fls_back( 'ההפקה התחילה ויחידה אחת שוריינה.', 'ok', home_url( '/studio/work/' . $id . '/' ) );
				break;

			case 'style_submit':
				$store = fls_current_store();
				if ( ! fls_can( 'style', $store ) ) {
					fls_back( 'רק בעלי החנות מעדכנים סגנון.', 'error' );
				}
				$brief           = json_decode( (string) $store->style_brief, true );
				$brief           = is_array( $brief ) ? $brief : array( 'refs' => array() );
				if ( ! empty( $_FILES['reference']['name'] ) ) {
					$brief['refs'][] = fls_store_upload( $_FILES['reference'], $store->id );
				} elseif ( empty( $brief['refs'] ) ) {
					throw new FL_Error( 'REF_REQUIRED', 'צריך לפחות תמונת רפרנס אחת.' );
				}
				$brief['guide']  = fls_post( 'guide' );
				$brief['keep']   = fls_post( 'keep' );
				FL_Stores::update( $store->id, array( 'style_brief' => wp_json_encode( $brief ), 'style_status' => 'submitted' ) );
				fls_notify_ops( 'רפרנס חדש לסגנון', $store->name . ' הוסיפה רפרנס ובריף.', home_url( '/accounts/' . (int) $store->id . '/' ) );
				fls_back( 'הרפרנס נשמר. נכין הצעת סגנון על שלושה דגמים.' );
				break;

			case 'style_approve':
				$store = fls_current_store();
				if ( ! fls_can( 'style', $store ) || 'proposed' !== $store->style_status ) {
					fls_back( 'אין הצעת סגנון שממתינה לאישור.', 'error' );
				}
				FL_Stores::update( $store->id, array( 'style_status' => 'approved' ) );
				fls_notify_ops( 'סגנון אושר', $store->name . ' אישרה את הסגנון.', home_url( '/accounts/' . (int) $store->id . '/' ) );
				fls_back( 'הסגנון אושר.' );
				break;

			case 'team_invite':
				$store = fls_current_store();
				if ( ! fls_can( 'team', $store ) ) {
					fls_back( 'רק בעלי החנות מנהלים צוות.', 'error' );
				}
				$email = sanitize_email( fls_post( 'email' ) );
				$role  = fls_post( 'role' );
				$inv   = FL_Stores::invite( $store->id, $email, $role, $uid );
				$sent  = fls_notify_invite( $store, $email, $role, $inv['token'] );
				fls_back( $sent ? 'ההזמנה נשלחה ל־' . $email . '.' : 'ההזמנה נוצרה, אבל המייל לא נשלח. נסו שוב או פנו אלינו.', $sent ? 'ok' : 'error' );
				break;

			case 'team_role':
				$store = fls_current_store();
				if ( ! fls_can( 'team', $store ) ) {
					fls_back( 'רק בעלי החנות מנהלים צוות.', 'error' );
				}
				FL_Stores::set_role( $store->id, fls_post( 'user_id', true ), fls_post( 'role' ) );
				fls_back( 'התפקיד עודכן.' );
				break;

			case 'team_revoke':
				$store = fls_current_store();
				if ( ! fls_can( 'team', $store ) ) {
					fls_back( 'רק בעלי החנות מנהלים צוות.', 'error' );
				}
				FL_Stores::revoke( $store->id, fls_post( 'user_id', true ) );
				fls_back( 'הגישה בוטלה. השינוי חל מיד, גם על מי שמחובר עכשיו.' );
				break;

			case 'invite_revoke':
				$store = fls_current_store();
				if ( fls_can( 'team', $store ) ) {
					FL_Stores::revoke_invite( $store->id, fls_post( 'invite_id', true ) );
				}
				fls_back( 'ההזמנה בוטלה.' );
				break;

			case 'refund_request':
				$store = fls_current_store();
				if ( ! fls_can( 'refund', $store ) ) {
					fls_back( 'רק בעלי החנות מבקשים החזר.', 'error' );
				}
				$rid = FL_Requests::refund( $store->id, fls_post( 'grant_id', true ), fls_post( 'qty', true ), $uid );
				fls_notify_ops( 'בקשת החזר', $store->name . ' ביקשה החזר.', home_url( '/accounts/' . (int) $store->id . '/' ) );
				fls_back( 'בקשת ההחזר התקבלה (מס׳ ' . $rid . '). נבדוק זכאות ונעדכן במייל.' );
				break;

			case 'cancel_renewal':
				$store = fls_current_store();
				if ( ! fls_can( 'refund', $store ) ) {
					fls_back( 'רק בעלי החנות מבטלים חידוש.', 'error' );
				}
				$sub = FL_Units::cancel_renewal( $store->id, $uid );
				do_action( 'fls_renewal_cancelled', $store, $sub );
				fls_back( 'החידוש בוטל. המנוי פעיל עד ' . fls_date( $sub->renews_at ) . ', והיחידות שנשארו זמינות עד תום תוקפן. אין החזר על החודש ששולם.' );
				break;

			case 'plan_change':
				$store = fls_current_store();
				if ( ! fls_can( 'refund', $store ) ) {
					fls_back( 'רק בעלי החנות משנים מסלול.', 'error' );
				}
				$plan = fls_post( 'target_plan' );
				if ( ! isset( FL_Units::PLANS[ $plan ] ) || 'monthly' !== FL_Units::PLANS[ $plan ]['kind'] ) {
					fls_back( 'בחרו מסלול חודשי.', 'error' );
				}
				FL_Requests::create( $store->id, 'plan_change', array( 'target_plan' => $plan ), $uid );
				fls_notify_ops( 'בקשה לשינוי מסלול', $store->name . ' → ' . FL_Units::PLANS[ $plan ]['label'], home_url( '/accounts/' . (int) $store->id . '/' ) );
				fls_back( 'הבקשה התקבלה. השינוי ייכנס לתוקף בחיוב הבא.' );
				break;

			case 'settings_profile':
				$name  = sanitize_text_field( fls_post( 'display_name' ) );
				$email = sanitize_email( fls_post( 'email' ) );
				$user  = wp_get_current_user();
				$data  = array( 'ID' => $uid );
				if ( $name ) {
					$data['display_name'] = $name;
				}
				if ( $email && strtolower( $email ) !== strtolower( $user->user_email ) ) {
					if ( ! wp_check_password( (string) wp_unslash( $_POST['current_password'] ?? '' ), $user->user_pass, $uid ) ) {
						fls_back( 'כדי לשנות אימייל צריך את הסיסמה הנוכחית.', 'error' );
					}
					if ( ! is_email( $email ) || email_exists( $email ) ) {
						fls_back( 'האימייל לא תקין או כבר בשימוש.', 'error' );
					}
					$data['user_email'] = $email;
				}
				wp_update_user( $data );
				update_user_meta( $uid, 'fls_phone', sanitize_text_field( fls_post( 'phone' ) ) );
				fls_back( 'הפרופיל נשמר.' );
				break;

			case 'settings_store':
				$store = fls_current_store();
				if ( ! fls_can( 'store_settings', $store ) ) {
					fls_back( 'רק בעלי החנות משנים את הגדרות החנות.', 'error' );
				}
				$notify = sanitize_email( fls_post( 'notify_email' ) );
				if ( $notify && ! is_email( $notify ) ) {
					fls_back( 'כתובת הנמען לא תקינה.', 'error' );
				}
				FL_Stores::update( $store->id, array( 'notify_email' => $notify, 'site_url' => esc_url_raw( fls_post( 'site_url' ) ) ) );
				fls_back( 'הגדרות החנות נשמרו.' );
				break;

			case 'logout':
				wp_logout();
				wp_safe_redirect( home_url( '/' ) );
				exit;
		}

		/* ---------- צוות ---------- */
		if ( 0 === strpos( $action, 'ops_' ) && ! current_user_can( 'fl_production' ) && ! in_array( $action, array( 'ops_store_create', 'ops_store_step' ), true ) ) {
			fls_not_found();
		}
		switch ( $action ) {
			case 'ops_new':
				$sid = fls_post( 'store_id', true );
				if ( ! FL_Stores::get( $sid ) ) {
					fls_back( 'בחרו חנות.', 'error' );
				}
				$src = ! empty( $_FILES['source']['name'] ) ? fls_store_upload( $_FILES['source'], $sid ) : '';
				$id  = FL_Works::create( $sid, fls_post( 'title' ), $uid, 'ops:' . fls_post( 'form_key' ), array( 'sku' => fls_post( 'sku' ), 'source_file' => $src, 'style_name' => FL_Stores::get( $sid )->style_name ) );
				fls_back( 'העבודה נפתחה ויחידה שוריינה.', 'ok', home_url( '/ops/work/' . $id . '/' ) );
				break;

			case 'ops_release':
				$w   = FL_Works::get( fls_post( 'work_id', true ) );
				$res = fls_store_upload( $_FILES['result'] ?? array(), $w->store_id );
				$src = ! empty( $_FILES['source']['name'] ) ? fls_store_upload( $_FILES['source'], $w->store_id ) : '';
				$out = FL_Works::release_version( $w->id, fls_post( 'expected_version', true ), $res, $uid, array_filter( array( 'source_file' => $src, 'note' => fls_post( 'note' ) ) ) );
				if ( ! $out['created'] ) {
					fls_back( 'הגרסה כבר שוחררה מהטופס הזה. לא נשלח שוב.', 'info' );
				}
				$w = FL_Works::get( $w->id );
				if ( fls_notify_version( $w ) ) {
					FL_Works::confirm_delivery( $w->id );
					fls_back( 'גרסה ' . $out['version'] . ' שוחררה והחנות קיבלה מייל.' );
				}
				fls_back( 'גרסה ' . $out['version'] . ' שוחררה, אבל המייל לחנות לא נשלח. אחרי שמוודאים מסירה בערוץ אחר, מסמנים ״המסירה אושרה״.', 'error' );
				break;

			case 'ops_confirm':
				FL_Works::confirm_delivery( fls_post( 'work_id', true ) );
				FL_Audit::log( 'work', fls_post( 'work_id', true ), 'delivery_confirmed_manually', array() );
				fls_back( 'המסירה סומנה כמאושרת. ספירת יום 14 תחול.' );
				break;

			case 'ops_fail':
				$cause = in_array( fls_post( 'cause' ), array( 'frameluma', 'source', 'other' ), true ) ? fls_post( 'cause' ) : 'other';
				FL_Works::fail( fls_post( 'work_id', true ), $uid, $cause, fls_post( 'note' ) );
				fls_back( 'frameluma' === $cause ? 'העבודה נסגרה ככשל. השריון שוחרר והחנות קיבלה יחידת זיכוי.' : 'העבודה נסגרה ככשל והשריון שוחרר.' );
				break;

			case 'ops_resolve':
				FL_Works::resolve_exception( fls_post( 'work_id', true ), $uid, fls_post( 'note' ) );
				fls_back( 'העבודה חזרה להרצה, בלי לספור הרצת תיקון.' );
				break;

			case 'ops_request':
				if ( ! current_user_can( 'fl_ops' ) ) {
					fls_not_found();
				}
				FL_Requests::handle( fls_post( 'request_id', true ), 'approve' === fls_post( 'decision' ), $uid, fls_post( 'note' ) );
				fls_back( 'הבקשה טופלה.' );
				break;

			case 'ops_grant':
				if ( ! current_user_can( 'fl_ops' ) ) {
					fls_not_found();
				}
				$sid  = fls_post( 'store_id', true );
				$kind = in_array( fls_post( 'kind' ), array( 'trial', 'once', 'monthly', 'credit' ), true ) ? fls_post( 'kind' ) : 'trial';
				FL_Units::grant( $sid, $kind, fls_post( 'units', true ), 'manual:' . fls_post( 'form_key' ), array( 'unit_price' => (int) round( (float) fls_post( 'unit_price' ) * 100 ), 'actor' => $uid, 'note' => fls_post( 'note' ) ) );
				fls_back( 'היחידות נוספו לחנות.' );
				break;

			case 'ops_store_step':
				if ( ! current_user_can( 'fl_ops' ) && ! current_user_can( 'fl_sales' ) ) {
					fls_not_found();
				}
				$sid    = fls_post( 'store_id', true );
				$fields = array();
				if ( isset( FL_Stores::STEPS[ fls_post( 'onboard_step' ) ] ) ) {
					$fields['onboard_step'] = fls_post( 'onboard_step' );
				}
				// סגנון: רק צוות הפקה. הרשאת מכירות אינה מעניקה גישת הפקה.
				if ( current_user_can( 'fl_production' ) ) {
					if ( in_array( fls_post( 'style_status' ), array( 'none', 'submitted', 'proposed', 'approved' ), true ) ) {
						$fields['style_status'] = fls_post( 'style_status' );
					}
					if ( '' !== fls_post( 'style_name' ) ) {
						$fields['style_name'] = sanitize_text_field( fls_post( 'style_name' ) );
					}
				}
				FL_Stores::update( $sid, $fields );
				if ( '' !== fls_post( 'note' ) ) {
					FL_Audit::log( 'store', $sid, 'note', array( 'note' => fls_post( 'note' ) ) );
				}
				fls_back( 'התיק עודכן.' );
				break;

			case 'ops_store_create':
				if ( ! current_user_can( 'fl_ops' ) && ! current_user_can( 'fl_sales' ) ) {
					fls_not_found();
				}
				$sid   = FL_Stores::create( fls_post( 'name' ), 0, array( 'site_url' => fls_post( 'site_url' ) ) );
				$email = sanitize_email( fls_post( 'owner_email' ) );
				$msg   = 'החנות נפתחה.';
				if ( $email ) {
					$inv = FL_Stores::invite( $sid, $email, 'owner', $uid );
					$msg = fls_notify_invite( FL_Stores::get( $sid ), $email, 'owner', $inv['token'] ) ? 'החנות נפתחה והזמנת בעלים נשלחה.' : 'החנות נפתחה. מייל ההזמנה לא נשלח.';
				}
				if ( fls_post( 'lead_id', true ) ) {
					FL_Leads::update( fls_post( 'lead_id', true ), array( 'store_id' => $sid, 'status' => 'won' ), $uid );
				}
				fls_back( $msg, 'ok', home_url( '/accounts/' . $sid . '/' ) );
				break;

			case 'lead_update':
				if ( ! current_user_can( 'fl_sales' ) && ! current_user_can( 'fl_ops' ) ) {
					fls_not_found();
				}
				FL_Leads::update(
					fls_post( 'lead_id', true ),
					array(
						'status'      => fls_post( 'status' ),
						'owner_id'    => fls_post( 'owner_id', true ),
						'follow_note' => fls_post( 'follow_note' ),
					),
					$uid
				);
				fls_back( 'הפנייה עודכנה.' );
				break;
		}
	} catch ( FL_Error $e ) {
		fls_back( $e->getMessage(), 'STALE_VERSION' === $e->fl_code ? 'info' : 'error' );
	}
}

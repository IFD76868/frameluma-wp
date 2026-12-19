<?php
/**
 * קבצים פרטיים: מקורות ותוצאות של חנויות. לא בתיקיית ההעלאות הציבורית.
 *
 * מיקום: הקבוע FLS_PRIVATE_DIR ב-wp-config, ואם אין, תיקייה מחוץ לשורש האתר
 * (למשל private_html בקלאודווייז), ואם גם זה לא אפשרי, תיקייה עם שם אקראי בתוך uploads עם חסימת גישה.
 * הגשה רק דרך /studio/file/... אחרי בדיקת הרשאה.
 *
 * @package frameluma-studio
 */

/** @return string נתיב התיקייה הפרטית (נוצרת לפי הצורך). */
function fls_private_dir() {
	if ( defined( 'FLS_PRIVATE_DIR' ) ) {
		$dir = FLS_PRIVATE_DIR;
	} else {
		$dir = get_option( 'fls_private_dir' );
		if ( ! $dir ) {
			$parent = dirname( untrailingslashit( ABSPATH ) );
			$cands  = array( $parent . '/private_html/frameluma', $parent . '/frameluma-private' );
			foreach ( $cands as $c ) {
				if ( is_dir( dirname( $c ) ) && wp_is_writable( dirname( $c ) ) ) {
					$dir = $c;
					break;
				}
			}
			if ( ! $dir ) {
				$up  = wp_upload_dir();
				$dir = $up['basedir'] . '/frameluma-private-' . wp_generate_password( 12, false );
			}
			update_option( 'fls_private_dir', $dir, false );
		}
	}
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
		file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore
		file_put_contents( $dir . '/index.php', "<?php // Silence.\n" ); // phpcs:ignore
	}
	return untrailingslashit( $dir );
}

/**
 * שמירת קובץ שהועלה בתיקייה הפרטית. JPEG / PNG / WebP עד 25MB.
 *
 * @param array $file רשומה מ-$_FILES.
 * @param int   $store_id חנות.
 * @return string נתיב יחסי לשמירה במסד.
 * @throws FL_Error קובץ לא תקין.
 */
function fls_store_upload( $file, $store_id ) {
	if ( empty( $file ) || ! isset( $file['error'] ) || UPLOAD_ERR_NO_FILE === $file['error'] ) {
		throw new FL_Error( 'FILE_REQUIRED', 'צריך לבחור קובץ.' );
	}
	if ( UPLOAD_ERR_OK !== $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
		throw new FL_Error( 'UPLOAD_FAILED', 'ההעלאה נכשלה. נסו שוב.' );
	}
	if ( $file['size'] > 25 * MB_IN_BYTES ) {
		throw new FL_Error( 'FILE_TOO_LARGE', 'הקובץ גדול מ־25MB.' );
	}
	$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ) );
	if ( empty( $check['ext'] ) || ! @getimagesize( $file['tmp_name'] ) ) { // phpcs:ignore
		throw new FL_Error( 'FILE_TYPE', 'אפשר להעלות JPEG, PNG או WebP.' );
	}
	$rel = 'store-' . (int) $store_id . '/' . gmdate( 'Y/m' ) . '/' . wp_generate_password( 20, false ) . '.' . $check['ext'];
	$abs = fls_private_dir() . '/' . $rel;
	wp_mkdir_p( dirname( $abs ) );
	if ( ! move_uploaded_file( $file['tmp_name'], $abs ) ) {
		throw new FL_Error( 'UPLOAD_FAILED', 'לא הצלחנו לשמור את הקובץ.' );
	}
	return $rel;
}

/** @return string|null נתיב מלא לקובץ יחסי, רק בתוך התיקייה הפרטית. */
function fls_private_path( $rel ) {
	if ( ! $rel || false !== strpos( $rel, '..' ) ) {
		return null;
	}
	$abs = fls_private_dir() . '/' . ltrim( $rel, '/' );
	return is_file( $abs ) ? $abs : null;
}

/** כתובת להצגת קובץ של גרסה. $side: src|res. */
function fls_file_url( $work_id, $version, $side, $download = false ) {
	return home_url( '/studio/file/' . (int) $work_id . '/' . (int) $version . '/' . $side . '/' ) . ( $download ? '?download=1' : '' );
}

/**
 * הגשת קובץ אחרי בדיקת הרשאה: חבר חנות (צפייה) או צוות הפקה. הורדה: רק אחרי אישור / ויתור / סגירה, או צוות.
 */
function fls_serve_file( $work_id, $version, $side ) {
	$w = FL_Works::get( $work_id );
	if ( ! $w || ! is_user_logged_in() ) {
		fls_not_found();
	}
	$staff  = current_user_can( 'fl_production' );
	$member = FL_Stores::membership( $w->store_id, get_current_user_id() );
	if ( ! $staff && ! $member ) {
		fls_not_found();
	}
	$v = FL_Works::version( $work_id, $version );
	$rel = $v ? ( 'src' === $side ? $v->source_file : $v->result_file ) : ( 'src' === $side && 0 === (int) $version ? $w->source_file : '' );
	$abs = fls_private_path( $rel );
	if ( ! $abs ) {
		fls_not_found();
	}
	$download = ! empty( $_GET['download'] );
	if ( $download && 'res' === $side && ! $staff && ! FL_Works::can_download( $w ) ) {
		fls_not_found();
	}
	$type = wp_check_filetype( $abs );
	nocache_headers();
	header( 'Content-Type: ' . ( $type['type'] ? $type['type'] : 'application/octet-stream' ) );
	header( 'Content-Length: ' . filesize( $abs ) );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Robots-Tag: noindex' );
	if ( $download ) {
		$name = sanitize_file_name( $w->title . '-v' . (int) $version . '.' . $type['ext'] );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		FL_Audit::log( 'work', $work_id, 'downloaded', array( 'version' => (int) $version ) );
	}
	readfile( $abs ); // phpcs:ignore
	exit;
}

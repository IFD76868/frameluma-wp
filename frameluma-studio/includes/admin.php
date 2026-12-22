<?php
/**
 * הגדרות בממשק הניהול: נמעני הצוות, גרסת תנאים, ובדיקת מצב.
 *
 * @package frameluma-studio
 */

add_action(
	'admin_menu',
	function () {
		add_options_page( 'FrameLuma Studio', 'FrameLuma Studio', 'manage_options', 'frameluma-studio', 'fls_settings_page' );
	}
);

add_action(
	'admin_init',
	function () {
		foreach ( array( 'fls_sales_email', 'fls_ops_email', 'fls_terms_version' ) as $k ) {
			register_setting( 'fls', $k, array( 'sanitize_callback' => 'sanitize_text_field' ) );
		}
		register_setting(
			'fls',
			'fls_studio_mode',
			array(
				'sanitize_callback' => function ( $v ) {
					return 'legacy' === $v ? 'legacy' : 'pilot';
				},
			)
		);
		register_setting(
			'fls',
			'fls_pilot_url',
			array(
				'sanitize_callback' => function ( $v ) {
					$v = esc_url_raw( trim( (string) $v ), array( 'https' ) );
					return $v ? untrailingslashit( $v ) : '';
				},
			)
		);
		register_setting(
			'fls',
			'fls_signup_open',
			array(
				'sanitize_callback' => function ( $v ) {
					return $v ? '1' : '';
				},
			)
		);
	}
);

/** עמוד ההגדרות. */
function fls_settings_page() {
	$cron = get_option( 'fls_last_cron' );
	?>
	<div class="wrap" dir="rtl">
		<h1>FrameLuma Studio</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'fls' ); ?>
			<h2>השקה</h2>
			<table class="form-table">
				<tr><th>מצב האתר</th><td>
					<label><input type="radio" name="fls_studio_mode" value="pilot" <?php checked( fls_pilot_mode() ); ?> <?php disabled( defined( 'FLS_STUDIO_MODE' ) ); ?>> מערכת: האתר מוביל רק למערכת. הסטודיו של וורדפרס, העגלה והקופה כבויים. טפסים, לידים, לוח הפניות ומרכז הידע נשארים.</label><br>
					<label><input type="radio" name="fls_studio_mode" value="legacy" <?php checked( ! fls_pilot_mode() ); ?> <?php disabled( defined( 'FLS_STUDIO_MODE' ) ); ?>> ישן: הסטודיו של וורדפרס ועגלת WooCommerce, כמו בגרסה 0.1.0.</label>
					<?php if ( defined( 'FLS_STUDIO_MODE' ) ) : ?><p class="description">נקבע ב-wp-config (FLS_STUDIO_MODE).</p><?php endif; ?>
				</td></tr>
				<tr><th><label for="fls_pilot_url">כתובת המערכת</label></th><td><input class="regular-text" dir="ltr" id="fls_pilot_url" name="fls_pilot_url" placeholder="https://pilot.frameluma.com" value="<?php echo esc_attr( get_option( 'fls_pilot_url', '' ) ); ?>" <?php disabled( defined( 'FLS_PILOT_URL' ) ); ?>><p class="description">ריק = <?php echo esc_html( 'https://pilot.frameluma.com' ); ?>. כרגע: <code><?php echo esc_html( fls_pilot_url() ); ?></code></p></td></tr>
				<tr><th>הרשמה עצמית במערכת</th><td>
					<label><input type="checkbox" name="fls_signup_open" value="1" <?php checked( fls_signup_open() ); ?> <?php disabled( defined( 'FLS_SIGNUP_OPEN' ) ); ?>> פתוחה לציבור</label>
					<p class="description">לסמן רק אחרי שההרשמה במערכת נפתחה (SIGNUP_OPEN=1, PayPlus ומייל מוגדרים). כל עוד לא מסומן, "להתחיל בחינם" וכפתורי החבילות מובילים לבדיקת ההתאמה (ליד), והכניסה מובילה ל-<code>/pilot/login</code>. כשמסומן, הם מובילים ל-<code>/pilot/start</code>.</p>
				</td></tr>
			</table>
			<h2>צוות</h2>
			<table class="form-table">
				<tr><th><label for="fls_sales_email">מיילים ללוח הפניות (נריה)</label></th><td><input class="regular-text" id="fls_sales_email" name="fls_sales_email" value="<?php echo esc_attr( get_option( 'fls_sales_email' ) ); ?>"><p class="description">כמה כתובות מופרדות בפסיק.</p></td></tr>
				<tr><th><label for="fls_ops_email">מיילים לתפעול (עירית)</label></th><td><input class="regular-text" id="fls_ops_email" name="fls_ops_email" value="<?php echo esc_attr( get_option( 'fls_ops_email' ) ); ?>"></td></tr>
				<tr><th><label for="fls_terms_version">גרסת תנאי רכישה</label></th><td><input id="fls_terms_version" name="fls_terms_version" value="<?php echo esc_attr( get_option( 'fls_terms_version', '0.1' ) ); ?>"><p class="description">נשמרת בכל הזמנה ובכל הקצאה. לעדכן כשמשנים את עמוד התנאים.</p></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<h2>מצב</h2>
		<ul>
			<li>תיקייה פרטית לקבצים: <code><?php echo esc_html( fls_private_dir() ); ?></code> <?php echo 0 === strpos( fls_private_dir(), untrailingslashit( ABSPATH ) ) ? '<strong>· בתוך שורש האתר. מומלץ להגדיר FLS_PRIVATE_DIR מחוץ לו ב-wp-config.</strong>' : '· מחוץ לשורש האתר.'; ?></li>
			<li>ריצת תזמון אחרונה: <?php echo $cron ? esc_html( $cron['at'] . ' UTC · ' . wp_json_encode( $cron['result'] ) ) : 'עוד לא רץ'; ?></li>
			<li>WooCommerce: <?php echo class_exists( 'WooCommerce' ) ? 'פעיל' : 'לא פעיל'; ?> · מנויים: <?php echo function_exists( 'wcs_get_subscriptions_for_order' ) ? 'WooCommerce Subscriptions פעיל' : 'אין תוסף מנויים. חידוש חודשי נרשם ידנית בתיק החנות.'; ?></li>
			<li>מק״טים נדרשים: <?php echo esc_html( implode( ', ', array_keys( FL_Units::PLANS ) ) ); ?></li>
			<li>תפקידי צוות: fl_ops (תפעול), fl_production (הפקה), fl_sales (מכירות). מגדירים בעמוד המשתמש.</li>
		</ul>
		<p><?php if ( ! fls_pilot_mode() ) : ?><a href="<?php echo esc_url( home_url( '/ops/' ) ); ?>">ללוח ההפקות</a> · <?php endif; ?><a href="<?php echo esc_url( home_url( '/accounts/' ) ); ?>">ללוח הפניות</a></p>
	</div>
	<?php
}

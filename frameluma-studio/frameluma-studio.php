<?php
/**
 * Plugin Name: FrameLuma Studio
 * Description: הסטודיו של FrameLuma: חנויות, צוות, יתרת יחידות, עבודות ואישורים, שערי כניסה, לוח הפקות ולוח פניות. גרסת פיילוט: הכול בוורדפרס, הצוות משחרר גרסאות ידנית.
 * Version: 0.2.0
 * Requires PHP: 7.4
 * Requires at least: 6.4
 * Author: IF Digital Pros
 * Text Domain: frameluma-studio
 *
 * @package frameluma-studio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FLS_VERSION', '0.2.0' );
define( 'FLS_DB_VERSION', '1' );
define( 'FLS_DIR', plugin_dir_path( __FILE__ ) );
define( 'FLS_URL', plugin_dir_url( __FILE__ ) );

require_once FLS_DIR . 'includes/class-fl-clock.php';
require_once FLS_DIR . 'includes/class-fl-error.php';
require_once FLS_DIR . 'includes/schema.php';
require_once FLS_DIR . 'includes/class-fl-db.php';
require_once FLS_DIR . 'includes/class-fl-audit.php';
require_once FLS_DIR . 'includes/class-fl-units.php';
require_once FLS_DIR . 'includes/class-fl-stores.php';
require_once FLS_DIR . 'includes/class-fl-works.php';
require_once FLS_DIR . 'includes/class-fl-leads.php';
require_once FLS_DIR . 'includes/class-fl-requests.php';
require_once FLS_DIR . 'includes/access.php';
require_once FLS_DIR . 'includes/files.php';
require_once FLS_DIR . 'includes/notify.php';
require_once FLS_DIR . 'includes/router.php';
require_once FLS_DIR . 'includes/auth.php';
require_once FLS_DIR . 'includes/actions.php';
require_once FLS_DIR . 'includes/content.php';
require_once FLS_DIR . 'includes/forms.php';
require_once FLS_DIR . 'includes/launch.php';
require_once FLS_DIR . 'includes/woo.php';
require_once FLS_DIR . 'includes/cron.php';
require_once FLS_DIR . 'includes/admin.php';

register_activation_hook( __FILE__, 'fls_activate' );
register_deactivation_hook( __FILE__, 'fls_deactivate' );

/**
 * הפעלה: טבלאות, תפקידים, נתיבים ותזמון יומי.
 */
function fls_activate() {
	fls_install_schema();
	fls_install_roles();
	fls_register_content_types();
	fls_register_routes();
	flush_rewrite_rules();
	fls_private_dir();
	if ( ! wp_next_scheduled( 'fls_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'fls_daily' );
	}
}

/** כיבוי: עוצר את התזמון. הנתונים נשארים. */
function fls_deactivate() {
	wp_clear_scheduled_hook( 'fls_daily' );
	flush_rewrite_rules();
}

add_action(
	'plugins_loaded',
	function () {
		if ( get_option( 'fls_db_version' ) !== FLS_DB_VERSION ) {
			fls_install_schema();
		}
	}
);

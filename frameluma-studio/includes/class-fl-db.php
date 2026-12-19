<?php
/**
 * עזרי מסד נתונים: שמות טבלאות ועסקה.
 *
 * @package frameluma-studio
 */

/** עזרי מסד. */
class FL_DB {
	/**
	 * @param string $name שם קצר, למשל works.
	 * @return string
	 */
	public static function t( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'fl_' . $name;
	}

	/**
	 * מריץ פונקציה בתוך עסקה. חריגה מבטלת הכול.
	 *
	 * @param callable $fn פונקציה.
	 * @return mixed
	 * @throws Throwable מעביר הלאה כל חריגה אחרי ביטול.
	 */
	public static function tx( $fn ) {
		global $wpdb;
		// עסקה בתוך עסקה רצה כחלק מהחיצונית (ב-MySQL פתיחה חוזרת מבצעת COMMIT שקט).
		if ( self::$depth > 0 ) {
			return $fn();
		}
		self::$depth++;
		$wpdb->query( 'START TRANSACTION' );
		try {
			$out = $fn();
			$wpdb->query( 'COMMIT' );
			return $out;
		} catch ( Throwable $e ) {
			$wpdb->query( 'ROLLBACK' );
			throw $e;
		} finally {
			self::$depth--;
		}
	}

	/** @var int עומק עסקה. */
	private static $depth = 0;

	/**
	 * הכנסה שמתעלמת מכפילות במפתח ייחודי. מחזירה מזהה חדש, או 0 אם השורה כבר קיימת.
	 *
	 * @param string $table טבלה מלאה.
	 * @param array  $row עמודות.
	 * @return int
	 */
	public static function insert_ignore( $table, $row ) {
		global $wpdb;
		$cols   = array_keys( $row );
		$places = array();
		$vals   = array();
		foreach ( $row as $v ) {
			if ( null === $v ) {
				$places[] = 'NULL';
				continue;
			}
			$places[] = is_int( $v ) ? '%d' : '%s';
			$vals[]   = $v;
		}
		$sql = "INSERT IGNORE INTO {$table} (" . implode( ',', $cols ) . ') VALUES (' . implode( ',', $places ) . ')';
		$wpdb->query( $vals ? $wpdb->prepare( $sql, $vals ) : $sql ); // phpcs:ignore
		return $wpdb->rows_affected > 0 ? (int) $wpdb->insert_id : 0;
	}
}

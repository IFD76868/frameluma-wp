<?php
/**
 * שעון אחד לכל הלוגיקה (UTC), כדי שאפשר יהיה לבדוק מועדים.
 *
 * @package frameluma-studio
 */

/** שעון. */
class FL_Clock {
	/** @var int|null זמן קבוע לבדיקות. */
	public static $fixed = null;

	/** @return int חותמת זמן נוכחית. */
	public static function now() {
		return null === self::$fixed ? time() : self::$fixed;
	}

	/**
	 * @param int|null $ts חותמת זמן.
	 * @return string תאריך MySQL ב-UTC.
	 */
	public static function mysql( $ts = null ) {
		return gmdate( 'Y-m-d H:i:s', null === $ts ? self::now() : $ts );
	}

	/**
	 * @param string $mysql תאריך MySQL ב-UTC.
	 * @return int
	 */
	public static function ts( $mysql ) {
		return $mysql ? (int) strtotime( $mysql . ' UTC' ) : 0;
	}
}

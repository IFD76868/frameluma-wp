<?php
/**
 * שגיאה עסקית עם קוד יציב והודעה למשתמש בעברית.
 *
 * @package frameluma-studio
 */

/** שגיאה עסקית. */
class FL_Error extends Exception {
	/** @var string קוד יציב, למשל STALE_VERSION. */
	public $fl_code;

	/**
	 * @param string $code קוד.
	 * @param string $message הודעה למשתמש.
	 */
	public function __construct( $code, $message ) {
		parent::__construct( $message );
		$this->fl_code = $code;
	}
}

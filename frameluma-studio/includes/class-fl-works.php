<?php
/**
 * עבודות (תוצר אחד לכל עבודה בפיילוט), גרסאות והחלטות.
 *
 * מצבים:
 *   queued    שוריינה יחידה, ממתין להפקה (בפיילוט: הצוות משחרר גרסה ידנית)
 *   ready     גרסה נמסרה, ממתינה להחלטת החנות
 *   fixing    התבקש תיקון, ממתין להרצה
 *   exception בקשת תיקון שלישית או חריג אחר, אצל הצוות
 *   approved / waived / closed_no_reply   סופי, היחידה נוצלה, ההורדה פתוחה
 *   failed    סופי, השריון שוחרר (ובאחריות FrameLuma גם זיכוי)
 *
 * @package frameluma-studio
 */

/** עבודות. */
class FL_Works {
	const MAX_FIX_RUNS  = 2;
	const FINAL_USED    = array( 'approved', 'waived', 'closed_no_reply' );
	const OPEN_STATUSES = array( 'queued', 'ready', 'fixing', 'exception' );

	/** @return string[] תוויות מצב. */
	public static function status_labels() {
		return array(
			'queued'          => 'בהפקה',
			'ready'           => 'ממתינה לאישור',
			'fixing'          => 'בתיקון',
			'exception'       => 'בבדיקת הצוות',
			'approved'        => 'אושרה',
			'waived'          => 'התקבלה כפי שהיא',
			'closed_no_reply' => 'נסגרה ללא מענה',
			'failed'          => 'לא הופקה',
		);
	}

	/** @return string */
	public static function status_label( $s ) {
		$l = self::status_labels();
		return $l[ $s ] ?? $s;
	}

	/** @return object|null */
	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'works' ) . ' WHERE id=%d', $id ) );
	}

	/** @return object|null נעילה בתוך עסקה. */
	private static function lock( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'works' ) . ' WHERE id=%d FOR UPDATE', $id ) );
	}

	/** @return array גרסאות, מהחדשה. */
	public static function versions( $work_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'versions' ) . ' WHERE work_id=%d ORDER BY version DESC', $work_id ) );
	}

	/** @return object|null */
	public static function version( $work_id, $version ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'versions' ) . ' WHERE work_id=%d AND version=%d', $work_id, $version ) );
	}

	/** @return array החלטות, מהחדשה. */
	public static function decisions( $work_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . FL_DB::t( 'decisions' ) . ' WHERE work_id=%d ORDER BY id DESC', $work_id ) );
	}

	/**
	 * הפקה חדשה: עבודה ושריון יחידה באותה עסקה. אין יתרה → אין עבודה ואין שריון.
	 * אידמפוטנטי לפי $idem (שליחה חוזרת של אותו טופס מחזירה את אותה עבודה).
	 *
	 * @return int מזהה עבודה.
	 * @throws FL_Error אין יתרה או נתונים חסרים.
	 */
	public static function create( $store_id, $title, $actor, $idem, $args = array() ) {
		global $wpdb;
		$title = trim( (string) $title );
		if ( '' === $title ) {
			throw new FL_Error( 'TITLE_REQUIRED', 'צריך שם דגם.' );
		}
		return FL_DB::tx(
			function () use ( $wpdb, $store_id, $title, $actor, $idem, $args ) {
				$now = FL_Clock::mysql();
				$id  = FL_DB::insert_ignore(
					FL_DB::t( 'works' ),
					array(
						'store_id'      => (int) $store_id,
						'title'         => mb_substr( $title, 0, 190 ),
						'sku'           => mb_substr( (string) ( $args['sku'] ?? '' ), 0, 80 ),
						'status'        => 'queued',
						'style_name'    => (string) ( $args['style_name'] ?? '' ),
						'brief_version' => (int) ( $args['brief_version'] ?? 1 ),
						'source_file'   => (string) ( $args['source_file'] ?? '' ),
						'idem_key'      => 'work:' . $idem,
						'created_by'    => (int) $actor,
						'created_at'    => $now,
						'updated_at'    => $now,
					)
				);
				if ( ! $id ) {
					return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . FL_DB::t( 'works' ) . ' WHERE idem_key=%s', 'work:' . $idem ) );
				}
				$grant = FL_Units::reserve( $store_id, $id, $actor );
				$wpdb->update( FL_DB::t( 'works' ), array( 'grant_id' => $grant ), array( 'id' => $id ) );
				FL_Audit::log( 'work', $id, 'created', array( 'store' => (int) $store_id, 'grant' => $grant ), $actor );
				return $id;
			}
		);
	}

	/**
	 * הצוות משחרר גרסה. $expected_version = הגרסה שהטופס ראה; שליחה כפולה לא יוצרת גרסה נוספת.
	 *
	 * @return array{version:int, created:bool}
	 * @throws FL_Error מצב לא מתאים.
	 */
	public static function release_version( $work_id, $expected_version, $result_file, $actor, $args = array() ) {
		global $wpdb;
		return FL_DB::tx(
			function () use ( $wpdb, $work_id, $expected_version, $result_file, $actor, $args ) {
				$w = self::lock( $work_id );
				if ( ! $w ) {
					throw new FL_Error( 'NOT_FOUND', 'העבודה לא נמצאה.' );
				}
				if ( (int) $w->current_version !== (int) $expected_version ) {
					// כבר שוחררה גרסה מהטופס הזה: לא שולחים שוב.
					return array( 'version' => (int) $w->current_version, 'created' => false );
				}
				if ( ! in_array( $w->status, array( 'queued', 'fixing', 'exception' ), true ) ) {
					throw new FL_Error( 'BAD_STATE', 'אפשר לשחרר גרסה רק לעבודה בהפקה, בתיקון או בחריג.' );
				}
				if ( '' === (string) $result_file ) {
					throw new FL_Error( 'FILE_REQUIRED', 'צריך קובץ תוצאה.' );
				}
				$v   = (int) $w->current_version + 1;
				$now = FL_Clock::mysql();
				$wpdb->insert(
					FL_DB::t( 'versions' ),
					array(
						'work_id'     => (int) $work_id,
						'version'     => $v,
						'source_file' => (string) ( $args['source_file'] ?? $w->source_file ),
						'result_file' => (string) $result_file,
						'note'        => (string) ( $args['note'] ?? '' ),
						'created_by'  => (int) $actor,
						'created_at'  => $now,
					)
				);
				$wpdb->update(
					FL_DB::t( 'works' ),
					array(
						'status'             => 'ready',
						'current_version'    => $v,
						'delivered_at'       => $now,
						'delivery_confirmed' => 0,
						'reminders_sent'     => 0,
						'exception_reason'   => '',
						'updated_at'         => $now,
					),
					array( 'id' => (int) $work_id )
				);
				self::decide( $work_id, $actor, $v, 'release', '', (string) ( $args['note'] ?? '' ) );
				FL_Audit::log( 'work', $work_id, 'version_released', array( 'version' => $v ), $actor );
				return array( 'version' => $v, 'created' => true );
			}
		);
	}

	/** סימון שהמסירה נמסרה בערוץ אחד לפחות (מייל נשלח בהצלחה, או אישור ידני של הצוות). */
	public static function confirm_delivery( $work_id ) {
		global $wpdb;
		$wpdb->update( FL_DB::t( 'works' ), array( 'delivery_confirmed' => 1 ), array( 'id' => (int) $work_id ) );
	}

	/**
	 * @throws FL_Error גרסה ישנה או מצב לא מתאים.
	 */
	private static function guard_decision( $w, $target_version, $allowed = array( 'ready' ) ) {
		if ( ! $w ) {
			throw new FL_Error( 'NOT_FOUND', 'העבודה לא נמצאה.' );
		}
		if ( (int) $target_version !== (int) $w->current_version ) {
			throw new FL_Error( 'STALE_VERSION', 'יש גרסה חדשה יותר של התמונה. רעננו את העמוד ובדקו אותה לפני שמחליטים.' );
		}
		if ( ! in_array( $w->status, $allowed, true ) ) {
			throw new FL_Error( 'BAD_STATE', 'כבר התקבלה החלטה על הגרסה הזו.' );
		}
	}

	/** אישור: החלטה וניצול יחידה באותה עסקה. */
	public static function approve( $work_id, $user_id, $target_version ) {
		return self::finalize( $work_id, $user_id, $target_version, 'approve', 'approved', array( 'ready' ) );
	}

	/** ויתור על תיקון נוסף: התוצאה מתקבלת כפי שהיא, והיחידה מנוצלת פעם אחת. */
	public static function waive( $work_id, $user_id, $target_version ) {
		return self::finalize( $work_id, $user_id, $target_version, 'waive', 'waived', array( 'ready', 'exception' ) );
	}

	/** @throws FL_Error ראו guard_decision. */
	private static function finalize( $work_id, $user_id, $target_version, $decision, $status, $allowed ) {
		global $wpdb;
		return FL_DB::tx(
			function () use ( $wpdb, $work_id, $user_id, $target_version, $decision, $status, $allowed ) {
				$w = self::lock( $work_id );
				if ( $w && $w->status === $status && (int) $target_version === (int) $w->current_version ) {
					return false; // לחיצה כפולה: כבר בוצע.
				}
				self::guard_decision( $w, $target_version, $allowed );
				FL_Units::consume( $work_id, $user_id, $decision );
				$wpdb->update( FL_DB::t( 'works' ), array( 'status' => $status, 'updated_at' => FL_Clock::mysql() ), array( 'id' => (int) $work_id ) );
				self::decide( $work_id, $user_id, $target_version, $decision );
				FL_Audit::log( 'work', $work_id, $decision, array( 'version' => (int) $target_version ), $user_id );
				return true;
			}
		);
	}

	/**
	 * בקשת תיקון: סוג (פגם / העדפה) והערה חובה. עד שתי הרצות; השלישית עוברת לחריג בלי ריצה ובלי חיוב.
	 *
	 * @return string המצב החדש: fixing או exception.
	 * @throws FL_Error נתונים חסרים או גרסה ישנה.
	 */
	public static function request_fix( $work_id, $user_id, $target_version, $fix_type, $note ) {
		global $wpdb;
		$note = trim( (string) $note );
		if ( ! in_array( $fix_type, array( 'defect', 'preference' ), true ) ) {
			throw new FL_Error( 'FIX_TYPE', 'בחרו אם זה פגם או העדפה.' );
		}
		if ( '' === $note ) {
			throw new FL_Error( 'NOTE_REQUIRED', 'כתבו מה לתקן.' );
		}
		return FL_DB::tx(
			function () use ( $wpdb, $work_id, $user_id, $target_version, $fix_type, $note ) {
				$w = self::lock( $work_id );
				if ( $w && in_array( $w->status, array( 'fixing', 'exception' ), true ) && (int) $target_version === (int) $w->current_version ) {
					return $w->status; // שליחה כפולה של אותה בקשה.
				}
				self::guard_decision( $w, $target_version );
				$now = FL_Clock::mysql();
				self::decide( $work_id, $user_id, $target_version, 'fix', $fix_type, $note );
				if ( (int) $w->fix_runs >= self::MAX_FIX_RUNS ) {
					$wpdb->update( FL_DB::t( 'works' ), array( 'status' => 'exception', 'exception_reason' => 'third_fix', 'updated_at' => $now ), array( 'id' => (int) $work_id ) );
					FL_Audit::log( 'work', $work_id, 'exception', array( 'reason' => 'third_fix' ), $user_id );
					return 'exception';
				}
				$wpdb->update( FL_DB::t( 'works' ), array( 'status' => 'fixing', 'fix_runs' => (int) $w->fix_runs + 1, 'updated_at' => $now ), array( 'id' => (int) $work_id ) );
				FL_Audit::log( 'work', $work_id, 'fix_requested', array( 'version' => (int) $target_version, 'type' => $fix_type ), $user_id );
				return 'fixing';
			}
		);
	}

	/**
	 * כשל סופי. השריון משתחרר; אם האחריות של FrameLuma, החנות מקבלת יחידת זיכוי.
	 *
	 * @param string $cause frameluma|source|other.
	 * @throws FL_Error עבודה סגורה.
	 */
	public static function fail( $work_id, $actor, $cause, $note ) {
		global $wpdb;
		return FL_DB::tx(
			function () use ( $wpdb, $work_id, $actor, $cause, $note ) {
				$w = self::lock( $work_id );
				if ( ! $w ) {
					throw new FL_Error( 'NOT_FOUND', 'העבודה לא נמצאה.' );
				}
				if ( 'failed' === $w->status ) {
					return false;
				}
				if ( ! in_array( $w->status, self::OPEN_STATUSES, true ) ) {
					throw new FL_Error( 'BAD_STATE', 'העבודה כבר סגורה.' );
				}
				if ( '' === trim( (string) $note ) ) {
					throw new FL_Error( 'NOTE_REQUIRED', 'צריך הערת טיפול.' );
				}
				FL_Units::release( $work_id, $actor, 'כשל סופי' );
				if ( 'frameluma' === $cause ) {
					FL_Units::credit_for_failure( $work_id, $actor );
				}
				$wpdb->update( FL_DB::t( 'works' ), array( 'status' => 'failed', 'exception_reason' => $cause, 'updated_at' => FL_Clock::mysql() ), array( 'id' => (int) $work_id ) );
				self::decide( $work_id, $actor, (int) $w->current_version, 'fail', $cause, $note );
				FL_Audit::log( 'work', $work_id, 'failed', array( 'cause' => $cause ), $actor );
				return true;
			}
		);
	}

	/** הצוות מחזיר חריג להרצה, בלי לספור הרצת תיקון ובלי חיוב. */
	public static function resolve_exception( $work_id, $actor, $note ) {
		global $wpdb;
		$w = self::get( $work_id );
		if ( ! $w || 'exception' !== $w->status ) {
			throw new FL_Error( 'BAD_STATE', 'העבודה אינה בחריג.' );
		}
		$wpdb->update( FL_DB::t( 'works' ), array( 'status' => 'fixing', 'updated_at' => FL_Clock::mysql() ), array( 'id' => (int) $work_id ) );
		self::decide( $work_id, $actor, (int) $w->current_version, 'resolve', '', $note );
		FL_Audit::log( 'work', $work_id, 'exception_resolved', array(), $actor );
	}

	/** רישום החלטה. */
	private static function decide( $work_id, $user_id, $version, $decision, $fix_type = '', $note = '' ) {
		global $wpdb;
		$wpdb->insert(
			FL_DB::t( 'decisions' ),
			array(
				'work_id'    => (int) $work_id,
				'user_id'    => (int) $user_id,
				'version'    => (int) $version,
				'decision'   => $decision,
				'fix_type'   => $fix_type,
				'note'       => $note,
				'created_at' => FL_Clock::mysql(),
			)
		);
	}

	/**
	 * תזכורות ביום 3 וביום 10 וסגירה ביום 14, רק אם המסירה אושרה בערוץ אחד לפחות.
	 *
	 * @param callable|null $remind נקרא עם (work, מספר תזכורת). מחזיר true אם נשלחה.
	 * @return array{reminded:int, closed:int, unconfirmed:int}
	 */
	public static function run_reminders( $remind = null ) {
		global $wpdb;
		$out  = array( 'reminded' => 0, 'closed' => 0, 'unconfirmed' => 0 );
		$rows = $wpdb->get_results( "SELECT * FROM " . FL_DB::t( 'works' ) . " WHERE status='ready' AND delivered_at IS NOT NULL" );
		$now  = FL_Clock::now();
		foreach ( $rows as $w ) {
			$age = $now - FL_Clock::ts( $w->delivered_at );
			if ( $age >= 14 * DAY_IN_SECONDS ) {
				if ( ! (int) $w->delivery_confirmed || (int) $w->reminders_sent < 2 ) {
					$out['unconfirmed']++;
					continue; // לא סוגרים בלי מסירה ותזכורת אחרונה. מופיע בלוח ההפקות.
				}
				$done = FL_DB::tx(
					function () use ( $wpdb, $w ) {
						$cur = self::lock( $w->id );
						if ( 'ready' !== $cur->status ) {
							return false;
						}
						FL_Units::consume( $w->id, 0, 'סגירה ביום 14' );
						$wpdb->update( FL_DB::t( 'works' ), array( 'status' => 'closed_no_reply', 'updated_at' => FL_Clock::mysql() ), array( 'id' => (int) $w->id ) );
						self::decide( $w->id, 0, (int) $w->current_version, 'auto_close' );
						FL_Audit::log( 'work', $w->id, 'closed_no_reply', array( 'version' => (int) $w->current_version ), 0 );
						return true;
					}
				);
				$out['closed'] += $done ? 1 : 0;
				continue;
			}
			$due = $age >= 10 * DAY_IN_SECONDS ? 2 : ( $age >= 3 * DAY_IN_SECONDS ? 1 : 0 );
			if ( $due > (int) $w->reminders_sent ) {
				$sent = $remind ? (bool) call_user_func( $remind, $w, $due ) : true;
				if ( $sent ) {
					$wpdb->update( FL_DB::t( 'works' ), array( 'reminders_sent' => $due ), array( 'id' => (int) $w->id ) );
					$out['reminded']++;
				}
			}
		}
		return $out;
	}

	/**
	 * רשימת עבודות עם סינון.
	 *
	 * @param array $f store_id, status (מחרוזת או מערך), q, from, to, limit, offset.
	 * @return array{rows: array, total: int}
	 */
	public static function query( $f ) {
		global $wpdb;
		$where = array( '1=1' );
		$args  = array();
		if ( ! empty( $f['store_id'] ) ) {
			$where[] = 'store_id=%d';
			$args[]  = (int) $f['store_id'];
		}
		if ( ! empty( $f['status'] ) ) {
			$st      = (array) $f['status'];
			$where[] = 'status IN (' . implode( ',', array_fill( 0, count( $st ), '%s' ) ) . ')';
			$args    = array_merge( $args, $st );
		}
		if ( ! empty( $f['q'] ) ) {
			$like    = '%' . $wpdb->esc_like( $f['q'] ) . '%';
			$where[] = '(title LIKE %s OR sku LIKE %s)';
			$args[]  = $like;
			$args[]  = $like;
		}
		if ( ! empty( $f['from'] ) ) {
			$where[] = 'created_at >= %s';
			$args[]  = $f['from'] . ' 00:00:00';
		}
		if ( ! empty( $f['to'] ) ) {
			$where[] = 'created_at <= %s';
			$args[]  = $f['to'] . ' 23:59:59';
		}
		$w      = implode( ' AND ', $where );
		$limit  = (int) ( $f['limit'] ?? 30 );
		$offset = (int) ( $f['offset'] ?? 0 );
		$sql    = 'SELECT * FROM ' . FL_DB::t( 'works' ) . " WHERE $w ORDER BY updated_at DESC, id DESC LIMIT $limit OFFSET $offset";
		$csql   = 'SELECT COUNT(*) FROM ' . FL_DB::t( 'works' ) . " WHERE $w";
		return array(
			'rows'  => $args ? $wpdb->get_results( $wpdb->prepare( $sql, $args ) ) : $wpdb->get_results( $sql ), // phpcs:ignore
			'total' => (int) ( $args ? $wpdb->get_var( $wpdb->prepare( $csql, $args ) ) : $wpdb->get_var( $csql ) ), // phpcs:ignore
		);
	}

	/** @return bool אפשר להוריד את הגרסה הנוכחית. */
	public static function can_download( $w ) {
		return $w && in_array( $w->status, self::FINAL_USED, true );
	}
}

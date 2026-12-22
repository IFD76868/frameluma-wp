<?php
/**
 * תוכן ציבורי: מאמרים (/articles/{slug}), מדריכים (/guides/{slug}), נושאים, ומרכז הידע (קוד קצר fl_learn).
 *
 * @package frameluma-studio
 */

/** סוגי תוכן. */
function fls_register_content_types() {
	register_post_type(
		'fl_article',
		array(
			'label'        => 'מאמרים',
			'labels'       => array( 'singular_name' => 'מאמר', 'add_new_item' => 'מאמר חדש' ),
			'public'       => true,
			'show_in_rest' => true,
			'menu_icon'    => 'dashicons-media-text',
			'supports'     => array( 'title', 'editor', 'excerpt', 'author', 'thumbnail', 'revisions', 'custom-fields' ),
			'rewrite'      => array( 'slug' => 'articles', 'with_front' => false ),
			'has_archive'  => false,
		)
	);
	register_post_type(
		'fl_guide',
		array(
			'label'        => 'מדריכים',
			'labels'       => array( 'singular_name' => 'מדריך', 'add_new_item' => 'מדריך חדש' ),
			'public'       => true,
			'show_in_rest' => true,
			'menu_icon'    => 'dashicons-list-view',
			'supports'     => array( 'title', 'editor', 'excerpt', 'author', 'thumbnail', 'revisions', 'custom-fields' ),
			'rewrite'      => array( 'slug' => 'guides', 'with_front' => false ),
			'has_archive'  => false,
		)
	);
	register_taxonomy(
		'fl_topic',
		array( 'fl_article', 'fl_guide' ),
		array(
			'label'             => 'נושאים',
			'public'            => true,
			'show_in_rest'      => true,
			'hierarchical'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'topics' ),
		)
	);
	foreach ( array( 'fl_next_url', 'fl_next_label' ) as $k ) {
		register_post_meta( 'fl_article', $k, array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => 'sanitize_text_field' ) );
	}
}
add_action( 'init', 'fls_register_content_types' );

/** מרכז הידע: חיפוש, סוג ונושא בכתובת; עימוד בפרמטר pg. */
add_shortcode(
	'fl_learn',
	function () {
		$q     = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) );
		$type  = in_array( $_GET['type'] ?? '', array( 'fl_article', 'fl_guide' ), true ) ? $_GET['type'] : '';
		$topic = sanitize_title( wp_unslash( $_GET['topic'] ?? '' ) );
		$page  = max( 1, (int) ( $_GET['pg'] ?? 1 ) );
		$args  = array(
			'post_type'      => $type ? array( $type ) : array( 'fl_article', 'fl_guide' ),
			'post_status'    => 'publish',
			'posts_per_page' => 12,
			'paged'          => $page,
		);
		if ( $q ) {
			$args['s'] = $q;
		}
		if ( $topic ) {
			$args['tax_query'] = array( array( 'taxonomy' => 'fl_topic', 'field' => 'slug', 'terms' => $topic ) ); // phpcs:ignore
		}
		$query  = new WP_Query( $args );
		$topics = get_terms( array( 'taxonomy' => 'fl_topic', 'hide_empty' => true ) );
		$base   = get_permalink();
		$any    = $q || $type || $topic;
		ob_start();
		?>
		<form class="fl-learn__form" method="get" action="<?php echo esc_url( $base ); ?>" role="search" data-fl-cta="LEARN-01" data-fl-event="learn_search">
			<label>חיפוש<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>"></label>
			<label>סוג<select name="type"><option value="">הכול</option><option value="fl_article" <?php selected( $type, 'fl_article' ); ?>>מאמרים</option><option value="fl_guide" <?php selected( $type, 'fl_guide' ); ?>>מדריכים</option></select></label>
			<?php if ( $topics && ! is_wp_error( $topics ) ) : ?>
				<label>נושא<select name="topic"><option value="">הכול</option><?php foreach ( $topics as $t ) : ?><option value="<?php echo esc_attr( $t->slug ); ?>" <?php selected( $topic, $t->slug ); ?>><?php echo esc_html( $t->name ); ?></option><?php endforeach; ?></select></label>
			<?php endif; ?>
			<button type="submit">חיפוש</button>
			<?php if ( $any ) : ?><a class="fl-learn__reset" href="<?php echo esc_url( $base ); ?>" data-fl-cta="LEARN-03">איפוס</a><?php endif; ?>
		</form>
		<p role="status"><?php echo (int) $query->found_posts; ?> תכנים</p>
		<?php if ( $query->have_posts() ) : ?>
			<ul class="fl-learn__list">
				<?php
				while ( $query->have_posts() ) :
					$query->the_post();
					?>
					<li class="fl-learn__item"><a href="<?php the_permalink(); ?>" data-fl-cta="LEARN-04" data-fl-event="learn_content_open">
						<span class="fl-learn__type"><?php echo 'fl_guide' === get_post_type() ? 'מדריך' : 'מאמר'; ?></span>
						<span class="fl-learn__title"><?php the_title(); ?></span>
						<span><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></span>
					</a></li>
				<?php endwhile; ?>
			</ul>
			<?php if ( $query->max_num_pages > 1 ) : ?>
				<nav class="fl-learn__pager" aria-label="עמודים">
					<?php for ( $i = 1; $i <= $query->max_num_pages; $i++ ) : ?>
						<?php if ( $i === $page ) : ?><span aria-current="page"><?php echo (int) $i; ?></span><?php else : ?><a href="<?php echo esc_url( add_query_arg( array_filter( array( 'q' => $q, 'type' => $type, 'topic' => $topic, 'pg' => $i > 1 ? $i : null ) ), $base ) ); ?>"><?php echo (int) $i; ?></a><?php endif; ?>
					<?php endfor; ?>
				</nav>
			<?php endif; ?>
		<?php else : ?>
			<p><?php echo $any ? 'לא נמצאו תכנים לסינון הזה.' : 'התכנים בדרך.'; ?> <?php if ( $any ) : ?><a href="<?php echo esc_url( $base ); ?>">לכל התכנים</a><?php endif; ?></p>
		<?php endif; ?>
		<?php
		wp_reset_postdata();
		return ob_get_clean();
	}
);

/** מדריך: עוגנים יציבים לכל שלב (h2), טבלת שלבים בראש, ופעולת סיום לפי תפקיד. */
add_filter(
	'the_content',
	function ( $html ) {
		if ( ! is_singular( 'fl_guide' ) || ! in_the_loop() || ! is_main_query() ) {
			return $html;
		}
		$toc  = array();
		$used = array();
		$html = preg_replace_callback(
			'#<h2([^>]*)>(.*?)</h2>#su',
			function ( $m ) use ( &$toc, &$used ) {
				$text = trim( wp_strip_all_tags( $m[2] ) );
				if ( preg_match( '/\sid="([^"]+)"/', $m[1], $idm ) ) {
					$id = $idm[1];
				} else {
					$id = preg_replace( '/[^\p{L}\p{N}]+/u', '-', mb_strtolower( $text ) );
					$id = trim( $id, '-' );
					$id = $id ? $id : 'step';
					$base = $id;
					$n    = 2;
					while ( isset( $used[ $id ] ) ) {
						$id = $base . '-' . $n++;
					}
					$m[1] .= ' id="' . esc_attr( $id ) . '"';
				}
				$used[ $id ] = true;
				$toc[]       = array( $id, $text );
				return '<h2' . $m[1] . '>' . $m[2] . '</h2>';
			},
			$html
		);
		$out = '';
		if ( count( $toc ) > 1 ) {
			$out .= '<nav class="fl-toc" aria-label="שלבי המדריך"><strong>שלבים</strong><ol>';
			foreach ( $toc as $t ) {
				$out .= '<li><a href="#' . esc_attr( $t[0] ) . '" data-fl-cta="GUIDE-01" data-fl-event="guide_step_jump">' . esc_html( $t[1] ) . '</a></li>';
			}
			$out .= '</ol></nav>';
		}
		$out .= $html;

		// GUIDE-02: אורח לטופס, מאשר לסטודיו, מפיק מורשה בשירות עצמי להפקה.
		$store = ( is_user_logged_in() && ! fls_pilot_mode() ) ? fls_current_store() : null;
		if ( fls_pilot_mode() && fls_signup_open() ) {
			$cta = array( fls_start_url(), 'להתחיל בחינם' );
		} elseif ( $store && fls_can( 'produce', $store ) && fls_self_service_open( $store ) ) {
			$cta = array( '/studio/new/', 'להפקה חדשה' );
		} elseif ( $store ) {
			$cta = array( '/studio/', 'לסטודיו' );
		} else {
			$cta = array( '/#fit', 'בדיקת התאמה' );
		}
		$href = 0 === strpos( $cta[0], 'http' ) ? $cta[0] : home_url( $cta[0] );
		$out .= '<div class="fl-finish"><strong>סיימתם?</strong> <a href="' . esc_url( $href ) . '" data-fl-cta="GUIDE-02">' . esc_html( $cta[1] ) . ' ←</a></div>';
		return $out;
	},
	20
);

/** מאמר: יעד המשך (מדריך או פרויקט), ואם אין, חזרה למרכז הידע. */
add_filter(
	'the_content',
	function ( $html ) {
		if ( ! is_singular( 'fl_article' ) || ! in_the_loop() || ! is_main_query() ) {
			return $html;
		}
		$url   = get_post_meta( get_the_ID(), 'fl_next_url', true );
		$label = get_post_meta( get_the_ID(), 'fl_next_label', true );
		if ( ! $url ) {
			$url   = '/learn/';
			$label = 'לכל התכנים במרכז הידע';
		}
		return $html . '<div class="fl-next"><strong>המשך:</strong> <a href="' . esc_url( home_url( $url ) ) . '" data-fl-cta="ARTICLE-02" data-fl-event="content_next_click">' . esc_html( $label ? $label : 'להמשך' ) . ' ←</a></div>';
	},
	20
);

/** בכותרת: ״כניסה לסטודיו״ הופך ל״הסטודיו שלי״ למשתמש מחובר. */
add_filter(
	'render_block_core/navigation-link',
	function ( $html, $block ) {
		if ( ! fls_pilot_mode() && is_user_logged_in() && isset( $block['attrs']['url'] ) && '/studio/login/' === $block['attrs']['url'] ) {
			$dest = fls_default_destination( get_current_user_id() );
			$html = str_replace( array( 'href="/studio/login/"', '>כניסה לסטודיו<' ), array( 'href="' . esc_url( $dest ) . '"', '>הסטודיו שלי<' ), $html );
			$html = preg_replace( '#href="[^"]*/studio/login/"#', 'href="' . esc_url( $dest ) . '"', $html );
		}
		return $html;
	},
	10,
	2
);

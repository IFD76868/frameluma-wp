<?php
/**
 * FrameLuma theme functions.
 *
 * @package frameluma
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FRAMELUMA_VERSION', '0.5.0' );

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'woocommerce' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/css/frameluma.css' );
		remove_theme_support( 'core-block-patterns' );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'frameluma', get_theme_file_uri( 'assets/css/frameluma.css' ), array(), FRAMELUMA_VERSION );
		wp_enqueue_script( 'frameluma', get_theme_file_uri( 'assets/js/frameluma.js' ), array(), FRAMELUMA_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
);

add_action(
	'init',
	function () {
		register_block_pattern_category( 'frameluma', array( 'label' => 'FrameLuma' ) );

		register_block_style(
			'core/button',
			array(
				'name'  => 'fl-outline',
				'label' => 'מסגרת (משני)',
			)
		);
		register_block_style(
			'core/group',
			array(
				'name'  => 'fl-dark',
				'label' => 'רקע שחור',
			)
		);
		register_block_style(
			'core/group',
			array(
				'name'  => 'fl-card',
				'label' => 'כרטיס עם קו',
			)
		);
	}
);

/**
 * WooCommerce מוסיף אוטומטית אייקון חשבון לכותרת. אצלנו יש "כניסה" למערכת, אז מסירים אותו.
 */
add_filter(
	'hooked_block_types',
	function ( $hooked, $position, $anchor, $context ) {
		return array_values( array_diff( $hooked, array( 'woocommerce/customer-account', 'woocommerce/mini-cart' ) ) );
	},
	20,
	4
);

/**
 * כפתורי החבילות: /?fl_start=FL-ONCE-20 (וגם הקישור הישן /?fl_add=).
 * העגלה של WooCommerce לא בשימוש: התשלום והיתרה נמצאים במערכת (pilot.frameluma.com).
 * התוסף FrameLuma Studio מפנה להרשמה במערכת, או לבדיקת ההתאמה כל עוד ההרשמה סגורה.
 * אם התוסף כבוי, נופלים לבדיקת ההתאמה.
 */
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['fl_start'] ) && empty( $_GET['fl_add'] ) ) {
			return;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );

		// מצב "ישן" בתוסף (הסטודיו של וורדפרס ועגלת WooCommerce): הוספה לעגלה לפי מק״ט, כמו בגרסה 0.4.0.
		$legacy_cart = ! empty( $_GET['fl_add'] ) && function_exists( 'fls_pilot_mode' ) && ! fls_pilot_mode() && function_exists( 'WC' );
		if ( ! $legacy_cart ) {
			wp_safe_redirect( home_url( '/#fit' ) );
			exit;
		}

		// טעינה מוקדמת של הדפדפן (prefetch/prerender) לא מוסיפה לעגלה.
		$purpose = sanitize_text_field( wp_unslash( $_SERVER['HTTP_SEC_PURPOSE'] ?? ( $_SERVER['HTTP_PURPOSE'] ?? '' ) ) );
		if ( false !== stripos( (string) $purpose, 'prefetch' ) ) {
			status_header( 204 );
			exit;
		}

		$sku        = sanitize_text_field( wp_unslash( $_GET['fl_add'] ) );
		$product_id = wc_get_product_id_by_sku( $sku );
		$product    = $product_id ? wc_get_product( $product_id ) : null;

		// חבילה שאינה למכירה לא נכנסת לעגלה.
		if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() || ! WC()->cart ) {
			wp_safe_redirect( home_url( '/packages/' ) );
			exit;
		}

		// לחיצה חוזרת או רענון לא מכפילים: חבילה שכבר בעגלה נשארת ביחידה אחת.
		$in_cart = false;
		foreach ( WC()->cart->get_cart() as $key => $item ) {
			if ( (int) $item['product_id'] === (int) $product_id || (int) $item['variation_id'] === (int) $product_id ) {
				$in_cart = true;
				if ( (int) $item['quantity'] !== 1 ) {
					WC()->cart->set_quantity( $key, 1 );
				}
			}
		}
		if ( ! $in_cart ) {
			WC()->cart->add_to_cart( $product_id, 1 );
		}

		wp_safe_redirect( wc_get_cart_url() );
		exit;
	},
	20
);

/* ------------------------------------------------------------------
 * השוואת מקור ותוצאה: סימון אחיד לכל העמודים.
 * ------------------------------------------------------------------ */

/**
 * שלושת הזוגות המאושרים של סאקורה. מזהה וגרסה זהים בשני הצדדים.
 *
 * @return array
 */
function frameluma_sakura_pairs() {
	$img = get_theme_file_uri( 'assets/img/' );
	return array(
		array(
			'id'      => 'tojiro-165',
			'version' => '1',
			'name'    => '01 · נקירי טוג׳ירו · 165 מ״מ',
			'src'     => $img . 'sakura-tojiro-165-source.webp',
			'res'     => $img . 'sakura-tojiro-165-result.webp',
		),
		array(
			'id'      => 'hitohira-160',
			'version' => '1',
			'name'    => '02 · נקירי היטוהירה · 160 מ״מ',
			'src'     => $img . 'sakura-hitohira-160-source.webp',
			'res'     => $img . 'sakura-hitohira-160-result.webp',
		),
		array(
			'id'      => 'tojiro-gai-165',
			'version' => '1',
			'name'    => '03 · נקירי טוג׳ירו GAI · 165 מ״מ',
			'src'     => $img . 'sakura-tojiro-gai-165-source.webp',
			'res'     => $img . 'sakura-tojiro-gai-165-result.webp',
		),
	);
}

/**
 * רכיב השוואה. $pair: id, version, name, src (אפשר ריק), res.
 *
 * @param array $pair זוג.
 * @param array $args caption (bool), zoom (bool).
 * @return string
 */
function frameluma_compare_markup( $pair, $args = array() ) {
	$args = wp_parse_args( $args, array( 'caption' => true, 'zoom' => true ) );
	$src  = isset( $pair['src'] ) ? (string) $pair['src'] : '';
	$name = isset( $pair['name'] ) ? (string) $pair['name'] : '';
	ob_start();
	?>
	<div class="fl-compare<?php echo $src ? '' : ' is-result-only'; ?>" data-fl-model="<?php echo esc_attr( $pair['id'] ?? '' ); ?>" data-fl-version="<?php echo esc_attr( $pair['version'] ?? '' ); ?>">
		<div class="fl-compare__viewport">
			<div class="fl-compare__zoom">
				<img data-fl-res src="<?php echo esc_url( $pair['res'] ); ?>" alt="<?php echo esc_attr( $name . ' · תוצאה' ); ?>" loading="lazy" decoding="async">
				<img data-fl-src <?php echo $src ? 'src="' . esc_url( $src ) . '"' : ''; ?> alt="<?php echo esc_attr( $src ? $name . ' · מקור' : '' ); ?>" loading="lazy" decoding="async">
			</div>
			<span class="fl-compare__label fl-compare__label--src">מקור</span>
			<span class="fl-compare__label fl-compare__label--res">תוצאה</span>
			<span class="fl-compare__label fl-compare__label--only">תוצאה בלבד · המקור לא זמין</span>
			<input class="fl-compare__range" type="range" min="0" max="100" step="1" value="50" aria-label="ידית השוואה: ימינה מקור, שמאלה תוצאה">
			<span class="fl-compare__line" aria-hidden="true"></span>
		</div>
		<div class="fl-compare__tools">
			<?php if ( $args['caption'] ) : ?>
				<p class="fl-compare__caption"><?php echo esc_html( $name ); ?></p>
			<?php endif; ?>
			<button type="button" data-fl-show="src" aria-pressed="false">מקור</button>
			<button type="button" data-fl-show="both" aria-pressed="true">השוואה</button>
			<button type="button" data-fl-show="res" aria-pressed="false">תוצאה</button>
			<?php if ( $args['zoom'] ) : ?>
				<button type="button" data-fl-zoom aria-pressed="false">הגדלה</button>
			<?php endif; ?>
		</div>
	</div>
	<?php
	return trim( ob_get_clean() );
}

/**
 * גלריית דגמים: כל הדגמים יחד, ובחירה פותחת השוואה בחלון.
 *
 * @param array  $pairs זוגות.
 * @param string $label כותרת החלון לקוראי מסך.
 * @return string
 */
function frameluma_gallery_markup( $pairs, $label = 'השוואת מקור ותוצאה' ) {
	if ( empty( $pairs ) ) {
		return '';
	}
	ob_start();
	?>
	<div class="fl-gallery">
		<div class="fl-gallery__grid">
			<?php foreach ( $pairs as $p ) : ?>
				<button type="button" class="fl-gallery__item" data-fl-cta="PROJECT-01" data-fl-event="sample_open"
					data-id="<?php echo esc_attr( $p['id'] ); ?>" data-version="<?php echo esc_attr( $p['version'] ); ?>"
					data-name="<?php echo esc_attr( $p['name'] ); ?>" data-res="<?php echo esc_url( $p['res'] ); ?>"
					data-src="<?php echo esc_url( $p['src'] ?? '' ); ?>" aria-haspopup="dialog">
					<img src="<?php echo esc_url( $p['res'] ); ?>" alt="<?php echo esc_attr( $p['name'] ); ?>" loading="lazy" decoding="async">
					<span><?php echo esc_html( $p['name'] ); ?> · השוואה</span>
				</button>
			<?php endforeach; ?>
		</div>
		<dialog class="fl-lightbox" aria-label="<?php echo esc_attr( $label ); ?>">
			<div class="fl-lightbox__bar">
				<button type="button" data-fl-lb-prev aria-label="הדגם הקודם">→</button>
				<span class="fl-lightbox__count" aria-live="polite"></span>
				<button type="button" data-fl-lb-next aria-label="הדגם הבא">←</button>
				<button type="button" data-fl-lb-close aria-label="סגירה וחזרה לדגם">✕</button>
			</div>
			<?php echo frameluma_compare_markup( $pairs[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</dialog>
	</div>
	<?php
	return trim( ob_get_clean() );
}

/** סוג עמוד ל-dataLayer (page_type), לפי הנתיב. */
add_action(
	'wp_body_open',
	function () {
		$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ), '/' );
		$map  = array(
			''             => 'HOME',
			'how-it-works' => 'HOW',
			'work'         => 'WORK',
			'learn'        => 'LEARN',
			'about'        => 'ABOUT',
			'contact'      => 'CONTACT',
			'packages'     => 'PACK',
		);
		$type = $map[ $path ] ?? ( 0 === strpos( $path, 'work/' ) ? 'PROJECT' : ( 0 === strpos( $path, 'articles/' ) ? 'ARTICLE' : ( 0 === strpos( $path, 'guides/' ) ? 'GUIDE' : '' ) ) );
		if ( $type ) {
			printf( '<script>document.body.setAttribute("data-fl-page",%s);</script>', wp_json_encode( $type ) );
		}
	}
);

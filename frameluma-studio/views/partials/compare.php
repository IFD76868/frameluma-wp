<?php
/** השוואת מקור ותוצאה של גרסה. @var object $w, object|null $v */
if ( ! $v ) {
	echo '<div class="fls-empty">עדיין אין גרסה. נעדכן במייל כשתהיה מוכנה.</div>';
	return;
}
$fls_pair = array(
	'id'      => 'work-' . (int) $w->id,
	'version' => (string) (int) $v->version,
	'name'    => $w->title . ' · גרסה ' . (int) $v->version,
	'src'     => $v->source_file ? fls_file_url( $w->id, $v->version, 'src' ) : '',
	'res'     => fls_file_url( $w->id, $v->version, 'res' ),
);
if ( function_exists( 'frameluma_compare_markup' ) ) {
	echo frameluma_compare_markup( $fls_pair ); // phpcs:ignore
} else {
	echo '<div class="fls-pair"><figure><img src="' . esc_url( $fls_pair['src'] ) . '" alt="מקור"><figcaption>מקור</figcaption></figure><figure><img src="' . esc_url( $fls_pair['res'] ) . '" alt="תוצאה"><figcaption>תוצאה</figcaption></figure></div>';
}

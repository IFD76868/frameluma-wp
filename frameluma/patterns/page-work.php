<?php
/**
 * Title: עמוד · עבודות
 * Slug: frameluma/page-work
 * Categories: frameluma
 * Description: לעמוד /work (תבנית 'עמוד בלי כותרת'). רק פרויקטים עם אישור פרסום. כרטיס: שם חנות, משימת צילום, סדרה. כדי להוסיף פרויקט: לשכפל את הכרטיס.
 */
$fl_img = get_theme_file_uri( 'assets/img/' );
?>
<!-- wp:group {"tagName":"section","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|40"}}},"layout":{"type":"constrained","contentSize":"1280px"}} -->
<section class="wp-block-group" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--40)"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">עבודות.</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size">כל פרויקט הוא סדרה: כמה דגמים של אותה חנות, בשפת צילום אחת.</p>
<!-- /wp:paragraph --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","style":{"spacing":{"padding":{"bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"1280px"}} -->
<section class="wp-block-group" style="padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:group {"className":"is-style-fl-card fl-work-card","layout":{"type":"default"}} -->
<div class="wp-block-group is-style-fl-card fl-work-card"><!-- wp:html -->
<a class="fl-work-card__link" href="/work/sakura/" data-fl-cta="WORK-01">
	<span class="fl-work-card__imgs">
		<img src="<?php echo esc_url( $fl_img . 'sakura-tojiro-165-result.webp' ); ?>" alt="" loading="lazy">
		<img src="<?php echo esc_url( $fl_img . 'sakura-hitohira-160-result.webp' ); ?>" alt="" loading="lazy">
		<img src="<?php echo esc_url( $fl_img . 'sakura-tojiro-gai-165-result.webp' ); ?>" alt="" loading="lazy">
	</span>
	<span class="fl-work-card__store">סאקורה</span>
	<span class="fl-work-card__title">שלוש סכינים, שפת צילום אחת.</span>
	<span class="fl-work-card__brief">משימת הצילום: אחידות על רקע גרפיט עם עומק · שלושה דגמי נקירי</span>
	<span class="fl-work-card__cta">ראו את הסדרה ←</span>
</a>
<!-- /wp:html --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","className":"is-style-fl-dark","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained","contentSize":"1280px"}} -->
<section class="wp-block-group is-style-fl-dark" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)"><!-- wp:heading -->
<h2 class="wp-block-heading">בואו נראה את הקטלוג שלכם.</h2>
<!-- /wp:heading -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/#fit" data-fl-cta="WORK-02">בדיקת התאמה</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></section>
<!-- /wp:group -->

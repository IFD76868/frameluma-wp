<?php
/**
 * Title: בית · Hero
 * Slug: frameluma/home-hero
 * Categories: frameluma
 * Keywords: hero, home
 */
$fl_img = get_theme_file_uri( 'assets/img/' );
?>
<!-- wp:group {"tagName":"section","anchor":"top","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"1280px"}} -->
<section id="top" class="wp-block-group" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:columns {"verticalAlignment":"center","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60"}}}} -->
<div class="wp-block-columns are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"46%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:46%"><!-- wp:heading {"level":1,"fontSize":"huge"} -->
<h1 class="wp-block-heading has-huge-font-size">מצילום בנייד<br>לצילום סטודיו.</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size">סטודיו צילום דיגיטלי לחנויות אונליין. אנחנו יוצרים לכל דגם חדש תמונות בסגנון הצילום של החנות, עם תשומת לב לצבע, לחומר ולגימור.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"style":{"spacing":{"blockGap":"12px","margin":{"top":"var:preset|spacing|40"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--40)"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#pricing">בחרו חבילה</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-fl-outline"} -->
<div class="wp-block-button is-style-fl-outline"><a class="wp-block-button__link wp-element-button" href="#fit">בדיקת התאמה לחנות</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:paragraph -->
<p><a href="#categories">ראו לפני ואחרי ↓</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"54%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:54%"><!-- wp:columns {"isStackedOnMobile":false,"className":"fl-ba","style":{"spacing":{"blockGap":{"left":"12px"}}}} -->
<div class="wp-block-columns is-not-stacked-on-mobile fl-ba"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="<?php echo esc_url( $fl_img . 'sakura-tojiro-165-source.webp' ); ?>" alt="נקירי טוג׳ירו 165 מ״מ, התמונה כפי שהגיעה מהספק"/><figcaption class="wp-element-caption">לפני · מהספק</figcaption></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="<?php echo esc_url( $fl_img . 'sakura-tojiro-165-result.webp' ); ?>" alt="נקירי טוג׳ירו 165 מ״מ, אחרי עיבוד בשפת הצילום של סאקורה"/><figcaption class="wp-element-caption">אחרי · בשפת החנות</figcaption></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:paragraph {"textColor":"muted","fontSize":"small"} -->
<p class="has-muted-color has-text-color has-small-font-size">סאקורה · נקירי טוג׳ירו 165 מ״מ · אותו מוצר, אותה תמונת מקור</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->

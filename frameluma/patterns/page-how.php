<?php
/**
 * Title: עמוד · איך זה עובד
 * Slug: frameluma/page-how
 * Categories: frameluma
 * Description: לעמוד /how-it-works (תבנית 'עמוד בלי כותרת'). HOW-01 השוואה ותקריב, HOW-02 הכנת מקור, HOW-03 בדיקת התאמה, HOW-04 מחירים.
 */
$fl_pairs = frameluma_sakura_pairs();
?>
<!-- wp:group {"tagName":"section","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained","contentSize":"980px"}} -->
<section class="wp-block-group" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--50)"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">צילום מוצרים לחנות אונליין, בלי יום צילום.</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size">שולחים תמונת מקור של דגם חדש. מקבלים תמונת קטלוג בשפת הצילום של החנות, ומאשרים או מבקשים תיקון מתוך הסטודיו.</p>
<!-- /wp:paragraph --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","anchor":"steps","className":"is-style-fl-dark","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"1280px"}} -->
<section id="steps" class="wp-block-group is-style-fl-dark" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:heading -->
<h2 class="wp-block-heading">ארבעה שלבים.</h2>
<!-- /wp:heading -->

<!-- wp:columns {"style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}}} -->
<div class="wp-block-columns" style="margin-top:var(--wp--preset--spacing--40)"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"fl-step-num"} -->
<p class="fl-step-num">01</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">סגנון הקטלוג</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>מתחילים מתמונת ייחוס של החנות. מגדירים רקע, תאורה, זווית ומסגור, ובודקים על שלושה דגמים לפני שמתחילים.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"fl-step-num"} -->
<p class="fl-step-num">02</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">תמונת מקור</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>תמונה ברורה של הדגם, מוצר שלם ובלי ידיים. <a href="/guides/preparing-source-photos/" data-fl-cta="HOW-02">איך מכינים מקור</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"fl-step-num"} -->
<p class="fl-step-num">03</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">הפקה</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>המוצר נשמר כפי שצולם: קווי מתאר, חריטה, גוון וגימור. משתנים הרקע, המסגור, האור והצל.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"fl-step-num"} -->
<p class="fl-step-num">04</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">אישור בסטודיו</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>מאשרים ומורידים, או מבקשים תיקון. עד שתי הרצות תיקון לכל תמונה. יחידה מנוצלת רק באישור.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","anchor":"compare","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"1280px"}} -->
<section id="compare" class="wp-block-group" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:heading -->
<h2 class="wp-block-heading">מה משתנה ומה נשמר.</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>גררו את הידית, או בחרו מקור ותוצאה. בהגדלה רואים את אותה נקודה בשני הצדדים.</p>
<!-- /wp:paragraph -->

<!-- wp:html -->
<?php echo frameluma_gallery_markup( $fl_pairs, 'השוואת מקור ותוצאה' ); // phpcs:ignore ?>
<!-- /wp:html --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","className":"is-style-fl-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"},"margin":{"bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"1280px"}} -->
<section class="wp-block-group is-style-fl-card" style="margin-bottom:var(--wp--preset--spacing--60);padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)"><!-- wp:heading -->
<h2 class="wp-block-heading">רוצים לראות את זה על הקטלוג שלכם?</h2>
<!-- /wp:heading -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/#fit" data-fl-cta="HOW-03">בדיקת התאמה</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-fl-outline"} -->
<div class="wp-block-button is-style-fl-outline"><a class="wp-block-button__link wp-element-button" href="/packages/" data-fl-cta="HOW-04">מחירים</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></section>
<!-- /wp:group -->

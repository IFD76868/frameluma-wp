<?php
/**
 * Title: עמוד · פרויקט סאקורה
 * Slug: frameluma/page-project-sakura
 * Categories: frameluma
 * Description: לעמוד /work/sakura (עמוד בן של 'עבודות', תבנית 'עמוד בלי כותרת'). בריף, שלושת הדגמים יחד, השוואה בחלון עם תקריב ודפדוף בזוגות שלמים. ההדגמה ציבורית; פרסום דורש בחירת עורך.
 */
?>
<!-- wp:group {"tagName":"section","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|40"}}},"layout":{"type":"constrained","contentSize":"1280px"}} -->
<section class="wp-block-group" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--40)"><!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size"><a href="/work/" data-fl-cta="PROJECT-07">→ כל העבודות</a></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">סאקורה · שלוש סכינים, שפת צילום אחת.</h1>
<!-- /wp:heading -->

<!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"fl-step-num"} -->
<p class="fl-step-num">הבריף</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>גרפיט עם עומק. רקע גרפיט אחיד, אור מפתח מהצד וצל מגע רך, כדי שכל הסדרה תיראה צולמה באותו יום.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"fl-step-num"} -->
<p class="fl-step-num">מה נשמר</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>קווי המתאר של הלהב, החריטה, המעבר מהלהב לידית וגוון הידית. אין השלמה של חלק חסר ואין היפוך מראה.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","anchor":"models","className":"is-style-fl-dark","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"1280px"}} -->
<section id="models" class="wp-block-group is-style-fl-dark" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:heading -->
<h2 class="wp-block-heading">שלושת הדגמים יחד.</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>בחרו דגם: מקור ותוצאה עם ידית, ואז הגדלה לאותה חריטה. בחלון: חצים מזיזים את הידית, PageUp ו-PageDown מדפדפים, Esc סוגר.</p>
<!-- /wp:paragraph -->

<!-- wp:html -->
<?php echo frameluma_gallery_markup( frameluma_sakura_pairs(), 'סאקורה · השוואת מקור ותוצאה' ); // phpcs:ignore ?>
<!-- /wp:html --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"980px"}} -->
<section class="wp-block-group" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:heading -->
<h2 class="wp-block-heading">בואו נראה את הקטלוג שלכם.</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>שלחו קישור לחנות, ונחזור עם הצעה לשני דגמים שלכם בשפה של הקטלוג.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/#fit" data-fl-cta="PROJECT-06">בואו נראה את הקטלוג שלכם</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></section>
<!-- /wp:group -->

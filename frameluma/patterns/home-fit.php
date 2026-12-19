<?php
/**
 * Title: בית · בדיקת התאמה (טופס)
 * Slug: frameluma/home-fit
 * Categories: frameluma
 * Description: הטופס בא מתוסף frameluma-studio (קוד קצר fl_fit_form). שומר ליד אחד בלוח נריה.
 */
?>
<!-- wp:group {"tagName":"section","anchor":"fit","className":"is-style-fl-dark","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"1280px"}} -->
<section id="fit" class="wp-block-group is-style-fl-dark" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:columns {"style":{"spacing":{"blockGap":{"left":"16px"}}}} -->
<div class="wp-block-columns"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading -->
<h2 class="wp-block-heading">בואו נראה את הקטלוג שלכם.</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size">שלחו קישור לחנות וספרו לנו איך נוח לחזור אליכם.</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>אין צורך בחשבון כדי לשלוח בדיקה.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>הפנייה נשמרת אצלנו פעם אחת, ונחזור אליכם בדרך שבחרתם.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>הגדרת סגנון הקטלוג הראשון כלולה בחבילה.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"fl-fit","layout":{"type":"default"}} -->
<div class="wp-block-group fl-fit"><!-- wp:shortcode -->
[fl_fit_form]
<!-- /wp:shortcode --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->

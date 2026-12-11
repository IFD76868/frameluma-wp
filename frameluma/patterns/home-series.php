<?php
/**
 * Title: בית · סליידר סדרות (שלושה X, שפת צילום אחת)
 * Slug: frameluma/home-series
 * Categories: frameluma
 * Description: שקופית לכל חנות. כדי להוסיף שקופית: לשכפל קבוצת fl-slide ולהוסיף לשונית בבלוק ה-HTML.
 */
$fl_img = get_theme_file_uri( 'assets/img/' );
?>
<!-- wp:group {"tagName":"section","anchor":"series","className":"fl-slider is-style-fl-dark","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"1280px"}} -->
<section id="series" class="wp-block-group fl-slider is-style-fl-dark" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:html -->
<div class="fl-tabs" role="tablist" aria-label="סדרות לפי חנות"><button type="button" role="tab" aria-selected="true">סאקורה</button><button type="button" role="tab" aria-selected="false">קופי בלוק</button><button type="button" role="tab" aria-selected="false">Clearly</button></div>
<!-- /wp:html -->

<!-- wp:group {"className":"fl-slides","style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group fl-slides" style="margin-top:var(--wp--preset--spacing--40)"><!-- wp:group {"className":"fl-slide","layout":{"type":"default"}} -->
<div class="wp-block-group fl-slide"><!-- wp:heading -->
<h2 class="wp-block-heading">שלוש סכינים, שפת צילום אחת.</h2>
<!-- /wp:heading -->

<!-- wp:columns {"className":"fl-ba","style":{"spacing":{"blockGap":{"left":"16px"}}}} -->
<div class="wp-block-columns fl-ba"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="<?php echo esc_url( $fl_img . 'sakura-tojiro-165-result.webp' ); ?>" alt="נקירי טוג׳ירו 165 מ״מ"/><figcaption class="wp-element-caption">01 · נקירי טוג׳ירו · 165 מ״מ</figcaption></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="<?php echo esc_url( $fl_img . 'sakura-hitohira-160-result.webp' ); ?>" alt="נקירי היטוהירה 160 מ״מ"/><figcaption class="wp-element-caption">02 · נקירי היטוהירה · 160 מ״מ</figcaption></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="<?php echo esc_url( $fl_img . 'sakura-tojiro-gai-165-result.webp' ); ?>" alt="נקירי טוג׳ירו GAI 165 מ״מ"/><figcaption class="wp-element-caption">03 · נקירי טוג׳ירו GAI · 165 מ״מ</figcaption></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"fl-slide","layout":{"type":"default"}} -->
<div class="wp-block-group fl-slide"><!-- wp:heading -->
<h2 class="wp-block-heading">שלושה שלטים לדלת, שפת צילום אחת.</h2>
<!-- /wp:heading -->

<!-- wp:columns {"className":"fl-ba","style":{"spacing":{"blockGap":{"left":"16px"}}}} -->
<div class="wp-block-columns fl-ba"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:cover {"customOverlayColor":"#2a2a2a","isUserOverlayColor":true,"minHeight":260,"isDark":true,"className":"fl-img-placeholder"} -->
<div class="wp-block-cover fl-img-placeholder" style="min-height:260px"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim" style="background-color:#2a2a2a"></span><div class="wp-block-cover__inner-container"><!-- wp:paragraph {"align":"center","className":"fl-placeholder"} -->
<p class="has-text-align-center fl-placeholder">[שלט 01 · להחליף בתמונה]</p>
<!-- /wp:paragraph --></div></div>
<!-- /wp:cover --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:cover {"customOverlayColor":"#2a2a2a","isUserOverlayColor":true,"minHeight":260,"isDark":true,"className":"fl-img-placeholder"} -->
<div class="wp-block-cover fl-img-placeholder" style="min-height:260px"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim" style="background-color:#2a2a2a"></span><div class="wp-block-cover__inner-container"><!-- wp:paragraph {"align":"center","className":"fl-placeholder"} -->
<p class="has-text-align-center fl-placeholder">[שלט 02 · להחליף בתמונה]</p>
<!-- /wp:paragraph --></div></div>
<!-- /wp:cover --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:cover {"customOverlayColor":"#2a2a2a","isUserOverlayColor":true,"minHeight":260,"isDark":true,"className":"fl-img-placeholder"} -->
<div class="wp-block-cover fl-img-placeholder" style="min-height:260px"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim" style="background-color:#2a2a2a"></span><div class="wp-block-cover__inner-container"><!-- wp:paragraph {"align":"center","className":"fl-placeholder"} -->
<p class="has-text-align-center fl-placeholder">[שלט 03 · להחליף בתמונה]</p>
<!-- /wp:paragraph --></div></div>
<!-- /wp:cover --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"fl-slide","layout":{"type":"default"}} -->
<div class="wp-block-group fl-slide"><!-- wp:heading -->
<h2 class="wp-block-heading">שלושה [מוצרים], שפת צילום אחת.</h2>
<!-- /wp:heading -->

<!-- wp:columns {"className":"fl-ba","style":{"spacing":{"blockGap":{"left":"16px"}}}} -->
<div class="wp-block-columns fl-ba"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:cover {"customOverlayColor":"#2a2a2a","isUserOverlayColor":true,"minHeight":260,"isDark":true,"className":"fl-img-placeholder"} -->
<div class="wp-block-cover fl-img-placeholder" style="min-height:260px"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim" style="background-color:#2a2a2a"></span><div class="wp-block-cover__inner-container"><!-- wp:paragraph {"align":"center","className":"fl-placeholder"} -->
<p class="has-text-align-center fl-placeholder">[מוצר 01 · להחליף בתמונה]</p>
<!-- /wp:paragraph --></div></div>
<!-- /wp:cover --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:cover {"customOverlayColor":"#2a2a2a","isUserOverlayColor":true,"minHeight":260,"isDark":true,"className":"fl-img-placeholder"} -->
<div class="wp-block-cover fl-img-placeholder" style="min-height:260px"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim" style="background-color:#2a2a2a"></span><div class="wp-block-cover__inner-container"><!-- wp:paragraph {"align":"center","className":"fl-placeholder"} -->
<p class="has-text-align-center fl-placeholder">[מוצר 02 · להחליף בתמונה]</p>
<!-- /wp:paragraph --></div></div>
<!-- /wp:cover --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:cover {"customOverlayColor":"#2a2a2a","isUserOverlayColor":true,"minHeight":260,"isDark":true,"className":"fl-img-placeholder"} -->
<div class="wp-block-cover fl-img-placeholder" style="min-height:260px"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim" style="background-color:#2a2a2a"></span><div class="wp-block-cover__inner-container"><!-- wp:paragraph {"align":"center","className":"fl-placeholder"} -->
<p class="has-text-align-center fl-placeholder">[מוצר 03 · להחליף בתמונה]</p>
<!-- /wp:paragraph --></div></div>
<!-- /wp:cover --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:html -->
<div class="fl-controls"><button type="button" data-fl-prev aria-label="הקודם">→</button><span class="fl-counter" aria-live="polite">01 / 03</span><button type="button" data-fl-next aria-label="הבא">←</button></div>
<!-- /wp:html --></section>
<!-- /wp:group -->

<?php
/**
 * Title: בית · סליידר סדרות (שלושה X, שפת צילום אחת)
 * Slug: frameluma/home-series
 * Categories: frameluma
 * Description: שקופית לכל חנות. לחיצה על דגם פותחת השוואה (frameluma_gallery_markup). כדי להוסיף שקופית: לשכפל קבוצת fl-slide ולהוסיף לשונית בבלוק ה-HTML. רק חנות עם אישור פרסום. עם שקופית אחת הלשוניות והחצים מוסתרים.
 */
$fl_img = get_theme_file_uri( 'assets/img/' );
?>
<!-- wp:group {"tagName":"section","anchor":"series","className":"fl-slider is-style-fl-dark","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"1280px"}} -->
<section id="series" class="wp-block-group fl-slider is-style-fl-dark" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)"><!-- wp:html -->
<div class="fl-tabs" role="tablist" aria-label="סדרות לפי חנות"><button type="button" role="tab" aria-selected="true">סאקורה</button></div>
<!-- /wp:html -->

<!-- wp:group {"className":"fl-slides","style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group fl-slides" style="margin-top:var(--wp--preset--spacing--40)"><!-- wp:group {"className":"fl-slide","layout":{"type":"default"}} -->
<div class="wp-block-group fl-slide"><!-- wp:heading -->
<h2 class="wp-block-heading">שלוש סכינים, שפת צילום אחת.</h2>
<!-- /wp:heading -->

<!-- wp:html -->
<?php echo frameluma_gallery_markup( frameluma_sakura_pairs(), 'סאקורה · השוואת מקור ותוצאה' ); // phpcs:ignore ?>
<!-- /wp:html -->

<!-- wp:paragraph {"style":{"typography":{"fontSize":"15px"}}} -->
<p style="font-size:15px">בחרו דגם כדי לראות מקור ותוצאה, ואותו פרט בתקריב. <a href="/work/sakura/" data-fl-cta="WORK-01">לפרויקט המלא</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:html -->
<div class="fl-controls"><button type="button" data-fl-prev aria-label="הקודם">→</button><span class="fl-counter" aria-live="polite">01 / 01</span><button type="button" data-fl-next aria-label="הבא">←</button></div>
<!-- /wp:html --></section>
<!-- /wp:group -->

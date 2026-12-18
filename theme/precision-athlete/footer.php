<?php
$care = get_page_by_path('customer-care');
$care_url = $care && $care->post_status === 'publish' ? get_permalink($care) : '';
?>
<footer class="site-foot" id="site-footer">
<?php if ($care_url): ?>
<section class="footer-service" aria-labelledby="care-heading">
    <div class="frame">
        <div class="footer-service-heading">
            <h2 id="care-heading"><?php
                $heading = get_theme_mod('pa_footer_experience', pa_footer_fields()['experience'][1]);
                echo preg_replace('/[.]$/', '<span class="orange">.</span>', esc_html($heading));
            ?></h2>
            <p><?php pa_footer_text('commitment'); ?></p>
        </div>
        <div class="footer-service-grid">
            <?php foreach (array_keys(pa_footer_services()) as $key): ?>
            <a href="<?php echo esc_url($care_url.'#'.$key); ?>">
                <?php pa_icon($key === 'returns' ? 'shield' : $key); ?>
                <h3><?php pa_footer_text($key.'_title'); ?></h3>
                <p><?php pa_footer_text($key); ?></p>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<div class="frame">
    <div class="footer-grid">
        <div class="footer-brand">
            <a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><?php pa_brand(true); ?></a>
            <div><strong class="orange">PRECISION IN EVERY PERFORMANCE.</strong>
            <p><?php pa_footer_text('intro'); ?></p></div>
        </div>
        <nav class="footer-group" aria-labelledby="footer-shop"><h2 id="footer-shop">The Precision Series</h2>
            <?php foreach (['pre-xion'=>'Pre-Workout Performance','iso-flexion'=>'Performance Protein','pro-glyxion'=>'Post-Workout Recovery'] as $slug=>$subtitle):
                $item = get_page_by_path($slug, OBJECT, 'product');
                if ($item && $item->post_status === 'publish'): ?>
                <a href="<?php echo esc_url(get_permalink($item)); ?>"><strong><?php echo esc_html($item->post_title); ?></strong><br><?php echo esc_html($subtitle); ?></a>
            <?php endif; endforeach; ?>
            <a class="collection" href="<?php echo esc_url(pa_shop()); ?>">Explore the Collection</a>
        </nav>
        <nav class="footer-group" aria-labelledby="footer-discover"><h2 id="footer-discover">Discover</h2>
            <a href="<?php echo esc_url(pa_page('our-approach')); ?>">Our Philosophy</a>
            <a href="<?php echo esc_url(home_url('/#quality')); ?>">Quality &amp; Testing</a>
            <?php if (function_exists('wc_get_page_permalink')): ?><a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">Athlete Club</a><?php endif; ?>
            <?php if ($care_url): ?><a href="<?php echo esc_url($care_url.'#order-help'); ?>">Contact Us</a><?php endif; ?>
        </nav>
    </div>
    <div class="footer-base">
        <small>© <?php echo esc_html(wp_date('Y')); ?> Precision Athlete. <a href="https://duomakershub.com/">Design by DuoMakersHub</a></small>
        <?php if ($care_url): ?><div>
            <a href="<?php echo esc_url($care_url.'#preview-privacy'); ?>">Privacy Policy</a>
            <a href="<?php echo esc_url($care_url.'#delivery'); ?>">Delivery &amp; Returns</a>
        </div><?php endif; ?>
    </div>
</div>
</footer><?php wp_footer(); ?></body></html>

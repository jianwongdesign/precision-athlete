<?php
$care = get_page_by_path('customer-care');
$care_url = $care && $care->post_status === 'publish' ? get_permalink($care) : '';
?>
<footer class="site-foot" id="site-footer">
<?php if ($care_url): ?>
<section class="footer-service" aria-labelledby="care-heading">
    <div class="frame">
        <div class="footer-service-heading">
            <h2 id="care-heading">Customer care<span>.</span></h2>
            <?php if (get_option('pa_checkout_review')): ?><p>Proposed terms for the Singapore store</p><?php endif; ?>
        </div>
        <div class="footer-service-grid">
            <?php foreach (pa_footer_services() as $key => [$label, $default]): ?>
            <a href="<?php echo esc_url($care_url.'#'.$key); ?>">
                <h3><?php echo esc_html($label); ?> <?php pa_arrow(true); ?></h3>
                <p><?php echo esc_html(get_theme_mod('pa_footer_'.$key, $default)); ?></p>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<div class="frame">
    <div class="footer-grid">
        <div class="footer-brand">
            <a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><img class="footer-logo" width="520" height="342" src="<?php echo esc_url(pa_asset('club-logo.png')); ?>" alt="Precision Athlete"></a>
            <p><?php echo esc_html(get_theme_mod('pa_footer_intro', PA_FOOTER_INTRO)); ?></p>
        </div>
        <nav class="footer-group" aria-labelledby="footer-shop"><h2 id="footer-shop">Shop nutrition</h2>
            <a href="<?php echo esc_url(pa_shop()); ?>">All products</a>
            <?php foreach (pa_categories() as $term): ?>
            <a href="<?php echo esc_url(get_term_link($term)); ?>"><?php echo esc_html($term->name); ?></a>
            <?php endforeach; ?>
        </nav>
        <nav class="footer-group" aria-labelledby="footer-discover"><h2 id="footer-discover">Discover</h2>
            <?php foreach (['our-approach','field-notes','store-credit'] as $slug):
                $page = get_page_by_path($slug);
                if ($page && $page->post_status === 'publish'): ?>
            <a href="<?php echo esc_url(get_permalink($page)); ?>"><?php echo esc_html($slug === 'store-credit' ? 'Athlete Club rewards' : $page->post_title); ?></a>
                <?php endif; endforeach; ?>
            <?php if (function_exists('wc_get_cart_url')): ?><a href="<?php echo esc_url(wc_get_cart_url()); ?>">Your cart</a><?php endif; ?>
        </nav>
    </div>
    <div class="footer-base">
        <small>© <?php echo esc_html(wp_date('Y')); ?> Precision Athlete</small>
        <div><?php if (function_exists('WC') && WC()->countries):
            $countries = WC()->countries->get_countries();
            $country = WC()->countries->get_base_country(); ?>
            <span><?php echo esc_html(($countries[$country] ?? $country).' · '.get_woocommerce_currency()); ?></span>
            <?php endif; ?>
            <?php if ($care_url): ?><a href="<?php echo esc_url($care_url.'#preview-privacy'); ?>">Privacy</a><?php endif; ?>
            <a href="#site-top">Back to top <span aria-hidden="true">↑</span></a>
        </div>
    </div>
</div>
</footer><?php wp_footer(); ?></body></html>

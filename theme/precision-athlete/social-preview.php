<?php
function pa_social_preview() {
    $brand = get_bloginfo('name');
    $title = wp_get_document_title();
    $description = 'Explore the Precision Athlete range of pre-workout, whey protein and post-workout nutrition.';
    $image = 'brand';
    $alt = 'Precision Athlete athlete portrait and three sports nutrition products.';
    $type = 'website';

    if (is_front_page()) {
        $url = home_url('/');
        $description = get_the_excerpt(get_queried_object_id()) ?: $description;
    } elseif (function_exists('is_shop') && is_shop()) {
        $url = wc_get_page_permalink('shop');
        $title = 'Shop sports nutrition – ' . $brand;
    } elseif (is_tax('product_cat')) {
        $term = get_queried_object();
        $url = get_term_link($term);
        if (is_wp_error($url)) { return; }
        $description = $term->description ?: sprintf('Browse the %s collection from %s and compare product profiles.', $term->name, $brand);
    } elseif (is_singular()) {
        $id = get_queried_object_id();
        if (!is_post_publicly_viewable($id) || post_password_required($id)) { return; }
        $url = get_permalink($id);
        // Cart and checkout previews use general copy, including on order endpoints.
        if (function_exists('is_checkout') && (is_cart() || is_checkout())) {
            $description = is_cart() ? 'Review your selected Precision Athlete products.' : 'Review your Precision Athlete order and checkout options.';
        } else {
            $description = get_the_excerpt($id) ?: $description;
        }
        if (is_singular('post')) { $type = 'article'; }
        if (is_singular('product')) {
            $type = 'product';
            $slug = get_post_field('post_name', $id);
            if (in_array($slug, ['pre-xion','iso-flexion','pro-glyxion'], true)) {
                $image = $slug;
                $alt = sprintf('%s sports nutrition tub from %s.', get_the_title($id), $brand);
            }
        }
    } else {
        return;
    }

    $cards = ['brand'=>'brand-performance', 'pro-glyxion'=>'gly-xion-series'];
    $image_url = pa_asset('share/' . ($cards[$image] ?? $image . '-iridescent') . '.jpg');
    $meta = [
        'og:title' => $title, 'og:description' => wp_trim_words(wp_strip_all_tags(strip_shortcodes($description)), 40),
        'og:type' => $type, 'og:url' => $url, 'og:site_name' => $brand, 'og:locale' => get_locale(),
        'og:image' => $image_url, 'og:image:type' => 'image/jpeg', 'og:image:width' => '1200',
        'og:image:height' => '630', 'og:image:alt' => $alt,
    ];
    foreach ($meta as $key => $value) {
        printf('<meta property="%s" content="%s">' . "\n", esc_attr($key), esc_attr(wp_specialchars_decode($value, ENT_QUOTES)));
    }
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}
add_action('wp_head', 'pa_social_preview');

<?php
require_once get_theme_file_path('social-preview.php');
require_once get_theme_file_path('review-credit.php');
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('woocommerce');
    add_theme_support('html5', ['search-form','gallery','caption','style','script']);
    add_post_type_support('page','excerpt');
    register_nav_menu('primary', 'Header navigation');
});
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('precision-athlete', get_stylesheet_uri(), [], wp_get_theme()->get('Version'));
    wp_enqueue_script('precision-brand-motion', pa_asset('brand-motion.js'), [], '1.0', true);
    wp_enqueue_script('precision-navigation', pa_asset('navigation.js'), [], '1.0', true);
});
add_filter('woocommerce_currency_symbol', function ($symbol, $currency) {
    return $currency === 'SGD' ? 'S$' : $symbol;
}, 10, 2);
function pa_cart_count_badge() {
    return sprintf('<span class="cart-badge" data-cart-count>%d</span>', WC()->cart->get_cart_contents_count());
}
add_filter('woocommerce_add_to_cart_fragments', function ($fragments) {
    $fragments['.mast .cart-badge'] = pa_cart_count_badge();
    return $fragments;
});
add_action('wp_enqueue_scripts', function () {
    if (function_exists('is_cart') && is_cart()) { wp_enqueue_script('wc-cart-fragments'); }
}, 20);
function pa_asset($file) { return get_theme_file_uri('assets/' . $file); }
function pa_shop() { return function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/'); }
function pa_page($slug) { $p = get_page_by_path($slug); return $p ? get_permalink($p) : home_url('/'.$slug.'/'); }
function pa_brand($stacked = false) { ?>
    <span class="brand-artwork">
        <?php if ($stacked): ?>
            <span class="brand-layer brand-stacked"><img class="footer-logo" width="520" height="342" src="<?php echo esc_url(pa_asset('club-logo.png')); ?>" alt="Precision Athlete"></span>
        <?php else: ?>
            <span class="brand-layer brand-mark"><img class="brand-symbol" src="<?php echo esc_url(pa_asset('club-emblem.png')); ?>" alt=""></span>
            <span class="brand-layer brand-name"><img class="brand-type" src="<?php echo esc_url(pa_asset('club-wordmark.png')); ?>" alt="Precision Athlete"></span>
        <?php endif; ?>
    </span>
<?php }
function pa_nav() {
    foreach (['Shop nutrition'=>pa_shop(), 'Our approach'=>pa_page('our-approach'), 'Field notes'=>pa_page('field-notes')] as $label=>$href) {
        printf('<a href="%s">%s</a>', esc_url($href), esc_html($label));
    }
}
function pa_arrow($diagonal = false) { echo $diagonal ? '<span aria-hidden="true">↗</span>' : '<span aria-hidden="true">→</span>'; }
function pa_notes($limit = 2) {
    return get_posts(['posts_per_page'=>$limit,'category_name'=>'field-notes','orderby'=>'ID','order'=>'ASC']);
}
function pa_note_cards($limit = 2) { ?>
    <div class="note-list"><?php foreach (pa_notes($limit) as $note): ?>
    <a class="note-row" href="<?php echo esc_url(get_permalink($note)); ?>"><div><h3><?php echo esc_html($note->post_title); ?></h3><p><?php echo esc_html($note->post_excerpt); ?></p></div><span class="round-arrow" aria-hidden="true">↗</span></a>
    <?php endforeach; ?></div>
<?php }
function pa_categories() {
    if (!taxonomy_exists('product_cat')) { return []; }
    $terms = get_terms(['taxonomy'=>'product_cat','hide_empty'=>true]);
    return is_wp_error($terms) ? [] : $terms;
}
function pa_availability($product) {
    $quantity = $product->get_stock_quantity();
    if (!$product->is_in_stock()) { return ['out', 'Out of stock']; }
    if ($product->is_on_backorder(1)) { return ['backorder', 'Available on backorder']; }
    if ($product->managing_stock() && $quantity !== null && $quantity <= wc_get_low_stock_amount($product)) {
        return ['low', 'Low stock'];
    }
    return ['in', 'In stock'];
}
function pa_stock_label($product) {
    [$state, $label] = pa_availability($product);
    printf('<span class="availability state-%s">%s</span>', esc_attr($state), esc_html($label));
}
function pa_profile_metrics() {
    // Icons share a 24-unit grid and the theme's accent colour.
    return [
        'strength' => ['Strength', 'M3 9v6m3-9v12m0-6h12m0-6v12m3-9v6'],
        'energy'   => ['Energy', 'M13.5 2 4 14h7l-.5 8L20 10h-7z'],
        'focus'    => ['Focus', 'M8 4H4v4m12-4h4v4M4 16v4h4m12-4v4h-4M12 9v6m-3-3h6'],
        'recovery' => ['Recovery', 'M4 10a8 8 0 1 1 0 5m0-11v6h6'],
    ];
}
add_action('woocommerce_product_options_general_product_data', function () {
    echo '<div class="options_group">';
    foreach (pa_profile_metrics() as $key => [$label]) {
        woocommerce_wp_select([
            'id' => '_pa_' . $key,
            'label' => "$label rating",
            'options' => ['' => 'Hide meter', 1 => '1 / 5', 2 => '2 / 5', 3 => '3 / 5', 4 => '4 / 5', 5 => '5 / 5'],
        ]);
    }
    echo '</div>';
});
add_action('woocommerce_admin_process_product_object', function ($product) {
    foreach (array_keys(pa_profile_metrics()) as $key) {
        $meta = '_pa_' . $key;
        if (!isset($_POST[$meta])) { continue; }
        $rating = wp_unslash($_POST[$meta]);
        if ($rating === '') {
            $product->delete_meta_data($meta);
        } elseif (is_string($rating) && in_array($rating, ['1','2','3','4','5'], true)) {
            $product->update_meta_data($meta, (int)$rating);
        }
    }
});
function pa_product_profile($product) {
    $ratings = [];
    foreach (pa_profile_metrics() as $key => [$label, $icon]) {
        $value = (int)$product->get_meta('_pa_' . $key);
        if ($value >= 1 && $value <= 5) { $ratings[] = [$label, $icon, $value]; }
    }
    if (!$ratings) { return; }
    ?>
    <div class="product-profile" role="group" aria-label="<?php echo get_option('pa_checkout_review') ? 'Sample product ratings' : 'Product ratings'; ?>">
    <?php foreach ($ratings as [$label, $icon, $value]): ?>
        <div class="profile-meter" role="meter" aria-label="<?php echo esc_attr($label); ?>" aria-valuemin="0" aria-valuemax="5" aria-valuenow="<?php echo (int)$value; ?>" aria-valuetext="<?php echo esc_attr("$value out of 5"); ?>">
            <span class="profile-label" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="<?php echo esc_attr($icon); ?>"></path></svg><?php echo esc_html($label); ?></span>
            <span class="profile-scale" aria-hidden="true"><?php for ($i = 1; $i <= 5; $i++): ?><i<?php if ($i <= $value) echo ' class="filled"'; ?>></i><?php endfor; ?></span>
            <span class="profile-value" aria-hidden="true"><?php echo (int)$value; ?><span> / 5</span></span>
        </div>
    <?php endforeach; ?></div>
<?php }
function pa_sample_note() {
    if (get_option('pa_checkout_review')) {
        echo '<p class="sample-note">Product ratings, prices and stock levels are sample values.</p>';
    }
}
function pa_card($product) {
    if (!$product || !$product->is_visible()) { return; }
    $terms = get_the_terms($product->get_id(),'product_cat');
    $category = $terms && !is_wp_error($terms) ? $terms[0]->name : 'Nutrition'; ?>
    <article class="product-card"><a href="<?php echo esc_url($product->get_permalink()); ?>">
        <div class="pack-stage"><?php echo $product->get_image('medium_large', ['class'=>'pack-photo','loading'=>'lazy']); ?></div>
        <div class="card-info">
            <div class="card-heading"><h3><?php echo esc_html($product->get_name()); ?></h3><span class="product-price"><?php echo wp_kses_post($product->get_price_html()); ?></span></div>
            <div class="card-meta"><span><?php echo esc_html($category); ?></span><?php pa_stock_label($product); ?></div>
        </div>
        <?php pa_product_profile($product); ?>
    </a></article>
<?php }

const PA_FOOTER_INTRO = 'Sports nutrition for the early starts, the last sets and the days between. Explore our pre-workout, whey protein and post-workout range.';
function pa_footer_services() {
    return [
        'delivery' => ['Singapore delivery', 'S$5 sample delivery. Allow two to four business days from dispatch.'],
        'returns' => ['Returns & exchanges', 'Request a return within 14 days for an unopened tub.'],
        'order-help' => ['Order support', 'Monday to Friday, 9am–6pm Singapore time. Have your order number ready.'],
    ];
}
add_action('customize_register', function ($customizer) {
    $customizer->add_section('pa_footer', ['title'=>'Footer']);
    $customizer->add_setting('pa_footer_intro', [
        'default'=>PA_FOOTER_INTRO,
        'sanitize_callback'=>'sanitize_textarea_field',
    ]);
    $customizer->add_control('pa_footer_intro', ['section'=>'pa_footer','label'=>'Brand introduction','type'=>'textarea']);
    foreach (pa_footer_services() as $key => [$label, $default]) {
        $setting = 'pa_footer_' . $key;
        $customizer->add_setting($setting, ['default'=>$default, 'sanitize_callback'=>'sanitize_textarea_field']);
        $customizer->add_control($setting, ['section'=>'pa_footer','label'=>$label,'type'=>'textarea']);
    }
});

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
const PA_PROFILE_FIELDS = [
    'stage' => 'Series stage',
    'positioning' => 'Product headline',
    'benefits' => 'Benefits',
];
add_action('woocommerce_product_options_general_product_data', function () {
    foreach (PA_PROFILE_FIELDS as $key => $label) {
        woocommerce_wp_text_input(['id'=>'_pa_'.$key, 'label'=>$label]);
    }
});
add_action('woocommerce_admin_process_product_object', function ($product) {
    foreach (PA_PROFILE_FIELDS as $key => $label) {
        $meta = '_pa_'.$key;
        if (isset($_POST[$meta]) && is_string($_POST[$meta])) {
            $product->update_meta_data($meta, sanitize_text_field(wp_unslash($_POST[$meta])));
        }
    }
});
function pa_product_profile($product) {
    $lines = [];
    foreach (PA_PROFILE_FIELDS as $key => $label) {
        $value = $product->get_meta('_pa_'.$key);
        if ($value !== '') { $lines[] = '<span class="profile-'.$key.'">'.esc_html($value).'</span>'; }
    }
    if ($lines) { echo '<div class="product-profile">'.implode('', $lines).'</div>'; }
}
function pa_icon($key) {
    $paths = [
        'coins'=>'M16 6a7 3 0 1 1-14 0 7 3 0 1 1 14 0M2 6v8c0 1.6 3 3 6 3M2 10c0 1.6 3 3 6 3M16 6v2M22 16a6 6 0 1 1-12 0 6 6 0 1 1 12 0M16 14v4m-2-2h4',
        'gift'=>'M3 8h18v4H3zM5 12v9h14v-9M12 8v13M12 8C2 8 5 0 9 3q2 1 3 5c10 0 7-8 3-5q-2 1-3 5',
        'unlock'=>'M6 10h12q2 0 2 2v7q0 2-2 2H6q-2 0-2-2v-7q0-2 2-2ZM7 10V7a5 5 0 0 1 10 0M12 14v3',
        'ticket'=>'M2 5h20v5a2 2 0 0 0 0 4v5H2v-5a2 2 0 0 0 0-4zM16 5v2m0 4v2m0 4v2M6 12l2 2 4-4',
        'bolt'=>'M14 2 4 14h7l-1 8 10-12h-7z',
        'recover'=>'M3 11a9 9 0 1 1 2 7M3 5v6h6M8 14h2l2-5 2 7 1-2h2',
        'formula'=>'M9 3h6m-5 0v7L4 20q0 1 1 1h14q1 0 1-1l-6-10V3M8 14h8',
        'testing'=>'M5 21h15M7 18v3M3 15h10M8 4l4-2 4 9-4 2zM15 8a6 6 0 0 1 0 12',
        'training'=>'M3 9v6m3-9v12m0-6h12m0-6v12m3-9v6',
        'shield'=>'M12 2l8 3v6q0 7-8 11-8-4-8-11V5zM8 11l3 3 5-5',
        'delivery'=>'M4 17H2V5h12v12H8m6-9h4l4 5v4h-2m-4 0h-2M8 17a2 2 0 1 1-4 0 2 2 0 1 1 4 0m12 0a2 2 0 1 1-4 0 2 2 0 1 1 4 0',
        'order-help'=>'M3 14v-3a9 9 0 0 1 18 0v6q0 4-5 4h-4M3 12h4v6H3zM21 12h-4v6h4z',
    ];
    printf('<svg class="pa-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="%s"/></svg>', esc_attr($paths[$key]));
}
function pa_sample_note() {
    if (get_option('pa_checkout_review')) {
        echo '<p class="sample-note">Prices and stock levels are sample values.</p>';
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

const PA_FOOTER_INTRO = 'Founded by athletes, for athletes. Premium performance nutrition built on quality, transparency and accessibility.';
function pa_footer_services() {
    return [
        'delivery'=>['Seamless delivery', 'Reliable islandwide delivery, bringing performance nutrition directly to your doorstep.'],
        'returns'=>['Shop with confidence', 'Clear and transparent policies for a worry-free shopping experience.'],
        'order-help'=>['Dedicated support', 'Personalised assistance for your product enquiries and orders.'],
    ];
}
function pa_footer_fields() {
    $fields = [
        'intro'=>['Brand introduction', PA_FOOTER_INTRO],
        'experience'=>['Experience heading', 'The Precision Experience.'],
        'commitment'=>['Experience introduction', 'Our commitment to excellence extends beyond nutrition.'],
    ];
    foreach (pa_footer_services() as $key => [$label, $default]) {
        $fields[$key.'_title'] = [$label.' heading', $label];
        $fields[$key] = [$label, $default];
    }
    return $fields;
}
function pa_footer_text($key) {
    echo esc_html(get_theme_mod('pa_footer_'.$key, pa_footer_fields()[$key][1]));
}
add_action('customize_register', function ($customizer) {
    $customizer->add_section('pa_footer', ['title'=>'Footer']);
    foreach (pa_footer_fields() as $key => [$label, $default]) {
        $setting = 'pa_footer_' . $key;
        $customizer->add_setting($setting, ['default'=>$default, 'sanitize_callback'=>'sanitize_textarea_field']);
        $customizer->add_control($setting, ['section'=>'pa_footer','label'=>$label,'type'=>'textarea']);
    }
});

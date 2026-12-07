<?php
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
    wp_enqueue_script('precision-navigation', pa_asset('navigation.js'), [], '1.0', true);
});
add_filter('woocommerce_currency_symbol', function ($symbol, $currency) {
    return $currency === 'SGD' ? 'S$' : $symbol;
}, 10, 2);
function pa_asset($file) { return get_theme_file_uri('assets/' . $file); }
function pa_shop() { return function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/'); }
function pa_page($slug) { $p = get_page_by_path($slug); return $p ? get_permalink($p) : home_url('/'.$slug.'/'); }
function pa_brand() { ?>
    <img class="brand-symbol" src="<?php echo esc_url(pa_asset('emblem.png')); ?>" alt="">
    <img class="brand-type" src="<?php echo esc_url(pa_asset('wordmark.png')); ?>" alt="Precision Athlete">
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
    printf('<span class="availability state-%s">%s</span>', esc_attr($state), esc_html($label . (get_option('pa_checkout_review') ? ' (demo)' : '')));
}
function pa_card($product) {
    if (!$product || !$product->is_visible()) { return; }
    $terms = get_the_terms($product->get_id(),'product_cat');
    $category = $terms && !is_wp_error($terms) ? $terms[0]->name : 'Nutrition'; ?>
    <article class="product-card"><a href="<?php echo esc_url($product->get_permalink()); ?>">
        <div class="pack-stage"><?php pa_stock_label($product); ?>
        <?php echo $product->get_image('medium_large', ['class'=>'pack-photo','loading'=>'lazy']); ?></div>
        <div class="card-foot"><div><h3><?php echo esc_html($product->get_name()); ?></h3><p><?php echo esc_html($category); if ($product->get_price_html()) { echo " · " . (get_option("pa_checkout_review") ? "Demo " : "") . wp_kses_post($product->get_price_html()); } ?></p></div><span class="round-arrow" aria-hidden="true">↗</span></div>
    </a></article>
<?php }

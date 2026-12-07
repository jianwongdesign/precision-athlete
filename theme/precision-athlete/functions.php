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
    printf('<span class="availability state-%s">%s</span>', esc_attr($state), esc_html($label));
}
// The empty option lets editors withdraw a rating until product data is confirmed.
add_action('woocommerce_product_options_general_product_data', function () {
    woocommerce_wp_select([
        'id' => '_pa_strength',
        'label' => 'Strength rating',
        'options' => ['' => 'Hide meter', 1 => '1 / 5', 2 => '2 / 5', 3 => '3 / 5', 4 => '4 / 5', 5 => '5 / 5'],
        'description' => 'Displayed on the shop card and product page.',
        'desc_tip' => true,
    ]);
});
add_action('woocommerce_admin_process_product_object', function ($product) {
    if (!isset($_POST['_pa_strength'])) { return; }
    $rating = wp_unslash($_POST['_pa_strength']);
    if ($rating === '') {
        $product->delete_meta_data('_pa_strength');
    } elseif (is_string($rating) && in_array($rating, ['1','2','3','4','5'], true)) {
        $product->update_meta_data('_pa_strength', (int)$rating);
    }
});
function pa_strength($product) {
    $rating = (int)$product->get_meta('_pa_strength');
    if ($rating < 1 || $rating > 5) { return; }
    $label = get_option('pa_checkout_review') ? 'Sample strength rating' : 'Strength rating';
    ?>
    <div class="strength-meter" role="meter" aria-label="<?php echo esc_attr($label); ?>" aria-valuemin="0" aria-valuemax="5" aria-valuenow="<?php echo (int)$rating; ?>" aria-valuetext="<?php echo esc_attr("$rating out of 5"); ?>">
        <span class="strength-label" aria-hidden="true">Strength</span>
        <span class="strength-scale" aria-hidden="true"><?php for ($i = 1; $i <= 5; $i++): ?><i<?php if ($i <= $rating) echo ' class="filled"'; ?>></i><?php endfor; ?></span>
        <span class="strength-value" aria-hidden="true"><?php echo (int)$rating; ?><span> / 5</span></span>
    </div>
<?php }
function pa_sample_note() {
    if (get_option('pa_checkout_review')) {
        echo '<p class="sample-note">Strength ratings, prices and stock levels are sample values.</p>';
    }
}
function pa_card($product) {
    if (!$product || !$product->is_visible()) { return; }
    $terms = get_the_terms($product->get_id(),'product_cat');
    $category = $terms && !is_wp_error($terms) ? $terms[0]->name : 'Nutrition'; ?>
    <article class="product-card"><a href="<?php echo esc_url($product->get_permalink()); ?>">
        <div class="pack-stage"><?php echo $product->get_image('medium_large', ['class'=>'pack-photo','loading'=>'lazy']); ?></div>
        <?php pa_strength($product); ?>
        <div class="card-info">
            <div class="card-heading"><h3><?php echo esc_html($product->get_name()); ?></h3><span class="product-price"><?php echo wp_kses_post($product->get_price_html()); ?></span></div>
            <div class="card-meta"><span><?php echo esc_html($category); ?></span><?php pa_stock_label($product); ?></div>
        </div>
    </a></article>
<?php }

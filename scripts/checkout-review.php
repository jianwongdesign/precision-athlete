<?php
// Configure the disposable local store once; subsequent runs preserve editor changes.
if (!defined('WP_CLI') || !class_exists('WooCommerce')) { return; }
if (!in_array(wp_parse_url(home_url(), PHP_URL_HOST), ['localhost','127.0.0.1'], true)) {
    WP_CLI::error('The sample checkout is intended for the local review store.');
}
if (!get_option('pa_review_market_sgd')) {
    update_option('woocommerce_currency', 'SGD');
    update_option('woocommerce_default_country', 'SG');
    update_option('pa_review_market_sgd', 1);
}
if (!get_option('pa_review_strength_seeded')) {
    foreach (['pre-xion'=>4, 'iso-flexion'=>3, 'pro-glyxion'=>2] as $slug=>$rating) {
        $post = get_page_by_path($slug, OBJECT, 'product');
        if ($post) { add_post_meta($post->ID, '_pa_strength', $rating, true); }
    }
    update_option('pa_review_strength_seeded', 1);
}
if (!get_option('pa_review_profile_seeded')) {
    $profiles = [
        'pre-xion' => ['energy'=>5, 'focus'=>4, 'recovery'=>1],
        'iso-flexion' => ['energy'=>2, 'focus'=>1, 'recovery'=>4],
        'pro-glyxion' => ['energy'=>2, 'focus'=>2, 'recovery'=>5],
    ];
    foreach ($profiles as $slug=>$scores) {
        $post = get_page_by_path($slug, OBJECT, 'product');
        if (!$post) { continue; }
        foreach ($scores as $key=>$score) { add_post_meta($post->ID, '_pa_' . $key, $score, true); }
    }
    update_option('pa_review_profile_seeded', 1);
}
if (!get_option('pa_club_registration_seeded')) {
    update_option('woocommerce_enable_myaccount_registration', 'yes');
    update_option('woocommerce_registration_generate_password', 'no');
    update_option('pa_club_registration_seeded', 1);
}
if (get_option('pa_checkout_review')) { return; }
$fixtures = [
    'pre-xion' => [39, 3, 'Pre-workout', 'Before training'],
    'iso-flexion' => [59, 18, 'Whey protein powder', 'Everyday routine'],
    'pro-glyxion' => [45, 0, 'Post-workout', 'After training'],
];
foreach ($fixtures as $slug => [$price,$stock,$type,$stage]) {
    $post = get_page_by_path($slug, OBJECT, 'product');
    if (!$post) { continue; }
    $product = wc_get_product($post);
    $product->set_regular_price((string)$price);
    $product->set_manage_stock(true);
    $product->set_stock_quantity($stock);
    $product->set_low_stock_amount(4);
    $product->set_stock_status($stock ? 'instock' : 'outofstock');
    $attrs = [];
    foreach (['Product type'=>$type,'Training routine'=>$stage] as $name=>$value) {
        $attribute = new WC_Product_Attribute();
        $attribute->set_name($name);
        $attribute->set_options([$value]);
        $attribute->set_visible(true);
        $attrs[] = $attribute;
    }
    $product->set_attributes($attrs);
    $product->save();
}
foreach (['cart','checkout'] as $page) {
    wp_update_post(['ID'=>wc_get_page_id($page), 'post_content'=>"[woocommerce_$page]"]);
}
update_option('woocommerce_cheque_settings', [
    'enabled'=>'yes', 'title'=>'Test payment', 'description'=>'Simulate placing an order. No payment details or funds are required.',
    'instructions'=>'Demo order received. No payment was collected.',
]);
$zone = new WC_Shipping_Zone(0);
$instance = $zone->add_shipping_method('flat_rate');
update_option("woocommerce_flat_rate_{$instance}_settings", ['title'=>'Sample delivery','tax_status'=>'none','cost'=>'5']);
update_option('woocommerce_enable_guest_checkout','yes');
update_option('pa_checkout_review',1);

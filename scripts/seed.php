<?php
// Install the review content once. Subsequent runs preserve edits made in WordPress.
if (!defined('WP_CLI') || !class_exists('WooCommerce')) { return; }
function pa_seed_page($slug, $title, $content = '', $excerpt = '', $type = 'page') {
    $existing = get_page_by_path($slug, OBJECT, $type);
    static $editorial;
    $editorial ??= require '/work/editorial-copy.php';
    $revision = $editorial[$slug] ?? null;
    if ($existing) {
        if ($revision && !get_post_meta($existing->ID, '_pa_editorial_v2', true)) {
            $changes = ['ID'=>$existing->ID];
            if ($existing->post_content === $content) { $changes['post_content'] = $revision['content']; }
            if ($existing->post_excerpt === $excerpt) { $changes['post_excerpt'] = $revision['excerpt']; }
            if (count($changes) > 1) { wp_update_post(wp_slash($changes)); }
            update_post_meta($existing->ID, '_pa_editorial_v2', 1);
        }
        // Replace only the unedited text from the previous local review.
        $previous = [
            'reading-a-product-profile'=>'353951bb26337f44ef9cd4cd6c1910b6',
            'inside-the-lineup'=>'499818e7723444958c6f59ff4cc3892e',
            'our-approach'=>'dd46fae39507be70747bc40b41091b3a',
        ];
        $updates = [];
        if (md5($existing->post_content) === ($previous[$slug] ?? null)) {
            $updates['post_content'] = $revision['content'] ?? $content;
        }
        if ($slug === 'reading-a-product-profile' && md5($existing->post_excerpt) === 'db214c2a2ee4eb2b7c22852170f5d5c0') {
            $updates['post_excerpt'] = $excerpt;
        }
        if ($updates) { wp_update_post(wp_slash(['ID'=>$existing->ID] + $updates)); }
        return $existing->ID;
    }
    $id = wp_insert_post(wp_slash([
        'post_type' => $type, 'post_name' => $slug, 'post_title' => $title,
        'post_content' => $revision['content'] ?? $content, 'post_excerpt' => $revision['excerpt'] ?? $excerpt,
        'post_status' => 'publish', 'comment_status' => 'closed',
    ]), true);
    if (is_wp_error($id)) { WP_CLI::error($id->get_error_message()); }
    if ($revision) { update_post_meta($id, '_pa_editorial_v2', 1); }
    return $id;
}
$home = pa_seed_page('home', 'Engineered for performance. Built for athletes.', '', 'Purpose-driven sports nutrition. Transparent formulations. Uncompromising standards.');
if (!get_option('precision_review_initialized')) {
    update_option('show_on_front', 'page');
    update_option('page_on_front', $home);
    update_option('blog_public', 0);
    update_option('blogdescription', 'Performance nutrition');
    WC_Install::create_pages();
}
pa_seed_page('our-approach', 'Our approach', '<h2>Start with the session.</h2><p>Training gives the Precision Athlete range its structure. Each product has a distinct place in the lineup, so you can start with what you came for.</p><h2>Know your selection.</h2><p>Browse pre-workout products for the lead-up to a session, whey protein for your everyday routine, or the post-workout range for the hours after training.</p>', 'A sports nutrition range organised around the rhythm of training.');
pa_seed_page('store-credit', 'Store credit', '<h2>Earn S$10 for your next order</h2><p>Place a test order with at least S$30 in products. Your order confirmation includes a personal S$10 code.</p><h2>Use your credit</h2><p>On your next test order of S$30 or more in products, enter the code at checkout and use the same billing email. Each code can be redeemed once. Delivery is excluded and orders using a coupon do not earn another reward.</p><p><a class="button dark" href="' . esc_url(pa_shop()) . '">Shop the range</a></p>', 'Earn and redeem S$10 in the Precision Athlete store credit demo.');
pa_seed_page('field-notes', 'Field notes', '', 'A closer look at the products and routines around training.');
$notes = [
    ['inside-the-lineup', 'Inside the lineup', 'A field guide to the three names on the shelf.', '<p>Each Precision Athlete tub carries a product name and a category. The category is the quickest way to find your starting point.</p><h2>PRE-XION</h2><p>Look for PRE-XION in the pre-workout collection. Its label marks the part of the range designed around the lead-up to training.</p><h2>ISO-FLEXION</h2><p>ISO-FLEXION is the whey protein powder in the lineup. Find it in the Protein collection.</p><h2>GLY-XION</h2><p>GLY-XION carries the post-workout label. It rounds out the collection alongside PRE-XION and ISO-FLEXION.</p>'],
    ['pack-your-training-bag', 'Pack your training bag', 'A simple kit check before your next session.', '<p>Start with the session on your calendar. A short weights session and an afternoon on the track call for different kit.</p><h2>The essentials</h2><p>Set out your shoes, training clothes, water bottle and towel. Add anything specific to the session, such as lifting straps or running spikes.</p><h2>Before you zip up</h2><p>If you bring a shaker, pack it clean and dry. Keep the original product directions handy. Leave a separate pocket for keys and a spare top for the journey home.</p>']
];
foreach ($notes as [$slug,$name,$excerpt,$copy]) { pa_seed_page($slug,$name,$copy,$excerpt,'post'); }
$products = [
    ['PRE-XION','pre-xion','Pre-workout','The pre-workout entry in the Precision Athlete range.','Explore PRE-XION for the lead-up to training. Look for the pre-workout label on the black and orange tub.'],
    ['ISO-FLEXION','iso-flexion','Protein','Whey protein powder for your everyday training routine.','ISO-FLEXION is the whey protein powder in the Precision Athlete lineup. The large black tub carries the signature orange band and whey protein label.'],
    ['GLY-XION','pro-glyxion','Post-workout','The post-workout entry in the Precision Athlete range.','Find GLY-XION in the post-workout collection. Its compact black and orange tub sits alongside the pre-workout and whey protein products.']
];
require_once ABSPATH . 'wp-admin/includes/image.php';
foreach ($products as $order => [$name,$slug,$category,$excerpt,$description]) {
    if (get_page_by_path($slug, OBJECT, 'product')) { continue; }
    $cat = term_exists($category,'product_cat') ?: wp_insert_term($category,'product_cat');
    $product = new WC_Product_Simple();
    $product->set_name($name);
    $product->set_slug($slug);
    $product->set_status('publish');
    $product->set_catalog_visibility('visible');
    $product->set_short_description($excerpt);
    $product->set_description($description);
    $product->set_category_ids([(int)$cat['term_id']]);
    $product->set_menu_order($order);
    $product->set_reviews_allowed(false);
    $pack = $slug === "pro-glyxion" ? "gly-xion" : $slug;
    $uploaded = wp_upload_bits("$pack.webp", null, file_get_contents(get_template_directory()."/assets/$pack.webp"));
    if ($uploaded['error']) { WP_CLI::error($uploaded['error']); }
    $id = wp_insert_attachment(['post_mime_type'=>'image/webp','post_title'=>$name,'post_status'=>'inherit'], $uploaded['file']);
    wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $uploaded['file']));
    update_post_meta($id,'_wp_attachment_image_alt',"$name supplement tub");
    $product->set_image_id($id);
    $product->save();
}
if (!get_option('precision_review_initialized')) {
    $journal = wp_create_category('Field notes');
    foreach ($notes as $note) { wp_set_post_categories(get_page_by_path($note[0],OBJECT,'post')->ID,[$journal]); }
    update_option('precision_review_initialized',1);
}

$profile_guide = pa_seed_page('reading-a-product-profile', 'Reading a product profile', <<<'HTML'
<p>Look for the orange stage on each card. The number tells you where the product sits in the series.</p>
<h2>Match the stage to your routine</h2>
<p>Start with 01 / IGNITE for pre-workout performance, 02 / REBUILD for protein or 03 / REPLENISH for post-workout nutrition.</p>
<h2>Read the benefits</h2>
<p>The line below the headline sums up each product’s role. For example, ISO-FLEXION highlights protein, recovery and muscle support. Check the pack for ingredients and serving information.</p>
<h2>Read the stock line separately</h2>
<p>The availability text sits beside the price. In stock means the review cart can accept the item. Low stock identifies a limited sample quantity. Out of stock keeps the product visible for comparison and removes the purchase button.</p>
HTML
, 'How to compare stages, benefits and availability across the series.', 'post');
if (!get_option('pa_profile_guide_categorised')) {
    $journal = term_exists('Field notes','category') ?: wp_insert_term('Field notes','category');
    if (!is_wp_error($journal)) {
        wp_set_post_categories($profile_guide, [(int)$journal['term_id']], true);
        update_option('pa_profile_guide_categorised', 1);
    }
}
pa_seed_page('customer-care', 'Customer care', <<<'HTML'
<h2 id="delivery">Shipping &amp; delivery</h2>
<p>The review checkout shows a sample S$5 delivery fee in the order summary. For launch, we propose Singapore delivery within two to four business days of dispatch. The final delivery area, rates and timings are subject to client confirmation.</p>
<h2 id="returns">Returns &amp; exchanges</h2>
<p>For the draft policy, we propose a 14-day window to request a return on an unopened tub. For a damaged or incorrect item, keep the packaging and take a photo of the item and label. The client will confirm eligibility and the return process before sales open.</p>
<h2 id="order-help">Contact &amp; order help</h2>
<p>For an order enquiry, have the order number, product name and a short description of the issue ready. Proposed support hours are Monday to Friday, 9am to 6pm Singapore time. The support inbox will be listed here when confirmed.</p>
<h2 id="preview-privacy">Preview privacy</h2>
<p>The public review cart keeps your selections in this browser tab. The checkout provides fictional delivery details and simulates payment. You can remove an item in the cart or close the tab to end the session.</p>
HTML
, 'Delivery, returns and order support for the Singapore store. The service terms below are drafts for client review.');

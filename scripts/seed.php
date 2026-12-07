<?php
// Install the review content once. Subsequent runs preserve edits made in WordPress.
if (!defined('WP_CLI') || !class_exists('WooCommerce')) { return; }
function pa_seed_page($slug, $title, $content = '', $excerpt = '', $type = 'page') {
    $existing = get_page_by_path($slug, OBJECT, $type);
    if ($existing) { return $existing->ID; }
    return wp_insert_post([
        'post_type' => $type, 'post_name' => $slug, 'post_title' => $title,
        'post_content' => $content, 'post_excerpt' => $excerpt, 'post_status' => 'publish',
        'comment_status' => 'closed',
    ], true);
}
$home = pa_seed_page('home', 'Built to perform.', '', 'Pre-workout, whey protein and post-workout nutrition for athletes who put in the work.');
if (!get_option('precision_review_initialized')) {
    update_option('show_on_front', 'page');
    update_option('page_on_front', $home);
    update_option('blog_public', 0);
    update_option('blogdescription', 'Performance nutrition');
    WC_Install::create_pages();
}
pa_seed_page('our-approach', 'Our approach', '<h2>Start with the session.</h2><p>Training gives the Precision Athlete range its structure. Each product has a distinct place in the lineup, so you can start with what you came for.</p><h2>Know your selection.</h2><p>Browse pre-workout products for the lead-up to a session, whey protein for your everyday routine, or the post-workout range for the hours after training.</p>', 'A sports nutrition range organised around the rhythm of training.');
pa_seed_page('field-notes', 'Field notes', '', 'A closer look at the products and routines around training.');
$notes = [
    ['inside-the-lineup', 'Inside the lineup', 'A field guide to the three names on the shelf.', '<p>Each Precision Athlete tub carries a product name and a category. The category is the quickest way to find your starting point.</p><h2>PRE-XION</h2><p>Look for PRE-XION in the pre-workout collection. Its label marks the part of the range designed around the lead-up to training.</p><h2>ISO-FLEXION</h2><p>ISO-FLEXION is the whey protein powder in the lineup. Find it in the Protein collection.</p><h2>PRO-GLYXION</h2><p>PRO-GLYXION carries the post-workout label. It rounds out the collection alongside PRE-XION and ISO-FLEXION.</p>'],
    ['pack-your-training-bag', 'Pack your training bag', 'A simple kit check before your next session.', '<p>Start with the session on your calendar. A short weights session and an afternoon on the track call for different kit.</p><h2>The essentials</h2><p>Set out your shoes, training clothes, water bottle and towel. Add anything specific to the session, such as lifting straps or running spikes.</p><h2>Before you zip up</h2><p>If you bring a shaker, pack it clean and dry. Keep the original product directions handy. Leave a separate pocket for keys and a spare top for the journey home.</p>']
];
foreach ($notes as [$slug,$name,$excerpt,$copy]) { pa_seed_page($slug,$name,$copy,$excerpt,'post'); }
$products = [
    ['PRE-XION','pre-xion','Pre-workout','The pre-workout entry in the Precision Athlete range.','Explore PRE-XION for the lead-up to training. Look for the pre-workout label on the black and orange tub.'],
    ['ISO-FLEXION','iso-flexion','Protein','Whey protein powder for your everyday training routine.','ISO-FLEXION is the whey protein powder in the Precision Athlete lineup. The large black tub carries the signature orange band and whey protein label.'],
    ['PRO-GLYXION','pro-glyxion','Post-workout','The post-workout entry in the Precision Athlete range.','Find PRO-GLYXION in the post-workout collection. Its compact black and orange tub sits alongside the pre-workout and whey protein products.']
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
    $uploaded = wp_upload_bits("$slug.webp", null, file_get_contents(get_template_directory()."/assets/$slug.webp"));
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

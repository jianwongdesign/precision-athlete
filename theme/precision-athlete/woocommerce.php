<?php get_header(); ?>
<main class="frame section commerce" id="main">
<?php if (is_product()): while (have_posts()): the_post(); global $product; ?>
<a class="back" href="<?php echo esc_url(pa_shop()); ?>">← All products</a>
<?php wc_print_notices(); ?>
<div class="product-detail"><div class="detail-gallery"><?php echo $product->get_image('large'); ?>
<?php foreach ($product->get_gallery_image_ids() as $image_id) { echo wp_get_attachment_image($image_id,'large'); } ?></div>
<section><span class="eyebrow"><i></i><?php echo wp_kses_post(wc_get_product_category_list($product->get_id(),', ')); ?></span>
<h1><?php the_title(); ?></h1><div class="deck"><?php echo wp_kses_post(wpautop($product->get_short_description())); ?></div>
<?php if ($product->get_price_html()): ?><div class="price"><?php echo wp_kses_post($product->get_price_html()); ?></div><?php endif; ?>
<?php woocommerce_template_single_add_to_cart(); ?>
<div class="detail-copy"><h2>Product overview</h2><?php the_content(); ?></div>
<?php if ($product->has_attributes()) { wc_display_product_attributes($product); } ?>
</section></div>
<?php endwhile; else: ?>
<div class="section-head"><div><span class="eyebrow"><i></i> Precision Athlete</span><h1><?php echo is_shop() ? 'Shop nutrition' : esc_html(single_term_title('',false)); ?><span class="orange">.</span></h1></div></div>
<nav class="filters" aria-label="Product categories"><a <?php if (is_shop()) echo 'aria-current="page"'; ?> href="<?php echo esc_url(pa_shop()); ?>">All products</a><?php foreach (pa_categories() as $term): ?><a <?php if (is_product_category($term->term_id)) echo 'aria-current="page"'; ?> href="<?php echo esc_url(get_term_link($term)); ?>"><?php echo esc_html($term->name); ?></a><?php endforeach; ?></nav>
<?php if (have_posts()): ?><div class="product-grid"><?php while (have_posts()): the_post(); pa_card(wc_get_product(get_the_ID())); endwhile; ?></div><?php the_posts_pagination(); else: ?><p>No products in this collection yet.</p><?php endif; ?>
<?php endif; ?></main><?php get_footer(); ?>

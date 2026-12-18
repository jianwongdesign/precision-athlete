<?php get_header(); ?><main class="frame section" id="main"><?php if (have_posts()): while (have_posts()): the_post(); ?>
<?php if (function_exists('is_cart') && (is_cart() || is_checkout())): ?>
<section class="purchase-page" <?php if (is_cart() && get_option('pa_checkout_review')): $zone = new WC_Shipping_Zone(0); foreach ($zone->get_shipping_methods(true) as $rate) { if ($rate->id === 'flat_rate') { printf('data-demo-delivery="%s"', esc_attr($rate->get_option('cost'))); break; } } endif; ?>><a class="back" href="<?php echo esc_url(pa_shop()); ?>">← Continue shopping</a><h1><?php echo is_order_received_page() ? 'Order received' : esc_html(get_the_title()); ?><span class="orange">.</span></h1><?php if (get_option('pa_checkout_review')): ?><p class="review-note">Store preview · Sample prices and stock. Test orders only.</p><?php endif; the_content(); ?></section>
<?php elseif (function_exists('is_account_page') && is_account_page()): ?>
<section class="purchase-page native-portal"><a class="back" href="<?php echo esc_url(pa_shop()); ?>">← Continue shopping</a>
<?php if (!is_user_logged_in() && !is_wc_endpoint_url() && get_option('woocommerce_enable_myaccount_registration') === 'yes'):
    wc_print_notices();
    if (isset($_GET['sign-in'])): ?>
        <h1>Sign in<span class="orange">.</span></h1>
        <?php woocommerce_login_form(['redirect'=>wc_get_page_permalink('myaccount')]); ?>
        <a class="text-link" href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">Become an exclusive insider</a>
    <?php else: get_template_part('athlete-club'); endif;
else: ?><h1>Member portal<span class="orange">.</span></h1><?php the_content(); endif; ?></section>
<?php elseif (is_singular()): ?><article class="editorial"><div><a class="back" href="<?php echo esc_url(is_single() ? pa_page('field-notes') : home_url('/')); ?>"><?php echo is_single() ? '← Field notes' : '← Home'; ?></a><h1><?php the_title(); ?><span class="orange">.</span></h1><?php if (has_excerpt()): ?><p class="deck"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?></div><div class="prose"><?php the_content(); ?><?php if (is_page('field-notes')) { pa_note_cards(-1); } elseif (is_page('our-approach') || is_single()) { ?><a class="button dark" href="<?php echo esc_url(pa_shop()); ?>">Explore the range <?php pa_arrow(); ?></a><?php } ?></div></article>
<?php else: ?><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php endif; endwhile; the_posts_pagination(); else: ?><h1>Page unavailable.</h1><a href="<?php echo esc_url(home_url('/')); ?>">Return home</a><?php endif; ?></main><?php get_footer(); ?>

<!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#10100f"><link rel="icon" href="<?php echo esc_url(pa_asset('emblem.png')); ?>"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>
<header class="mast"><div class="frame mast-inner">
<a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><?php pa_brand(); ?></a>
<button class="menu-toggle" aria-controls="main-nav" aria-expanded="false">Menu <i aria-hidden="true"></i></button>
<nav id="main-nav" class="main-nav" aria-label="Main navigation"><?php if (has_nav_menu('primary')) { wp_nav_menu(['theme_location'=>'primary','container'=>false,'depth'=>1]); } else { pa_nav(); } ?></nav>
<?php if (function_exists('WC') && WC()->cart && !WC()->cart->is_empty()): ?><a class="header-shop" href="<?php echo esc_url(wc_get_cart_url()); ?>">Cart (<?php echo (int)WC()->cart->get_cart_contents_count(); ?>)</a><?php else: ?><a class="header-shop" href="<?php echo esc_url(pa_shop()); ?>">Shop the range <?php pa_arrow(true); ?></a><?php endif; ?>
</div></header>

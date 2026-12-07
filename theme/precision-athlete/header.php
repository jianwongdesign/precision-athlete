<!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#10100f"><link rel="icon" href="<?php echo esc_url(pa_asset('emblem.png')); ?>"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>
<header class="mast" id="site-top" tabindex="-1"><div class="frame mast-inner">
<a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><?php pa_brand(); ?></a>
<button class="menu-toggle" aria-controls="main-nav" aria-expanded="false">Menu <i aria-hidden="true"></i></button>
<nav id="main-nav" class="main-nav" aria-label="Main navigation"><?php if (has_nav_menu('primary')) { wp_nav_menu(['theme_location'=>'primary','container'=>false,'depth'=>1]); } else { pa_nav(); } ?></nav>
<?php if (function_exists('WC') && WC()->cart): ?><a class="header-shop cart-link" href="<?php echo esc_url(wc_get_cart_url()); ?>">Cart (<span data-cart-count><?php echo (int)WC()->cart->get_cart_contents_count(); ?></span>)</a><?php endif; ?>
</div></header>

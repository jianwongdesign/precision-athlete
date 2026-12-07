<div class="frame mast-inner">
<a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><?php pa_brand(); ?></a>
<button class="menu-toggle" aria-controls="main-nav" aria-expanded="false">Menu <i aria-hidden="true"></i></button>
<nav id="main-nav" class="main-nav" aria-label="Main navigation"><?php if (has_nav_menu('primary')) { wp_nav_menu(['theme_location'=>'primary','container'=>false,'depth'=>1]); } else { pa_nav(); } ?></nav>
<?php if (function_exists('WC') && WC()->cart): ?><a class="header-shop cart-link" href="<?php echo esc_url(wc_get_cart_url()); ?>">Cart (<span data-cart-count><?php echo (int)WC()->cart->get_cart_contents_count(); ?></span>)</a><?php endif; ?>
</div>

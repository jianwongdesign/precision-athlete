<div class="frame mast-inner">
<a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><?php pa_brand(); ?></a>
<button class="menu-toggle" aria-controls="main-nav" aria-expanded="false">Menu <i aria-hidden="true"></i></button>
<nav id="main-nav" class="main-nav" aria-label="Main navigation"><?php if (has_nav_menu('primary')) { wp_nav_menu(['theme_location'=>'primary','container'=>false,'depth'=>1]); } else { pa_nav(); } ?>
<?php if (function_exists('wc_get_page_permalink')): ?><a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">Member portal</a><?php endif; ?>
</nav>
<?php if (function_exists('WC') && WC()->cart): ?>
<a class="cart-link" href="<?php echo esc_url(wc_get_cart_url()); ?>">
    <span class="cart-link-label">Shopping cart, item count:</span>
    <svg class="cart-glyph" width="32" height="32" viewBox="0 0 32 32" fill="none" aria-hidden="true" focusable="false">
        <path d="M2.5 5h4l3.7 15h14.1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
        <path d="M7.7 9h19.1l-2.4 8H9.7" stroke="currentColor" stroke-width="2" stroke-linejoin="round"></path>
        <path d="M12.5 12.6h7" stroke="var(--orange)" stroke-width="2" stroke-linecap="round"></path>
        <circle cx="12" cy="25" r="2" fill="currentColor"></circle><circle cx="22.5" cy="25" r="2" fill="currentColor"></circle>
    </svg>
    <?php echo pa_cart_count_badge(); ?>
</a>
<?php endif; ?>
</div>

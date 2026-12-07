<!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#10100f"><link rel="icon" href="<?php echo esc_url(pa_asset('club-emblem.png')); ?>"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>
<?php if (!is_front_page()): ?>
<header class="mast" id="site-top" tabindex="-1"><?php get_template_part('masthead'); ?></header>
<?php endif; ?>

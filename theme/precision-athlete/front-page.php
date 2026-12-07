<?php get_header(); the_post(); $title = explode(' ', get_the_title()); $end = array_pop($title); ?>
<main id="main"><section class="hero">
<div class="hero-scene" aria-hidden="true"><div class="hero-photo"></div><div class="hero-shelf"></div><div class="hero-packs"><img src="<?php echo esc_url(pa_asset('pre-xion.webp')); ?>" alt=""><img src="<?php echo esc_url(pa_asset('iso-flexion.webp')); ?>" alt=""><img src="<?php echo esc_url(pa_asset('pro-glyxion.webp')); ?>" alt=""></div></div>
<div class="frame hero-inner"><div class="hero-copy"><span class="eyebrow light"><i></i> Performance nutrition</span>
<h1><?php echo esc_html(implode(' ',$title)); ?> <em><?php echo esc_html($end); ?></em></h1>
<p><?php echo esc_html(get_the_excerpt()); ?></p><a class="button hot" href="<?php echo esc_url(pa_shop()); ?>">Shop nutrition <?php pa_arrow(); ?></a>
</div></div></section>
<div class="discipline"><div class="frame discipline-inner"><span>Fuel</span><i>/</i><span>Perform</span><i>/</i><span>Recover</span><i>/</i><span>Live longer</span></div></div>
<section class="section frame" id="lineup"><div class="section-head"><div><span class="eyebrow"><i></i> Sports nutrition</span><h2>The lineup<span class="orange">.</span></h2></div><a class="text-link" href="<?php echo esc_url(pa_shop()); ?>">Explore all products <?php pa_arrow(true); ?></a></div>
<div class="product-grid"><?php if (function_exists('wc_get_products')) { foreach (wc_get_products(['status'=>'publish','visibility'=>'visible','limit'=>3,'orderby'=>'menu_order','order'=>'ASC']) as $item) { pa_card($item); } } ?></div></section>
<?php if (trim(get_the_content())): ?><section class="frame prose"><?php the_content(); ?></section><?php endif; ?>
<section class="field-band"><div class="frame field-layout"><div><span class="eyebrow light"><i></i> The journal</span><h2>Field notes<span class="orange">.</span></h2></div><?php pa_note_cards(); ?></div></section></main><?php get_footer(); ?>

<?php get_header(); the_post(); $title = explode('. ', get_the_title(), 2); ?>
<header class="hero" id="site-top" tabindex="-1">
<div class="mast"><?php get_template_part('masthead'); ?></div>
<div class="hero-stage">
<div class="hero-scene" aria-hidden="true"><div class="hero-photo"></div><div class="hero-shelf"></div><div class="hero-packs"><img src="<?php echo esc_url(pa_asset('pre-xion.webp')); ?>" alt=""><img src="<?php echo esc_url(pa_asset('iso-flexion.webp')); ?>" alt=""><img src="<?php echo esc_url(pa_asset('gly-xion.webp')); ?>" alt=""></div></div>
<div class="frame hero-inner"><div class="hero-copy">
<h1><?php echo esc_html($title[0]); ?><?php if (isset($title[1])): ?>. <em><?php echo esc_html($title[1]); ?></em><?php endif; ?></h1>
<p><?php echo esc_html(get_the_excerpt()); ?></p><a class="button hot" href="<?php echo esc_url(pa_shop()); ?>">Shop nutrition <?php pa_arrow(); ?></a>
</div></div></div>
<div class="discipline"><div class="frame discipline-inner"><span>Fuel</span><i>/</i><span>Perform</span><i>/</i><span>Recover</span><i>/</i><span>Evolve</span></div></div>
</header>
<main id="main"><section id="lineup"><div class="section frame"><div class="section-head"><div><h2>The Precision Series<span class="orange">.</span></h2></div><a class="text-link" href="<?php echo esc_url(pa_shop()); ?>">Discover the Range <?php pa_arrow(true); ?></a></div>
<p class="series-intro">Purposefully formulated. Built around performance.</p>
<div class="product-grid"><?php if (function_exists('wc_get_products')) { foreach (wc_get_products(['status'=>'publish','visibility'=>'visible','limit'=>3,'orderby'=>'menu_order','order'=>'ASC']) as $item) { pa_card($item); } } ?></div>
<?php pa_sample_note(); ?></div></section>
<section id="quality" aria-labelledby="quality-title"><div class="frame section">
<p class="eyebrow">The Precision Standard</p>
<h2 id="quality-title">Not just claims. Accountability<span class="orange">.</span></h2>
<div class="quality-grid">
<?php foreach ([
    'formula'=>['Transparent Formulations', 'Know what goes into every serving.'],
    'testing'=>['Quality & Testing', 'Transparency through documented testing.'],
    'training'=>['Athlete Driven', 'Built around real training demands.'],
    'shield'=>['Accessible Excellence', 'Premium nutrition without unnecessary premiums.'],
] as $icon => [$title, $copy]): ?>
    <div><?php pa_icon($icon); ?><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($copy); ?></p></div>
<?php endforeach; ?>
</div></div></section>
<?php if (trim(get_the_content())): ?><section class="frame prose"><?php the_content(); ?></section><?php endif; ?>
<section class="field-band"><div class="frame field-layout"><div><h2>Field notes<span class="orange">.</span></h2></div><?php pa_note_cards(); ?></div></section></main><?php get_footer(); ?>

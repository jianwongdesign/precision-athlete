<?php get_header(); the_post(); ?>
<main id="main">
    <section class="story-mast"><div class="frame story-mast-grid">
        <div><h1><?php the_title(); ?><span class="orange">.</span></h1><p><?php echo esc_html(get_the_excerpt()); ?></p></div>
        <div class="story-portrait" aria-hidden="true"></div>
    </div></section>
    <div class="frame story-body">
        <article class="reading-copy"><?php the_content(); ?></article>
        <aside class="story-range" aria-label="Browse the range"><h2>The lineup<span class="orange">.</span></h2>
            <?php if (function_exists('wc_get_products')): foreach (wc_get_products(['status'=>'publish','visibility'=>'visible','limit'=>3,'orderby'=>'menu_order','order'=>'ASC']) as $item): ?>
            <a href="<?php echo esc_url($item->get_permalink()); ?>"><?php echo $item->get_image('thumbnail',['loading'=>'lazy','alt'=>'']); ?><span><?php echo esc_html($item->get_name()); ?></span><?php pa_arrow(true); ?></a>
            <?php endforeach; endif; ?>
        </aside>
    </div>
</main><?php get_footer(); ?>

<?php get_header(); the_post(); ?>
<main id="main" class="frame article-page">
    <a class="back" href="<?php echo esc_url(pa_page('field-notes')); ?>">← Field notes</a>
    <article>
        <header class="article-heading"><h1><?php the_title(); ?><span class="orange">.</span></h1><?php if (has_excerpt()): ?><p><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?></header>
        <div class="article-columns">
            <div class="reading-copy"><?php the_content(); ?></div>
            <?php $related = get_posts(['category_name'=>'field-notes','post__not_in'=>[get_the_ID()],'posts_per_page'=>2,'orderby'=>'ID','order'=>'ASC']);
            if ($related): ?><aside class="article-next"><h2>Keep reading</h2>
                <?php foreach ($related as $story): ?><a href="<?php echo esc_url(get_permalink($story)); ?>"><span><?php echo esc_html($story->post_title); ?></span><?php pa_arrow(true); ?></a><?php endforeach; ?>
                <a href="<?php echo esc_url(pa_page('field-notes')); ?>">All field notes <?php pa_arrow(); ?></a>
            </aside><?php endif; ?>
        </div>
    </article>
</main><?php get_footer(); ?>

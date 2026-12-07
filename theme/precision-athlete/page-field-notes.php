<?php get_header(); the_post(); $entries = pa_notes(-1); ?>
<main id="main" class="frame journal">
    <header class="journal-intro"><h1><?php the_title(); ?><span class="orange">.</span></h1><p><?php echo esc_html(get_the_excerpt()); ?></p></header>
    <?php the_content(); ?>
    <?php if ($entries): $lead = array_shift($entries); ?>
    <a class="journal-feature" href="<?php echo esc_url(get_permalink($lead)); ?>">
        <div class="journal-art" aria-hidden="true"><?php foreach (['pre-xion','iso-flexion','pro-glyxion'] as $pack): ?><img src="<?php echo esc_url(pa_asset($pack.'.webp')); ?>" alt=""><?php endforeach; ?></div>
        <div class="journal-lead"><h2><?php echo esc_html($lead->post_title); ?></h2><p><?php echo esc_html($lead->post_excerpt); ?></p><span class="read-story">Read article <?php pa_arrow(); ?></span></div>
    </a>
    <?php if ($entries): ?><div class="journal-grid"><?php foreach ($entries as $entry): ?>
        <a class="journal-entry" href="<?php echo esc_url(get_permalink($entry)); ?>"><h2><?php echo esc_html($entry->post_title); ?></h2><p><?php echo esc_html($entry->post_excerpt); ?></p><span class="read-story">Read article <?php pa_arrow(); ?></span></a>
    <?php endforeach; ?></div><?php endif; else: ?><p>New articles will appear here.</p><?php endif; ?>
</main><?php get_footer(); ?>

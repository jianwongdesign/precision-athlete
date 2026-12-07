<?php get_header(); ?>
<main class="frame section" id="main">
    <?php while (have_posts()): the_post(); ?>
    <section class="purchase-page">
        <a class="back" href="<?php echo esc_url(pa_shop()); ?>">← Continue shopping</a>
        <h1>Athlete Club rewards<span class="orange">.</span></h1>
        <div class="review-columns credit-layout">
            <?php pa_club_panel(); ?>
            <div class="review-panel credit-guide"><?php the_content(); ?></div>
        </div>
    </section>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>

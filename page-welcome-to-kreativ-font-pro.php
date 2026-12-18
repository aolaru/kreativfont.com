<?php
/** Keep SureCart's order confirmation context on the published welcome page. */
if ( ! defined( 'DONOTCACHEPAGE' ) ) {
    define( 'DONOTCACHEPAGE', true );
}
nocache_headers();
header( 'X-Robots-Tag: noindex, nofollow', true );

get_header();
?>
<div class="kreativ-page-shell">
    <?php while ( have_posts() ) : the_post(); ?>
        <article class="kreativ-page-content kreativ-pro-welcome" aria-labelledby="kreativ-pro-welcome-title">
            <h1 class="kreativ-page-title" id="kreativ-pro-welcome-title"><?php the_title(); ?></h1>
            <?php the_content(); ?>
        </article>
    <?php endwhile; ?>
</div>
<?php get_footer(); ?>

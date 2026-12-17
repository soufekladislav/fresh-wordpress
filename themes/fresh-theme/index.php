<?php
if (!defined('ABSPATH')) { exit; }
get_header();
if (have_posts()) :
    while (have_posts()) : the_post(); ?>
        <article <?php post_class(); ?>>
        <?php if (!is_front_page()) : ?><h1><?php if (!is_singular()) : ?><a href="<?php the_permalink(); ?>"><?php endif; ?><?php the_title(); ?><?php if (!is_singular()) : ?></a><?php endif; ?></h1><?php endif; ?>
        <?php $image = get_post_meta(get_the_ID(), '_fresh_builder_image_url', true); if ($image) : ?><img class="fresh-featured-image" src="<?php echo esc_url($image); ?>" alt="" loading="lazy"><?php elseif (has_post_thumbnail()) : the_post_thumbnail('large'); endif; ?>
        <?php if (is_singular()) { the_content(); wp_link_pages(); if (comments_open() || get_comments_number()) { comments_template(); } } else { the_excerpt(); } ?>
        </article>
    <?php endwhile; the_posts_pagination();
else : ?><p>Obsah zatím není k dispozici.</p><?php endif;
get_footer();

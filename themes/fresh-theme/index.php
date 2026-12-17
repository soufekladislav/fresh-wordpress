<?php
if (!defined('ABSPATH')) { exit; }
get_header();
if (have_posts()) :
    while (have_posts()) : the_post(); ?>
        <?php $composed = is_page() && has_block('core/group') && strpos(get_post_field('post_content', get_the_ID()), 'fresh-p0-page') !== false; ?>
        <article <?php post_class($composed ? 'fresh-composed-page' : ''); ?>>
        <?php if (!is_front_page() && !$composed) : ?><h1><?php if (!is_singular()) : ?><a href="<?php the_permalink(); ?>"><?php endif; ?><?php the_title(); ?><?php if (!is_singular()) : ?></a><?php endif; ?></h1><?php endif; ?>
        <?php $image = get_post_meta(get_the_ID(), '_fresh_builder_image_url', true); if (!$composed && $image) : ?><img class="fresh-featured-image" src="<?php echo esc_url($image); ?>" alt="" loading="lazy"><?php elseif (!$composed && has_post_thumbnail()) : the_post_thumbnail('large'); endif; ?>
        <?php if (is_singular()) { the_content(); wp_link_pages(); if (!$composed && (comments_open() || get_comments_number())) { comments_template(); } } else { the_excerpt(); } ?>
        </article>
    <?php endwhile; the_posts_pagination();
else : ?><p>Obsah zatím není k dispozici.</p><?php endif;
get_footer();

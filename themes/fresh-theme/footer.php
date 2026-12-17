<?php if (!defined('ABSPATH')) { exit; } ?></main>
<footer class="fresh-footer"><div class="fresh-wrap fresh-footer-grid">
<div><?php if (get_option('fresh_builder_logo_url')) { ?><a href="<?php echo esc_url(home_url('/')); ?>" class="fresh-footer-brand"><img src="<?php echo esc_url(get_option('fresh_builder_logo_url')); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>"></a><?php } else { ?><strong><?php bloginfo('name'); ?></strong><?php } ?><p><?php bloginfo('description'); ?></p></div>
<?php if (has_nav_menu('primary')) { ?><nav aria-label="Navigace v patičce"><?php wp_nav_menu(['theme_location'=>'primary','container'=>false,'menu_class'=>'fresh-footer-menu','fallback_cb'=>false]); ?></nav><?php } ?>
<div class="fresh-footer-links"><?php foreach (['kontakt'=>'Kontakt','o-nas'=>'O nás','ochrana-osobnich-udaju'=>'Ochrana osobních údajů','vseobecne-obchodni-podminky'=>'Obchodní podmínky'] as $slug=>$label) { $page=get_page_by_path($slug); if ($page && $page->post_status === 'publish') { ?><a href="<?php echo esc_url(get_permalink($page)); ?>"><?php echo esc_html($label); ?></a><?php } } ?></div>
</div></footer><?php wp_footer(); ?></body></html>

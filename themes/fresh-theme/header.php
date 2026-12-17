<?php if (!defined('ABSPATH')) { exit; } ?><!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head><body <?php body_class(); ?>><?php wp_body_open(); ?>
<header class="fresh-header"><div class="fresh-wrap fresh-bar">
<?php if (get_option('fresh_builder_logo_url')) { ?><a class="fresh-brand" href="<?php echo esc_url(home_url('/')); ?>"><img class="fresh-logo" src="<?php echo esc_url(get_option('fresh_builder_logo_url')); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>"></a><?php } elseif (has_custom_logo()) { the_custom_logo(); } else { ?><a class="fresh-brand" href="<?php echo esc_url(home_url('/')); ?>"><?php bloginfo('name'); ?></a><?php } ?>
<button type="button" class="fresh-menu-toggle" data-fresh-menu aria-controls="fresh-navigation" aria-expanded="false">Menu</button>
<nav class="fresh-navigation" id="fresh-navigation" aria-label="Hlavní navigace"><?php wp_nav_menu(['theme_location'=>'primary','container'=>false,'menu_class'=>'fresh-menu','fallback_cb'=>'wp_page_menu']); ?></nav>
<div class="fresh-header-actions">
<?php $contact = get_page_by_path('kontakt'); if ($contact && $contact->post_status === 'publish') { ?><a class="fresh-header-cta" href="<?php echo esc_url(get_permalink($contact)); ?>">Konzultace zdarma</a><?php } ?>
<?php if (function_exists('wc_get_page_id') && wc_get_page_id('myaccount') > 0) { ?><a class="fresh-header-account" href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">Můj účet</a><?php } ?>
<?php if (function_exists('wc_get_cart_url') && function_exists('wc_get_page_id') && wc_get_page_id('cart') > 0) { ?><a class="fresh-header-account" href="<?php echo esc_url(wc_get_cart_url()); ?>">Košík</a><?php } ?>
</div></div></header><main class="fresh-wrap fresh-main" id="main">

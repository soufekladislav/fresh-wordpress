<?php
if (!defined('ABSPATH')) { exit; }
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo');
    add_theme_support('woocommerce');
    add_theme_support('responsive-embeds');
    register_nav_menus(['primary' => 'Hlavní navigace']);
});
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('fresh-design', get_template_directory_uri() . '/assets/fresh-design-v1.css', [], '1.0.0');
    wp_enqueue_style('fresh-theme', get_stylesheet_uri(), ['fresh-design'], '0.1.0-alpha.1');
    wp_enqueue_script('fresh-menu', get_template_directory_uri() . '/assets/menu.js', [], '0.1.0-alpha.1', true);
});

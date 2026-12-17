<?php
/**
 * Plugin Name: Fresh Builder – pilot pro DEV
 * Description: První instalační návrh Fresh Crackers pro čistý testovací WordPress.
 * Version: 0.1.0-alpha.1
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Text Domain: fresh-builder
 */
if (!defined('ABSPATH')) { exit; }
define('FRESH_BUILDER_VERSION', '0.1.0-alpha.1');

function fb_shortcode_exists() { return shortcode_exists('ar_live'); }
add_action('admin_menu', function () { add_management_page('Fresh Builder – pilot', 'Fresh Builder – pilot', 'manage_options', 'fresh-builder', 'fb_admin_page'); });
function fb_admin_page() {
    if (!current_user_can('manage_options')) { wp_die('Nedostatečné oprávnění.'); }
    $result = get_transient('fb_pilot_result_' . get_current_user_id());
    delete_transient('fb_pilot_result_' . get_current_user_id());
    echo '<div class="wrap"><h1>Fresh Builder – pilot pro DEV</h1><p>Tento prototyp vytvoří testovací úvodní stránku. Pro komunitní stránky použijte průvodce Fresh Community. Neimportuje produkční data, produkty, obsah Elementoru ani obrázky. Není určen pro produkci.</p>';
    if (is_array($result)) { echo '<div class="notice notice-info"><p>' . esc_html(implode(' ', $result)) . '</p></div>'; }
    echo '<h2>Kontrola</h2><ul><li>Šablona Fresh Theme: ' . esc_html(get_template() === 'fresh-theme' ? 'aktivní' : 'není aktivní') . '</li><li>Fresh Community: ' . esc_html(fb_shortcode_exists() ? 'zjištěna' : 'chybí – komunitu nainstalujte samostatně') . '</li></ul>';
    echo '<p>Instalace nevypíná Elementor, neaktivuje šablonu a existující stránky ani menu nepřepisuje. Nezakládá objednávky ani uživatele.</p><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('fb_run_pilot'); echo '<input type="hidden" name="action" value="fb_run_pilot"><label><input type="checkbox" name="dev_confirm" value="1" required> Potvrzuji, že jde o testovací web.</label><p><button class="button button-primary">Připravit pilot</button></p></form></div>';
}
add_action('admin_post_fb_run_pilot', function () {
    if (!current_user_can('manage_options')) { wp_die('Nedostatečné oprávnění.'); }
    check_admin_referer('fb_run_pilot');
    if (empty($_POST['dev_confirm'])) { wp_die('Potvrďte testovací web.'); }
    $messages = [];
    $home = get_page_by_path('fresh-pilot', OBJECT, 'page');
    if (!$home) {
        $id = wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_name'=>'fresh-pilot','post_title'=>'Fresh Crackers – pilot','post_content'=>'[fresh_builder_home]'], true);
        if (is_wp_error($id)) { $messages[] = 'Úvodní stránku se nepodařilo vytvořit.'; }
        else { $home = get_post($id); update_post_meta($id, '_fresh_builder_pilot', '1'); $messages[] = 'Vytvořena pilotní stránka.'; }
    } elseif (get_post_meta($home->ID, '_fresh_builder_pilot', true) !== '1') { $home = null; $messages[] = 'Adresa fresh-pilot už existuje; ponechána beze změny.'; }
    else { $messages[] = 'Pilotní stránka již existuje.'; }
    if ($home && (int) get_option('page_on_front') === 0) { update_option('show_on_front', 'page'); update_option('page_on_front', $home->ID); $messages[] = 'Pilot nastaven jako úvodní stránka.'; }
    elseif ($home && (int) get_option('page_on_front') !== (int) $home->ID) { $messages[] = 'Existující úvodní stránka ponechána.'; }
    $messages[] = 'Komunitní stránky spravuje průvodce Fresh Community.';
    set_transient('fb_pilot_result_' . get_current_user_id(), $messages, MINUTE_IN_SECONDS);
    wp_safe_redirect(admin_url('tools.php?page=fresh-builder')); exit;
});
add_shortcode('fresh_builder_home', function () {
    $out = '<section class="fresh-hero"><h1>Podnikejme společně.</h1><p>Informace, zkušenosti a kontakty pro vaše podnikání.</p>';
    if (shortcode_exists('fresh_advisor_button')) { $out .= do_shortcode('[fresh_advisor_button]'); }
    $out .= '</section><section class="fresh-section"><h2>Co právě řešíte?</h2><div class="fresh-grid">';
    foreach (['Získávání zákazníků','Data a průzkumy','Automatizace','Online podnikání','Finance a dotace','Rozvoj firmy'] as $label) { $out .= '<div class="fresh-card"><strong>' . esc_html($label) . '</strong></div>'; }
    $out .= '</div></section><section class="fresh-section"><h2>Fresh Business</h2><p>Propojujeme podnikatele, informace a zkušenosti.</p>';
    $page = get_page_by_path('komunita', OBJECT, 'page');
    if ($page && fb_shortcode_exists()) { $out .= '<a class="fresh-button" href="' . esc_url(get_permalink($page)) . '">Otevřít komunitu</a>'; }
    return $out . '</section>';
});

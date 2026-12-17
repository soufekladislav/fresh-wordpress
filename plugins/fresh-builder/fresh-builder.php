<?php
/**
 * Plugin Name: Fresh Builder – Fresh Crackers DEV
 * Description: První instalace obsahu a struktury Fresh Crackers na testovací WordPress.
 * Version: 0.2.0-beta.4
 * Requires at least: 6.4
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) { exit; }
define('FRESH_BUILDER_VERSION', '0.2.0-beta.4');
require_once __DIR__ . '/p0.php';
function fb_site_data() {
    $data = json_decode(file_get_contents(__DIR__ . '/site-data.json'), true);
    return is_array($data) ? $data : [];
}
function fb_rewrite_links($html) {
    return preg_replace_callback('~https?://(?:www\\.)?freshcrackers\\.cz/([^"\\s<>]*)~i', function ($m) {
        return strpos($m[1], 'wp-content/') === 0 ? $m[0] : home_url('/') . $m[1];
    }, $html);
}
function fb_import_one($type, $item) {
    $slug = sanitize_title($item['slug']);
    if (!$slug || empty($item['title'])) { return 'Přeskočen záznam bez názvu nebo adresy.'; }
    $existing = get_page_by_path($slug, OBJECT, $type);
    if ($existing) { return ''; }
    $content = fb_rewrite_links($item['content'] ?? '');
    if ($type === 'page' && $slug === 'kontakt') { $content .= "\n[fresh_builder_contact]"; }
    $id = wp_insert_post(['post_type'=>$type, 'post_name'=>$slug, 'post_title'=>sanitize_text_field($item['title']), 'post_content'=>$content, 'post_excerpt'=>fb_rewrite_links($item['excerpt'] ?? ''), 'post_status'=>'publish'], true);
    if (is_wp_error($id)) { return 'Nepodařilo se vytvořit: ' . $item['title']; }
    update_post_meta($id, '_fresh_builder_source_id', (int)($item['source_id'] ?? 0));
    update_post_meta($id, '_fresh_builder_managed', '0.2.0-beta.4');
    $image = esc_url_raw($item['image'] ?? '');
    if ($image && in_array(wp_parse_url($image, PHP_URL_HOST), ['freshcrackers.cz','www.freshcrackers.cz'], true)) { update_post_meta($id, '_fresh_builder_image_url', $image); }
    $taxonomy = $type === 'product' ? 'product_cat' : ($type === 'post' ? 'category' : '');
    if ($taxonomy && taxonomy_exists($taxonomy)) {
        $ids=[];
        foreach ($item['categories'] ?? [] as $cat) {
            $term = term_exists(sanitize_title($cat['slug']), $taxonomy);
            if (!$term) { $term = wp_insert_term(sanitize_text_field($cat['name']), $taxonomy, ['slug'=>sanitize_title($cat['slug'])]); }
            if (!is_wp_error($term) && $term) { $ids[] = (int)(is_array($term) ? $term['term_id'] : $term); }
        }
        if ($ids) { wp_set_object_terms($id, $ids, $taxonomy); }
    }
    if ($type === 'product') {
        wp_set_object_terms($id, 'simple', 'product_type');
        update_post_meta($id, '_regular_price', wc_format_decimal($item['regular_price'] ?? ''));
        update_post_meta($id, '_sale_price', wc_format_decimal($item['sale_price'] ?? ''));
        $price = ($item['sale_price'] ?? '') !== '' ? $item['sale_price'] : ($item['regular_price'] ?? '');
        update_post_meta($id, '_price', wc_format_decimal($price));
        update_post_meta($id, '_virtual', 'yes');
        update_post_meta($id, '_stock_status', 'instock');
        if (!empty($item['sku']) && !wc_get_product_id_by_sku($item['sku'])) { update_post_meta($id, '_sku', sanitize_text_field($item['sku'])); }
        if (function_exists('wc_delete_product_transients')) { wc_delete_product_transients($id); }
    }
    return '';
}
function fb_create_page($slug, $title, $content) {
    $page = get_page_by_path($slug, OBJECT, 'page');
    if ($page) { return (int)$page->ID; }
    $id = wp_insert_post(['post_type'=>'page','post_name'=>$slug,'post_title'=>$title,'post_content'=>$content,'post_status'=>'publish'], true);
    if (is_wp_error($id)) { return 0; }
    update_post_meta($id, '_fresh_builder_managed', FRESH_BUILDER_VERSION);
    return (int)$id;
}
function fb_setup_structure($site) {
    if (!get_option('fresh_builder_logo_url')) { update_option('fresh_builder_logo_url', 'https://www.freshcrackers.cz/wp-content/uploads/2023/10/logo-FreshCrackers.png'); }
    foreach ($site['landing'] as $page) {
        $html = '<p>' . esc_html($page['intro']) . '</p><ul>';
        foreach ($page['links'] as $link) { $html .= '<li><a href="' . esc_url(home_url('/' . $link['slug'] . '/')) . '">' . esc_html($link['title']) . '</a></li>'; }
        fb_create_page($page['slug'], $page['title'], $html . '</ul>');
    }
    $home = get_page_by_path('fresh-pilot', OBJECT, 'page');
    $home_id = $home ? (int)$home->ID : fb_create_page('fresh-pilot', 'Domů', '[fresh_builder_home]');
    if (!$home || get_post_meta($home_id, '_fresh_builder_pilot', true) === '1' || get_post_meta($home_id, '_fresh_builder_managed', true)) {
        if ((int)get_option('page_on_front') === 0 || (int)get_option('page_on_front') === $home_id) { update_option('show_on_front', 'page'); update_option('page_on_front', $home_id); }
    }
    $magazine = fb_create_page('magazin', 'Magazín a Dogmata', '[fresh_builder_magazine]');
    $locations = get_theme_mod('nav_menu_locations', []);
    if (empty($locations['primary'])) {
        $menu = wp_get_nav_menu_object('Fresh Crackers – hlavní');
        $menu_id = $menu ? (int)$menu->term_id : wp_create_nav_menu('Fresh Crackers – hlavní');
        if (!is_wp_error($menu_id)) {
            $items = wp_get_nav_menu_items($menu_id); $targets = [];
            foreach ($items ?: [] as $item) { $targets[] = (int)$item->object_id; }
            foreach (['sluzby'=>'Podnikání', 'fresh-business'=>'Fresh Business', 'prilezitosti'=>'Příležitosti', 'magazin'=>'Magazín', 'nastroje'=>'Nástroje'] as $slug=>$label) {
                $page = get_page_by_path($slug, OBJECT, 'page');
                if ($page && !in_array((int)$page->ID, $targets, true)) { wp_update_nav_menu_item($menu_id, 0, ['menu-item-title'=>$label,'menu-item-object'=>'page','menu-item-object-id'=>$page->ID,'menu-item-type'=>'post_type','menu-item-status'=>'publish']); }
            }
            $locations['primary']=$menu_id; set_theme_mod('nav_menu_locations', $locations);
        }
    }
}
function fb_home_link($slug, $label, $description = '') {
    $p = get_page_by_path($slug, OBJECT, 'page');
    if (!$p || $p->post_status !== 'publish') { return ''; }
    return '<a class="fresh-card" href="' . esc_url(get_permalink($p)) . '"><strong>' . esc_html($label) . '</strong><p>' . esc_html($description) . '</p></a>';
}
add_shortcode('fresh_builder_magazine', function () {
    $posts=get_posts(['numberposts'=>24,'post_status'=>'publish']); $out='<div class="fresh-grid">';
    foreach ($posts as $post) { $out.='<article class="fresh-card"><h2><a href="'.esc_url(get_permalink($post)).'">'.esc_html(get_the_title($post)).'</a></h2><p>'.esc_html(wp_trim_words(wp_strip_all_tags($post->post_content),22)).'</p></article>'; }
    return $out.'</div>';
});
add_shortcode('fresh_builder_home', function () {
    $out='<section class="fresh-hero"><img class="fresh-hero-image" src="https://www.freshcrackers.cz/wp-content/uploads/2023/10/uvod-predel_2560x800_FC-komunita2.jpg" alt="" loading="eager"><h1>Podnikejme společně.</h1><p>Informace, zkušenosti, kontakty a nástroje pro vaše podnikání.</p>';
    if (shortcode_exists('fresh_advisor_button')) { $out.=do_shortcode('[fresh_advisor_button]'); }
    $out.='</section><section class="fresh-section"><h2>S čím vám můžeme pomoci?</h2><div class="fresh-grid">';
    foreach ([['finance-a-dotace','Dotace a finance','Možnosti financování podnikání.'],['ziskavani-zakazniku','Získávání zákazníků','Marketing a obchodní příležitosti.'],['data-a-pruzkumy','Data a průzkumy','Informace pro lepší rozhodnutí.'],['automatizace','Automatizace','Ušetřete čas při každodenní práci.'],['online-podnikani','Online podnikání','Web, obsah a obchod.'],['rozvoj-firmy','Rozvoj firmy','Strategie a další krok vašeho podnikání.']] as $x) { $out.=fb_home_link($x[0],$x[1],$x[2]); }
    $out.='</div></section><section class="fresh-section"><h2>Podnikáme společně</h2><div class="fresh-grid">';
    foreach ([['fresh-business','Fresh Business','Podnikatelé, zkušenosti a spolupráce.'],['prilezitosti','Obchodní příležitosti','Propojení pro podnikání.'],['marketingova-kalkulacka','Dotazníky a průzkumy','Zapojte se a získejte informace.'],['magazin','Magazín a Dogmata','Názory a články pro podnikatele.'],['vydelavejte-s-nami','Vydělávejte s námi','Doporučování a partnerská spolupráce.']] as $x) { $out.=fb_home_link($x[0],$x[1],$x[2]); }
    return $out.'</div></section>';
});
add_action('admin_menu', function () { add_management_page('Fresh Builder', 'Fresh Builder', 'manage_options', 'fresh-builder', 'fb_admin_page'); });
function fb_admin_page() {
    if (!current_user_can('manage_options')) { wp_die('Nedostatečné oprávnění.'); }
    $site=fb_site_data();
    echo '<div class="wrap"><h1>Fresh Builder – Fresh Crackers</h1><p>Testovací instalace připraví novou úvodní stránku, navigaci, ' . esc_html(count($site['pages'] ?? [])) . ' původních stránek, ' . esc_html(count($site['posts'] ?? [])) . ' článků a při aktivním WooCommerce také produkty. Zdrojem obrázků je veřejný produkční web.</p>';
    echo '<p>Fresh Community, Fresh Advisor a Fresh Benchmarks musí být nainstalovány a nastaveny samostatně. Produkční účty, zprávy, objednávky a přístupové údaje neobsahuje. Složité Elementor formuláře a šablony je nutné doplnit.</p>';
    if (!class_exists('WooCommerce')) { echo '<div class="notice notice-warning"><p>WooCommerce není aktivní; instalátor se pokusí stáhnout a aktivovat oficiální plugin. Pokud se to nepodaří, produkty přeskočí a akci lze zopakovat.</p></div>'; }
    if (fb_p0_production()) { echo '<div class="notice notice-error"><p>Ostrý Fresh Crackers je chráněn. Tento balíček aplikujte pouze na DEV.</p></div></div>'; return; }
    echo '<h2>Přestavba Fresh Crackers – ' . esc_html(FRESH_BUILDER_VERSION) . '</h2><p>Máte již importovaný obsah? Nepouštějte znovu první instalaci. Vyberte stránky a aplikujte nové rozvržení. Původní obsah vybraných stránek se uloží; ID, URL, produkty, ceny a objednávky se nemění. Nevybrané stránky zůstanou beze změny.</p>';
    fb_p0_preview();
    echo '<p><label><input id="fb-confirm" type="checkbox"> Potvrzuji, že jde o testovací web, mám zálohu a souhlasím s nahrazením obsahu vybraných stránek.</label></p><button class="button button-primary" id="fb-p0">Aplikovat nový Fresh Crackers</button> <button class="button" id="fb-install">První instalace na prázdný web</button> <p id="fb-status" role="status" aria-live="polite"></p><div id="fb-log"></div></div>';
    wp_enqueue_script('fresh-builder-install', plugin_dir_url(__FILE__) . 'install.js', ['jquery'], FRESH_BUILDER_VERSION, true);
    wp_localize_script('fresh-builder-install', 'freshBuilder', ['url'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('fb_install_site')]);
}
add_shortcode('fresh_builder_contact', function () {
    $state = isset($_GET['fb_contact']) ? sanitize_key(wp_unslash($_GET['fb_contact'])) : '';
    $notice = $state === 'ok' ? '<p>Vaši zprávu jsme předali k odeslání. Děkujeme.</p>' : ($state === 'error' ? '<p>Zprávu se nepodařilo odeslat. Zkontrolujte údaje a zkuste to znovu.</p>' : '');
    return $notice . '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">' . wp_nonce_field('fb_contact', '_wpnonce', true, false) . '<input type="hidden" name="action" value="fb_contact"><p><label>Jméno<br><input type="text" name="name" required maxlength="120"></label></p><p><label>E-mail<br><input type="email" name="email" required maxlength="200"></label></p><p><label>Co pro vás můžeme udělat?<br><textarea name="message" required maxlength="4000" rows="6"></textarea></label></p><p>Údaje použijeme ke zpracování vaší poptávky. <a href="' . esc_url(home_url('/ochrana-osobnich-udaju/')) . '">Ochrana osobních údajů</a>.</p><p><button class="fresh-button" type="submit">Odeslat zprávu</button></p></form>';
});
function fb_contact_submit() {
    $target = get_page_by_path('kontakt', OBJECT, 'page');
    $redirect = $target ? get_permalink($target) : home_url('/');
    if (!isset($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'fb_contact')) { wp_safe_redirect(add_query_arg('fb_contact','error',$redirect)); exit; }
    $name = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    $message = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
    if (!$name || !is_email($email) || !$message || strlen($message) > 16000) { wp_safe_redirect(add_query_arg('fb_contact','error',$redirect)); exit; }
    $ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
    $rate_key = 'fb_contact_' . hash_hmac('sha256', $ip, wp_salt('nonce'));
    if (get_transient($rate_key)) { wp_safe_redirect(add_query_arg('fb_contact','error',$redirect)); exit; }
    set_transient($rate_key, 1, MINUTE_IN_SECONDS);
    $sent = wp_mail(get_option('admin_email'), 'Poptávka z webu Fresh Crackers', "Jméno: $name\nE-mail: $email\n\n$message", ['Reply-To: ' . $email]);
    wp_safe_redirect(add_query_arg('fb_contact', $sent ? 'ok' : 'error', $redirect)); exit;
}
add_action('admin_post_fb_contact', 'fb_contact_submit');
add_action('admin_post_nopriv_fb_contact', 'fb_contact_submit');
function fb_prepare_woocommerce() {
    if (class_exists('WooCommerce')) { return ''; }
    if (!current_user_can('install_plugins') || !current_user_can('activate_plugins')) { return 'WooCommerce nelze nainstalovat: chybí oprávnění.'; }
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/misc.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
    if (!file_exists(WP_PLUGIN_DIR . '/woocommerce/woocommerce.php')) {
        require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
        $info = plugins_api('plugin_information', ['slug'=>'woocommerce', 'fields'=>['sections'=>false]]);
        if (is_wp_error($info) || empty($info->download_link)) { return 'WooCommerce se nepodařilo stáhnout z WordPress.org.'; }
        $upgrader = new Plugin_Upgrader(new WP_Ajax_Upgrader_Skin());
        $result = $upgrader->install($info->download_link);
        if (is_wp_error($result) || !$result) { return 'WooCommerce se nepodařilo nainstalovat; nainstalujte jej a opakujte instalaci.'; }
    }
    $active = activate_plugin('woocommerce/woocommerce.php');
    if (is_wp_error($active)) { return 'WooCommerce se nepodařilo aktivovat: ' . $active->get_error_message(); }
    return 'WooCommerce byl připraven; produkty se importují v dalším kroku.';
}
add_action('wp_ajax_fb_install_site', function () {
    if (!current_user_can('manage_options')) { wp_send_json_error(['message'=>'Nedostatečné oprávnění.'], 403); }
    check_ajax_referer('fb_install_site','nonce');
    if (fb_p0_production()) { wp_send_json_error(['message'=>'Ostrý web je chráněn.'],403); }
    $site=fb_site_data(); if (empty($site['landing'])) { wp_send_json_error(['message'=>'Chybí obsahový balíček.']); }
    $phase=isset($_POST['phase']) ? sanitize_key(wp_unslash($_POST['phase'])) : 'pages';
    $offset=isset($_POST['offset']) ? max(0, (int)$_POST['offset']) : 0;
    $types=['pages'=>'page','posts'=>'post','products'=>'product'];
    if ($phase === 'dependencies') { $notice=fb_prepare_woocommerce(); wp_send_json_success(['done'=>false,'phase'=>'pages','offset'=>0,'message'=>'Zkontrolovány závislosti.','warnings'=>$notice ? [$notice] : []]); }
    if ($phase === 'structure') { $new_site = !get_page_by_path('fresh-pilot', OBJECT, 'page'); fb_setup_structure($site); $warnings = $new_site ? fb_p0_apply() : []; wp_send_json_success(['done'=>true,'message'=>'Hotovo. Zkontrolujte návazné pluginy a web.','warnings'=>$warnings]); }
    if (!isset($types[$phase])) { wp_send_json_error(['message'=>'Neznámý krok.']); }
    $items=$site[$phase] ?? []; $warnings=[];
    if ($phase === 'products' && !class_exists('WooCommerce')) { $offset=count($items); $warnings[]='Produkty přeskočeny – WooCommerce není aktivní.'; }
    else { foreach (array_slice($items,$offset,8) as $item) { $warning=fb_import_one($types[$phase],$item); if ($warning) { $warnings[]=$warning; } } $offset+=8; }
    $next=$phase; if ($offset>=count($items)) { $offset=0; $next=$phase==='pages'?'posts':($phase==='posts'?'products':'structure'); }
    wp_send_json_success(['done'=>false,'phase'=>$next,'offset'=>$offset,'message'=>'Zpracováno: '.$phase,'warnings'=>$warnings]);
});

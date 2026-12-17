<?php
// The installer emits native WP blocks. Content lives in post_content, not in a render callback.
if (!defined('ABSPATH')) { exit; }

function fb_p0_data() {
    $data = json_decode(file_get_contents(__DIR__ . '/packages/freshcrackers/p0.json'), true);
    return is_array($data['pages'] ?? null) ? $data['pages'] : [];
}
function fb_p0_block($name, $attributes, $html) {
    $attrs = $attributes ? ' ' . wp_json_encode($attributes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
    return '<!-- wp:' . $name . $attrs . " -->\n" . $html . "\n<!-- /wp:" . $name . " -->\n";
}
function fb_p0_group($class, $inner, $anchor = '') {
    $attrs = ['className'=>$class,'layout'=>['type'=>'default']];
    if ($anchor) { $attrs['anchor'] = $anchor; }
    return fb_p0_block('group', $attrs, '<div' . ($anchor ? ' id="' . esc_attr($anchor) . '"' : '') . ' class="wp-block-group ' . esc_attr($class) . '">' . "\n" . $inner . '</div>');
}
function fb_p0_heading($text, $level = 2) {
    $attrs = $level === 2 ? [] : ['level'=>$level];
    return fb_p0_block('heading', $attrs, '<h' . $level . ' class="wp-block-heading">' . esc_html($text) . '</h' . $level . '>');
}
function fb_p0_paragraph($text) {
    return fb_p0_block('paragraph', [], '<p>' . esc_html($text) . '</p>');
}
function fb_p0_buttons($links) {
    $inner = '';
    foreach ($links as $link) {
        if (empty($link[1])) { continue; }
        $inner .= fb_p0_block('button', [], '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url($link[1]) . '">' . esc_html($link[0]) . '</a></div>');
    }
    return $inner ? fb_p0_block('buttons', [], '<div class="wp-block-buttons">' . "\n" . $inner . '</div>') : '';
}
function fb_p0_image($url, $alt = '') {
    if (!$url || wp_parse_url($url, PHP_URL_HOST) !== 'www.freshcrackers.cz') { return ''; }
    return fb_p0_block('image', ['sizeSlug'=>'full','linkDestination'=>'none'], '<figure class="wp-block-image size-full"><img src="' . esc_url($url) . '" alt="' . esc_attr($alt) . '"/></figure>');
}
function fb_p0_shortcode($shortcode) { return fb_p0_block('shortcode', [], $shortcode); }
function fb_p0_page_url($slug) {
    $page = get_page_by_path($slug, OBJECT, 'page');
    return $page && $page->post_status === 'publish' ? get_permalink($page) : '';
}
function fb_p0_account_link() {
    if (function_exists('wc_get_page_permalink') && function_exists('wc_get_page_id') && wc_get_page_id('myaccount') > 0) {
        return [get_option('woocommerce_enable_myaccount_registration') === 'yes' ? 'Přihlásit se nebo vytvořit účet' : 'Přihlásit se', wc_get_page_permalink('myaccount')];
    }
    return get_option('users_can_register') ? ['Vytvořit účet', wp_registration_url()] : [];
}
function fb_p0_card($name, $text, $url = '', $image = '') {
    $body = fb_p0_image($image) . fb_p0_heading($name, 3) . fb_p0_paragraph($text);
    if ($url) { $body .= fb_p0_buttons([['Zjistit více', $url]]); }
    return fb_p0_group('fresh-p0-card', $body);
}
function fb_p0_cards($slugs, $pages) {
    $inner = '';
    $fallback = [
        'obchodnik'=>['Obchodník','Přístup k obchodnímu programu.'],
        'marketingova-kalkulacka'=>['Marketingová kalkulačka','Průzkumy a podklady pro plánování marketingu.'],
        'muj-pribeh'=>['Můj příběh','Zkušenosti Ladislava Šoufka a cesta Fresh Crackers.']
    ];
    foreach ($slugs as $slug) {
        $url = fb_p0_page_url($slug);
        if (!$url) { continue; }
        $page = $pages[$slug] ?? null;
        $item = $page ? [$page['title'],$page['intro']] : ($fallback[$slug] ?? [get_the_title(get_page_by_path($slug)), 'Prohlédněte si další informace.']);
        $inner .= fb_p0_card($item[0], $item[1], $url, $page['image'] ?? '');
    }
    return $inner ? fb_p0_group('fresh-p0-grid', $inner) : '';
}
function fb_p0_products($slugs) {
    if (!function_exists('wc_get_product')) { return ''; }
    $ids = [];
    foreach ($slugs as $slug) {
        $post = get_page_by_path($slug, OBJECT, 'product');
        if (!$post || $post->post_status !== 'publish') { continue; }
        $product = wc_get_product($post->ID);
        if ($product && $product->is_visible()) { $ids[] = (int)$post->ID; }
    }
    return $ids ? fb_p0_shortcode('[products ids="' . implode(',', $ids) . '" columns="3" limit="' . count($ids) . '" orderby="post__in"]') : '';
}
function fb_p0_references() {
    $root = 'https://www.freshcrackers.cz/wp-content/uploads/';
    $projects = [
        ['Čermák Rent','Půjčovna a firemní web','https://cermak-rent.cz/','2023/12/cermak.webp'],
        ['Adrenaline Race','Sportovní komunita a e-commerce','https://adrenalinerace.eu/','2026/05/adrenaline-web.jpg'],
        ['Fresh Develop','Stavební projekt','https://freshdevelop.cz/','2026/05/freshdevelop.jpg']
    ];
    $cards = '';
    foreach ($projects as $p) { $cards .= fb_p0_card($p[0], $p[1], $p[2], $root . $p[3]); }
    return fb_p0_group('fresh-p0-section fresh-p0-dark', fb_p0_heading('Projekty, na kterých pracujeme') . fb_p0_group('fresh-p0-grid', $cards));
}
function fb_p0_render($page, $pages) {
    $contact = fb_p0_page_url('kontakt') ?: 'mailto:info@freshcrackers.cz';
    $is_contact = !empty($page['contact']);
    $offers = fb_p0_products($page['offers'] ?? []);
    $account = fb_p0_account_link();
    $primary = [$page['action'], $is_contact ? '#fresh-contact' : $contact];
    $links = [$primary];
    if ($offers) { $links[] = ['Prohlédnout nabídku', '#fresh-offers']; }
    elseif ($account) { $links[] = $account; }
    $copy = fb_p0_heading($page['headline'], 1) . fb_p0_paragraph($page['intro']) . fb_p0_buttons($links);
    $media = fb_p0_image($page['image'] ?? '', $page['title']);
    if (!empty($page['video']) && $media) {
        $media .= fb_p0_buttons([['Přehrát původní představení Fresh Crackers', $page['video']]]);
    }
    $hero = $media ? fb_p0_group('fresh-p0-hero-media', $media) . fb_p0_group('fresh-p0-hero-copy', $copy) : $copy;
    $body = fb_p0_group('fresh-p0-hero' . ($media ? ' fresh-p0-split' : ''), $hero);
    if ($is_contact) {
        $body .= fb_p0_group('fresh-p0-section fresh-p0-tint', fb_p0_heading('Napište nám') . fb_p0_shortcode('[fresh_builder_contact]') .
            fb_p0_heading('Rychlý kontakt') . fb_p0_paragraph('Fresh Online s.r.o. · Bělehradská 858/23 · 120 00 Praha 2 – Vinohrady · IČ 17814774 · DIČ CZ17814774') . fb_p0_buttons([['info@freshcrackers.cz','mailto:info@freshcrackers.cz'],['+420 776 776 699','tel:+420776776699']]), 'fresh-contact');
    }
    $cards = fb_p0_cards($page['cards'] ?? [], $pages);
    $benefits = '';
    foreach ($page['benefits'] ?? [] as $benefit) { $benefits .= fb_p0_card($benefit[0],$benefit[1]); }
    if ($cards) { $body .= fb_p0_group('fresh-p0-section fresh-p0-dark', fb_p0_heading($page['section']) . $cards); }
    if ($offers) {
        $body .= fb_p0_group('fresh-p0-section fresh-p0-tint', fb_p0_heading($page['offer_title'] ?? 'Vyberte si konkrétní řešení') . fb_p0_paragraph('Prohlédněte si rozsah, aktuální cenu a možnosti objednání.') . $offers, 'fresh-offers');
    } elseif (!empty($page['offers'])) {
        $body .= fb_p0_group('fresh-p0-section fresh-p0-tint', fb_p0_heading('Proberme konkrétní nabídku') . fb_p0_paragraph('Vybereme vhodný rozsah a cenu podle vašeho zadání.') . fb_p0_buttons([['Poptat řešení',$contact]]), 'fresh-offers');
    }
    if ($benefits) {
        $body .= fb_p0_group('fresh-p0-section fresh-p0-process', fb_p0_heading($page['process_title'] ?? ($cards ? 'Jak postupujeme' : $page['section'])) . fb_p0_group('fresh-p0-grid', $benefits));
    }
    if (!empty($page['lab'])) {
        $lab = fb_p0_group('fresh-p0-hero-media', fb_p0_image($pages['fresh-lab']['image'], 'Fresh Lab')) .
            fb_p0_group('fresh-p0-hero-copy', fb_p0_heading('Fresh Lab: AI pro každodenní podnikání') .
                fb_p0_paragraph('Linda, Viki, Boban a další specialisté. Propojujeme obsah, obchod, data a automatizaci, aby technologie pomáhala konkrétní práci.') .
                fb_p0_buttons([['Prozkoumat Fresh Lab', fb_p0_page_url('fresh-lab')], ['Řešení Fresh AI', fb_p0_page_url('fresh-ai')]]));
        $body .= fb_p0_group('fresh-p0-section fresh-p0-dark fresh-p0-split', $lab);
    }
    if (!empty($page['references'])) { $body .= fb_p0_references(); }
    $more = fb_p0_cards($page['more'] ?? [], $pages);
    if ($more) { $body .= fb_p0_group('fresh-p0-section', fb_p0_heading('Další možnosti') . $more); }
    if (!empty($page['magazine']) || !empty($page['latest'])) {
        $latest = '<!-- wp:latest-posts ' . wp_json_encode(['postsToShow'=>!empty($page['latest'])?3:12,'displayPostContent'=>true,'excerptLength'=>24,'postLayout'=>'grid','columns'=>3,'displayFeaturedImage'=>true]) . ' /-->' . "
";
        $body .= fb_p0_group('fresh-p0-section', fb_p0_heading('Magazín a Dogmata') . $latest . (!empty($page['latest']) ? fb_p0_buttons([['Všechny články',fb_p0_page_url('magazin')]]) : ''));
    }
    $closing = [$primary]; if ($account) { $closing[] = $account; }
    $body .= fb_p0_group('fresh-p0-section fresh-p0-accent', fb_p0_heading('Pojďme najít další krok') . fb_p0_paragraph($page['closing']) . fb_p0_buttons($closing));
    return fb_p0_group('fresh-p0-page', $body);
}
// On a new site, only managed pages are updated. On an existing DEV site, an
// administrator explicitly selects the exact page IDs shown in the preview.
function fb_p0_target($slug) {
    if ($slug === 'fresh-pilot' && get_option('show_on_front') === 'page' && (int)get_option('page_on_front') > 0) {
        $front = get_post((int)get_option('page_on_front'));
        if ($front && $front->post_type === 'page') { return $front; }
    }
    return get_page_by_path($slug, OBJECT, 'page');
}
function fb_p0_protected($page) {
    if (!$page) { return false; }
    $ids = [(int)get_option('wp_page_for_privacy_policy'), (int)get_option('page_for_posts')];
    if (function_exists('wc_get_page_id')) {
        foreach (['shop','cart','checkout','myaccount','terms'] as $name) { $ids[] = (int)wc_get_page_id($name); }
    }
    return in_array((int)$page->ID, $ids, true) ||
        in_array($page->post_name, ['muj-ucet','pokladna','kosik','objednavka','obchod','gdpr','ochrana-osobnich-udaju','vseobecne-obchodni-podminky'], true);
}
function fb_p0_production() {
    return in_array(strtolower((string)wp_parse_url(home_url(), PHP_URL_HOST)), ['freshcrackers.cz','www.freshcrackers.cz'], true);
}
function fb_p0_apply($selection = null) {
    $pages = fb_p0_data(); $messages = []; $targets = []; $target_ids = [];
    if (fb_p0_production()) { return ['CHYBA: Tento balíček je určen pro DEV, ostrý web se nemění.']; }
    foreach ($pages as $slug=>$item) {
        $page = fb_p0_target($slug);
        $expected = $slug . ':' . ($page ? (int)$page->ID : 0);
        $explicit = is_array($selection) && in_array($expected, $selection, true);
        if (is_array($selection) && !$explicit) { continue; }
        if ($page && (fb_p0_protected($page) || $page->post_status !== 'publish' || !current_user_can('edit_post', $page->ID))) {
            $messages[] = 'Přeskočeno (chráněná / nepublikovaná / nepřístupná stránka): ' . $slug; continue;
        }
        if (!$page) {
            $id = fb_create_page($slug, $item['title'], '');
            $page = $id ? get_post($id) : null;
        }
        if (!$page) { $messages[] = 'CHYBA: ' . $slug . ' – stránku nelze vytvořit.'; continue; }
        $managed = get_post_meta($page->ID, '_fresh_builder_managed', true);
        $pilot = $slug === 'fresh-pilot' && get_post_meta($page->ID, '_fresh_builder_pilot', true) === '1';
        if (!$explicit && ((!$managed && !$pilot) || get_post_meta($page->ID, '_elementor_edit_mode', true) === 'builder')) {
            $messages[] = 'Přeskočeno (ruční / Elementor stránka): ' . $slug; continue;
        }
        $prior_hash = get_post_meta($page->ID, '_fb_p0_hash', true);
        if (!$explicit && $prior_hash && !hash_equals($prior_hash, hash('sha256', $page->post_content))) {
            $messages[] = 'Přeskočeno (ručně upravený obsah P0): ' . $slug; continue;
        }
        if (in_array((int)$page->ID, $target_ids, true)) { $messages[] = 'Přeskočeno (stejná stránka již vybrána): ' . $slug; continue; }
        $target_ids[] = (int)$page->ID;
        $targets[$slug] = $page;
    }
    if ($targets) { update_option('fresh_builder_logo_url', 'https://www.freshcrackers.cz/wp-content/uploads/2023/10/logo-FreshCrackers.png'); }
    foreach ($targets as $slug=>$page) {
        $html = fb_p0_render($pages[$slug], $pages);
        $new_title = $slug === 'sluzby' ? $pages[$slug]['title'] : $page->post_title;
        $elementor = get_post_meta($page->ID, '_elementor_edit_mode', true) === 'builder';
        if ($html === $page->post_content && $new_title === $page->post_title && !$elementor) { $messages[] = 'Beze změny: ' . $slug; continue; }
        $backup = ['content'=>$page->post_content,'title'=>$page->post_title,'elementor_edit_mode'=>get_post_meta($page->ID, '_elementor_edit_mode', true),'template'=>get_post_meta($page->ID, '_wp_page_template', true)];
        if (!metadata_exists('post', $page->ID, '_fb_p0_original')) {
            add_post_meta($page->ID, '_fb_p0_original', wp_slash($backup), true);
        }
        update_post_meta($page->ID, '_fb_p0_previous', wp_slash($backup));
        $id = wp_update_post(wp_slash(['ID'=>$page->ID,'post_title'=>$new_title,'post_content'=>$html]), true);
        if (is_wp_error($id) || !$id) { $messages[] = 'CHYBA při aktualizaci: ' . $slug; continue; }
        // Keep Elementor data intact, switch the selected page to native WP rendering.
        if ($elementor) {
            // Set the native mode explicitly rather than relying on absence of metadata.
            update_post_meta($id, '_elementor_edit_mode', '');
            update_post_meta($id, '_wp_page_template', 'default');
            wp_cache_delete($id, 'post_meta');
            if (get_post_meta($id, '_elementor_edit_mode', true) === 'builder') {
                $messages[] = 'CHYBA: režim Elementor zůstal aktivní na stránce ' . $slug;
                continue;
            }
        }
        update_post_meta($id, '_fb_p0_hash', hash('sha256', get_post($id)->post_content));
        update_post_meta($id, '_fresh_builder_managed', FRESH_BUILDER_VERSION);
        if ($slug === 'fresh-pilot' && (int)get_option('page_on_front') === 0) { update_option('show_on_front','page'); update_option('page_on_front',$id); }
        clean_post_cache($id);
        $messages[] = 'Aktualizováno: ' . $slug . ' (#' . $id . ') – ' . get_permalink($id);
    }
    return $messages;
}
function fb_p0_preview() {
    echo '<table class="widefat striped"><thead><tr><th>Vybrat</th><th>Stránka</th><th>Stav a aktuální adresa</th></tr></thead><tbody>';
    foreach (fb_p0_data() as $slug=>$item) {
        $page = fb_p0_target($slug);
        $blocked = $page && (fb_p0_protected($page) || $page->post_status !== 'publish' || !current_user_can('edit_post', $page->ID));
        $id = $page ? (int)$page->ID : 0;
        $status = !$page ? 'Bude vytvořena' : ($blocked ? 'Chráněná – nemění se' : (get_post_meta($id,'_elementor_edit_mode',true)==='builder' ? 'Elementor → bloky (data Elementor zůstanou)' : (strpos($page->post_content,'fresh-p0-page')!==false ? 'Existující bloky – aktualizace' : 'Existující obsah – přestavba')));
        echo '<tr><td><input type="checkbox" class="fb-target" value="' . esc_attr($slug . ':' . $id) . '" aria-label="' . esc_attr($item['title']) . '"' . ($blocked ? ' disabled' : ' checked') . '></td><td>' . esc_html($item['title']) . '</td><td>' . esc_html($status);
        if ($id) { echo ' · #' . esc_html($id) . ' · <a target="_blank" rel="noopener" href="' . esc_url(get_permalink($id)) . '">Zobrazit</a>'; }
        echo '</td></tr>';
    }
    echo '</tbody></table>';
}
add_action('wp_ajax_fb_apply_p0', function () {
    if (!current_user_can('manage_options')) { wp_send_json_error(['message'=>'Nedostatečné oprávnění.'], 403); }
    check_ajax_referer('fb_install_site','nonce');
    if (fb_p0_production()) { wp_send_json_error(['message'=>'Ostrý web je chráněn.'],403); }
    $selection = isset($_POST['selection']) && is_array($_POST['selection']) ? array_map('sanitize_text_field', wp_unslash($_POST['selection'])) : [];
    if (!$selection || empty($_POST['confirmed'])) { wp_send_json_error(['message'=>'Vyberte stránky a potvrďte zálohu.']); }
    wp_send_json_success(['messages'=>fb_p0_apply($selection)]);
});
// Existing imported products have external images rather than attachment IDs.
add_filter('woocommerce_product_get_image', function ($html, $product, $size, $attr, $placeholder) {
    if ($product->get_image_id() || !$placeholder) { return $html; }
    $url = get_post_meta($product->get_id(), '_fresh_builder_image_url', true);
    if (!$url || !in_array(wp_parse_url($url, PHP_URL_HOST), ['freshcrackers.cz','www.freshcrackers.cz'], true)) { return $html; }
    return '<img class="fresh-product-image" src="' . esc_url($url) . '" alt="' . esc_attr($product->get_name()) . '" loading="lazy" decoding="async">';
}, 10, 5);

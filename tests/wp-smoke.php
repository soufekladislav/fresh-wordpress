<?php
// This runs inside a disposable WP install on GitHub Actions, never production.
function assert_fc($condition, $message) { if (!$condition) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } }
$site = fb_site_data();
assert_fc(count($site['pages']) >= 20 && count($site['posts']) >= 20, 'source content present');
$collision = wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_name'=>'weby','post_title'=>'Manuální stránka','post_content'=>'Neměnit']);
assert_fc(!is_wp_error($collision), 'setup collision');
wp_set_current_user(1);
if (!defined('DOING_AJAX')) { define('DOING_AJAX', true); }
add_filter('wp_die_ajax_handler', function () { return function () { throw new RuntimeException('AJAX completed'); }; });
function install_through_ajax() {
    $phase='dependencies'; $offset=0;
    for ($i=0; $i<100; $i++) {
        $_POST=['action'=>'fb_install_site','nonce'=>wp_create_nonce('fb_install_site'),'phase'=>$phase,'offset'=>$offset]; $_REQUEST=$_POST;
        ob_start();
        try { do_action('wp_ajax_fb_install_site'); } catch (RuntimeException $e) { }
        $response=json_decode(ob_get_clean(),true);
        assert_fc(is_array($response) && !empty($response['success']), 'AJAX response '.$phase);
        if (!empty($response['data']['done'])) { return; }
        $phase=$response['data']['phase']; $offset=$response['data']['offset'];
    }
    assert_fc(false, 'AJAX installation finished');
}
install_through_ajax();
$count1 = wp_count_posts('page')->publish;
$products1 = wp_count_posts('product')->publish;
install_through_ajax();
assert_fc($count1 === wp_count_posts('page')->publish, 'rerun page idempotence');
assert_fc($products1 === wp_count_posts('product')->publish, 'rerun product idempotence');
assert_fc(get_post($collision)->post_content === 'Neměnit', 'existing page preserved');
assert_fc((int)get_option('page_on_front') > 0, 'home configured');
foreach (['finance-a-dotace','ziskavani-zakazniku','data-a-pruzkumy','automatizace','online-podnikani','rozvoj-firmy','prilezitosti','magazin','vydelavejte-s-nami'] as $slug) { assert_fc((bool)get_page_by_path($slug), "missing $slug"); }
assert_fc(strpos(do_shortcode('[fresh_builder_home]'), 'Magazín a Dogmata') !== false, 'home sections');
assert_fc(shortcode_exists('fresh_builder_magazine'), 'magazine shortcode');
assert_fc(shortcode_exists('fresh_builder_contact'), 'contact shortcode');
assert_fc(strpos(do_shortcode('[fresh_builder_contact]'), 'fb_contact') !== false, 'contact form');
assert_fc(strpos(get_page_by_path('kontakt')->post_content, '[fresh_builder_contact]') !== false, 'contact on page');
assert_fc(fb_prepare_woocommerce() === '', 'active WooCommerce reused');
assert_fc($products1 >= 20, 'products imported when WooCommerce active');
echo "OK: AJAX install, content, WooCommerce products and idempotence\n";

$home = get_page_by_path('fresh-pilot');
assert_fc(has_block('core/group', $home), 'P0 home uses native groups');
assert_fc(has_block('core/heading', $home), 'P0 home uses native headings');
assert_fc(strpos($home->post_content, '[products ids=') !== false, 'P0 live product listing');
$business = get_page_by_path('sluzby');
assert_fc($business->post_title === 'Podnikání', 'business page title');
assert_fc((bool)get_post_meta($business->ID, '_fb_p0_original', true), 'original preserved');
$business_id = $business->ID;
$product = wc_get_product(get_page_by_path('konzultace', OBJECT, 'product')->ID);
$product->set_regular_price('1234');
$product->set_price('1234');
$product->save();
assert_fc(strpos(do_shortcode('[products ids="'.$product->get_id().'"]'), $product->get_price_html()) !== false, 'native price reflects actual product');
fb_p0_apply();
assert_fc(get_page_by_path('sluzby')->ID === $business_id, 'page ID preserved');
assert_fc(get_post($collision)->post_content === 'Neměnit', 'unmanaged collision preserved on P0');
wp_update_post(['ID'=>$business_id,'post_content'=>'Vlastní úprava P0']);
fb_p0_apply();
assert_fc(get_post($business_id)->post_content === 'Vlastní úprava P0', 'edited P0 content preserved');
assert_fc(wp_count_posts('product')->publish === $products1, 'P0 no product duplication');
assert_fc((float)wc_get_product($product->get_id())->get_price() === 1234.0, 'P0 does not change price');
echo "OK: P0 native blocks, live products, page IDs, preservation and idempotence\n";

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

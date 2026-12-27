<?php
function home_url( $path ) { return 'https://kreativfont.com' . $path; }
function wp_parse_url( $url ) { return parse_url( $url ); }
function add_shortcode( ...$args ) {}
function add_filter( ...$args ) {}
function shortcode_atts( $defaults, $atts, $tag ) { return array_merge( $defaults, $atts ); }
function sanitize_key( $value ) { return strtolower( $value ); }
function sanitize_text_field( $value ) { return $value; }
function esc_url_raw( $value ) { return $value; }
function esc_url( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_attr( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function is_singular( $type ) { return 'post' === $type; }
function get_queried_object_id() { return $GLOBALS['test_post_id'] ?? 94746; }
function get_the_ID() { return $GLOBALS['test_post_id'] ?? 94746; }
function is_main_query() { return $GLOBALS['test_main_query'] ?? true; }
function in_the_loop() { return true; }
require dirname( __DIR__ ) . '/inc/cj-sid-pilot.php';
require dirname( __DIR__ ) . '/inc/shortcodes.php';

function check_pilot( $condition, $message ) {
    if ( ! $condition ) { throw new RuntimeException( $message ); }
}

$destination = 'https://creativemarket.com/hustlesupplyco/634184-Greenstone-Script-%2850-off%29?u=kreativ&x=a%26b#specimen';
foreach ( array( 94746, 92606, 92469 ) as $post_id ) {
    foreach ( array( 'q', 'c' ) as $placement ) {
        $result = kreativ_cj_pilot_url( $destination, $post_id, $placement );
        $parts  = parse_url( $result );
        parse_str( $parts['query'], $query );
        check_pilot( 'www.jdoqocy.com' === $parts['host'] && '/click-100743026-15736042' === $parts['path'], 'CJ link identity' );
        check_pilot( $destination === $query['url'], 'Destination, query and fragment must survive encoding' );
        check_pilot( 'p' . $post_id . 'f' . $post_id . $placement === $query['sid'], 'Stable page, font and placement SID' );
    }
}
foreach ( array( 'https://creativemarket.com.evil.example/a', 'http://creativemarket.com/a', 'https://user@creativemarket.com/a', 'https://creativemarket.com:443/a', 'https://www.jdoqocy.com/click-1-2?sid=old', '/relative' ) as $url ) {
    check_pilot( $url === kreativ_cj_pilot_url( $url, 94746, 'q' ), 'Unsupported links must remain unchanged' );
}
check_pilot( $destination === kreativ_cj_pilot_url( $destination, 123, 'q' ), 'Other pages must remain unchanged' );
check_pilot( $destination === kreativ_cj_pilot_url( $destination, 94746, 'other' ), 'Unexpected placement must remain unchanged' );
$html = kreativ_font_cta_shortcode( array( 'url' => $destination, 'secondary_url' => 'https://example.com' ) );
check_pilot( false !== strpos( $html, 'sid=p94746f94746c' ), 'Commercial in-content CTA uses its placement SID' );
$html = kreativ_font_cta_shortcode( array( 'type' => 'free', 'url' => $destination, 'secondary_url' => 'https://example.com' ) );
check_pilot( false === strpos( $html, 'jdoqocy.com' ), 'Free CTA must not be rewritten' );
$pro_html = kreativ_font_cta_shortcode( array( 'url' => home_url( '/pro/' ), 'secondary_url' => home_url( '/pro/library/' ) ) );
check_pilot( false === strpos( $pro_html, 'sponsored' ) && false === strpos( $pro_html, 'jdoqocy.com' ), 'First-party Pro links are organic' );
$all = kreativ_cj_50_product_destinations();
check_pilot( 41 === count( $all ), 'Expected reviewed merchant destinations' );
foreach ( $all as $id => $target ) {
    list( $host, $path ) = $target;
    $url = 'https://' . $host . $path . '?a=one%26two&x=3#specimen';
    foreach ( array( 'q', 'c' ) as $placement ) {
        $parts = parse_url( kreativ_cj_pilot_url( $url, $id, $placement ) );
        parse_str( $parts['query'], $query );
        check_pilot( $url === $query['url'], 'Exact merchant destination must survive' );
        check_pilot( 'p' . $id . 'f' . $id . $placement === $query['sid'], 'Correct page and placement SID' );
        $merchant_links = array( 'www.myfonts.com' => array( 'www.jdoqocy.com', '15735335' ), 'creativemarket.com' => array( 'www.jdoqocy.com', '15736042' ), 'www.fontspring.com' => array( 'www.anrdoezrs.net', '15736601' ) );
        check_pilot( $merchant_links[$host][0] === $parts['host'] && '/click-100743026-' . $merchant_links[$host][1] === $parts['path'], 'Correct merchant link' );
    }
    foreach ( array( 'https://' . $host . $path . '/suffix', str_replace( 'https://', 'http://', $url ), 'https://' . $host . '.evil.invalid' . $path ) as $bad ) {
        check_pilot( $bad === kreativ_cj_50_url( $bad, $id, 'c' ), 'Non-matching or unsafe URL unchanged' );
    }
    $already = kreativ_cj_50_url( $url, $id, 'c' );
    check_pilot( $already === kreativ_cj_50_url( $already, $id, 'c' ), 'Never double-wrap' );
}
check_pilot( 'https://www.myfonts.com/fonts/reserves/sorren/' === kreativ_cj_50_url( 'https://www.myfonts.com/fonts/reserves/sorren/', 43, 'c' ), 'Do not misattribute another font' );
check_pilot( 'https://www.myfonts.com/person/Mike_Jarboe/' === kreativ_cj_50_url( 'https://www.myfonts.com/person/Mike_Jarboe/', 4, 'c' ), 'Designer links remain unchanged' );
foreach ( array( 51, 60, 160, 198, 278 ) as $id ) {
    $GLOBALS['test_post_id'] = $id;
    $html = kreativ_cj_remaining_sources( '<p>Original content</p>' );
    check_pilot( false !== strpos( $html, 'sid=p' . $id . 'f' . $id . 'c' ), 'New product source carries the correct SID' );
    check_pilot( false !== strpos( $html, 'sponsored' ), 'Affiliate link is marked sponsored' );
}
foreach ( array( 115, 174, 221 ) as $id ) {
    $GLOBALS['test_post_id'] = $id;
    $html = kreativ_cj_remaining_sources( '<p>Original content</p>' );
    check_pilot( false === strpos( $html, 'jdoqocy.com' ), 'Unverified partners must not be presented as CJ links' );
    check_pilot( false === strpos( $html, 'anrdoezrs.net' ), 'Unverified partners must not use Fontspring tracking' );
}
$GLOBALS['test_post_id'] = 174;
$old = 'We have not verified a current authorized seller; contact PintassilgoPrints about availability and licensing.';
check_pilot( false === strpos( kreativ_cj_remaining_sources( $old ), $old ), 'Replace obsolete Card-O-Mat availability text' );
$GLOBALS['test_post_id'] = 51;
$GLOBALS['test_main_query'] = false;
check_pilot( 'unchanged' === kreativ_cj_remaining_sources( 'unchanged' ), 'Secondary query content must not change' );
echo "PASS: CJ SID pilot allowlist, attribution, destination encoding and safe fallback\n";

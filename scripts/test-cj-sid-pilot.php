<?php
function home_url( $path ) { return 'https://kreativfont.com' . $path; }
function wp_parse_url( $url ) { return parse_url( $url ); }
function add_shortcode( ...$args ) {}
function shortcode_atts( $defaults, $atts, $tag ) { return array_merge( $defaults, $atts ); }
function sanitize_key( $value ) { return strtolower( $value ); }
function sanitize_text_field( $value ) { return $value; }
function esc_url_raw( $value ) { return $value; }
function esc_url( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_attr( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function is_singular( $type ) { return 'post' === $type; }
function get_queried_object_id() { return 94746; }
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
echo "PASS: CJ SID pilot allowlist, attribution, destination encoding and safe fallback\n";

<?php
/** Integration against the WordPress HTML processor. Set WP_CORE_DIR to an unpacked WordPress directory. */
$core = getenv( 'WP_CORE_DIR' );
if ( ! $core || ! is_file( $core . '/wp-includes/html-api/class-wp-html-tag-processor.php' ) ) {
    fwrite( STDERR, "Set WP_CORE_DIR to an unpacked WordPress directory.\n" ); exit( 2 );
}
$dir = $core . '/wp-includes';
if ( is_file( $dir . '/utf8.php' ) ) { require_once $dir . '/utf8.php'; }
foreach ( array( 'span', 'attribute-token', 'text-replacement', 'token', 'tag-processor', 'decoder' ) as $file ) {
    $path = $dir . '/html-api/class-wp-html-' . $file . '.php';
    if ( is_file( $path ) ) { require_once $path; }
}
require $dir . '/class-wp-token-map.php';
require $dir . '/html-api/html5-named-character-references.php';
function wp_kses_uri_attributes() { return array( 'href' ); }
function esc_url( $url ) { return $url; }
function esc_attr( $s ) { return htmlspecialchars( $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ); }
function add_filter( ...$args ) {}
function wp_parse_url( $url ) { return parse_url( $url ); }
function is_singular( $type ) { return $GLOBALS['single']; }
function is_main_query() { return $GLOBALS['main']; }
function in_the_loop() { return $GLOBALS['loop']; }
function get_queried_object_id() { return $GLOBALS['page']; }
function get_the_ID() { return $GLOBALS['post']; }
require __DIR__ . '/../inc/cj-sid-pilot.php';
function assert_cj( $v, $label ) { if ( ! $v ) { throw new RuntimeException( $label ); } }
$GLOBALS['single'] = $GLOBALS['main'] = $GLOBALS['loop'] = true;
$GLOBALS['page'] = $GLOBALS['post'] = 4;
$html = '<p><a class="x" href="https://www.myfonts.com/fonts/reserves/sorren/?a=1&amp;b=2#specimen">Buy</a>'
    . '<a href="https://www.myfonts.com/person/Mike_Jarboe/">Designer</a>'
    . '<a href="https://www.myfonts.com/fonts/latinotype/andes-condensed/">Another font</a></p>';
$result = kreativ_cj_50_content_links( $html );
assert_cj( false !== strpos( $result, 'sid=p4f4c' ), 'Content link has SID' );
assert_cj( false !== strpos( $result, '%3Fa%3D1%26b%3D2%23specimen' ), 'Entity, query and fragment are preserved' );
assert_cj( false !== strpos( $result, 'https://www.myfonts.com/person/Mike_Jarboe/' ), 'Designer link unchanged' );
assert_cj( false !== strpos( $result, 'https://www.myfonts.com/fonts/latinotype/andes-condensed/' ), 'Other font link unchanged' );
assert_cj( kreativ_cj_50_content_links( $result ) === $result, 'Double application does not double-wrap' );
foreach ( array( 'single', 'main', 'loop' ) as $condition ) {
    $GLOBALS[ $condition ] = false;
    assert_cj( kreativ_cj_50_content_links( $html ) === $html, $condition . ' guard' );
    $GLOBALS[ $condition ] = true;
}
$GLOBALS['post'] = 43;
assert_cj( kreativ_cj_50_content_links( $html ) === $html, 'Nested post guard' );
echo "PASS: WordPress HTML processor, destination integrity, idempotency, and query guards\n";

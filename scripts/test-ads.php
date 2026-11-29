<?php
class WP_Post { public $ID = 1; public $post_status = 'publish'; public $post_password = ''; public $post_name = 'sample'; public $post_content = ''; }
$flags = array();
function get_option( $key, $default ) { global $flags; return $flags['option'] ?? $default; }
function apply_filters( $key, $value ) { global $flags; return $flags['filter'] ?? $value; }
function is_admin() { global $flags; return ! empty( $flags['admin'] ); }
function is_preview() { global $flags; return ! empty( $flags['preview'] ); }
function is_feed() { return false; }
function is_search() { global $flags; return ! empty( $flags['search'] ); }
function is_404() { return false; }
function get_post_meta( $id, $key, $single ) { global $flags; return $flags['disabled'] ?? ''; }
function wp_strip_all_tags( $text ) { return strip_tags( $text ); }
function strip_shortcodes( $text ) { return preg_replace( '/\[[^\]]+\]/', '', $text ); }
require dirname( __DIR__ ) . '/inc/ads.php';
function check( $condition, $message ) { if ( ! $condition ) { fwrite( STDERR, "FAIL: $message\n" ); exit( 1 ); } }
$post = new WP_Post();
$post->post_content = str_repeat( 'typography ', 130 );
check( kreativ_ads_allowed( $post, 120 ), 'long published article allowed' );
foreach ( array( 'preview', 'search', 'admin' ) as $flag ) { $flags[$flag] = true; check( ! kreativ_ads_allowed( $post ), "$flag excluded" ); unset( $flags[$flag] ); }
$flags['option'] = '0'; check( ! kreativ_ads_allowed( $post ), 'central switch' ); unset( $flags['option'] );
$flags['disabled'] = '1'; check( ! kreativ_ads_allowed( $post ), 'per-post exclusion' ); unset( $flags['disabled'] );
$post->post_name = 'contact'; check( ! kreativ_ads_allowed( $post ), 'contact excluded' ); $post->post_name = 'sample';
$post->post_name = 'kreativ-font-simple-license'; check( ! kreativ_ads_allowed( $post ), 'license page excluded' ); $post->post_name = 'sample';
$post->post_password = 'secret'; check( ! kreativ_ads_allowed( $post ), 'password protected excluded' ); $post->post_password = '';
check( ! kreativ_ads_allowed( $post, 200 ), 'short content excluded' );
check( ! kreativ_ads_allowed( $post, 0, '<ins class="adsbygoogle">' ), 'rendered ad excluded' );
$post->post_content .= '<ins data-ad-slot="7153366474" class="adsbygoogle">'; check( ! kreativ_ads_allowed( $post ), 'existing ad excluded' );
$post->post_content = str_repeat( 'typography ', 130 );
$input = '<p>Introduction</p><h2>First</h2><p>One</p><h2>Second</h2><p>Two</p>';
$result = kreativ_ads_article_content( $input, $post );
check( strpos( $result, 'data-ad-slot="7153366474"' ) > strpos( $result, '<p>One</p>' ), 'after first section' );
check( strpos( $result, 'data-ad-slot="7153366474"' ) < strpos( $result, '<h2>Second</h2>' ), 'before second heading' );
check( substr_count( $result, 'data-ad-slot="7153366474"' ) === 1, 'one placement' );
check( '' === kreativ_ads_markup( $post ), 'one placement per request' );
echo "Ad placement checks passed.\n";

<?php
namespace SureMembers\Inc {
    class Access_Groups {
        public static $allowed = false;
        public static function check_if_user_has_access( $groups, $user_id = 0 ) { return self::$allowed && $groups === array( 42 ) && 7 === $user_id; }
    }
}
namespace {
    define( 'SUREMEMBERS_POST_TYPE', 'wsm_access_group' );
    $role = 'guest'; $group = 0; $status = 'publish'; $type = 'wsm_access_group';
    function add_action( ...$args ) {} function add_filter( ...$args ) {}
    function current_user_can( $cap ) { global $role; return 'admin' === $role; }
    function is_user_logged_in() { global $role; return 'guest' !== $role; }
    function get_current_user_id() { return 7; }
    function get_option( $name, $default = false ) { global $group; return 'kreativ_pro_suremembers_group' === $name ? $group : $default; }
    function get_post_type( $id ) { global $type; return $type; }
    function get_post_status( $id ) { global $status; return $status; }
    function nocache_headers() {} function esc_html__( $s, $domain ) { return $s; }
    function wp_die( ...$args ) { throw new \RuntimeException( 'forbidden' ); }
    require __DIR__ . '/../inc/pro-workspace.php';
    require __DIR__ . '/../inc/pro-library.php';
    function expect_access( $expected, $label ) { if ( kreativ_pro_has_access() !== $expected ) { throw new \RuntimeException( $label ); } }
    expect_access( false, 'guest denied' );
    $role = 'admin'; expect_access( true, 'administrator allowed' );
    $role = 'member'; expect_access( false, 'unconfigured denied' );
    $group = 42; expect_access( false, 'non-member denied' );
    \SureMembers\Inc\Access_Groups::$allowed = true;
    expect_access( true, 'active member allowed' );
    kreativ_pro_library_authorize();
    try { kreativ_pro_library_authorize( true ); throw new \RuntimeException( 'member could install' ); } catch ( \RuntimeException $e ) { if ( 'forbidden' !== $e->getMessage() ) { throw $e; } }
    $status = 'draft'; expect_access( false, 'inactive group denied' );
    $status = 'publish'; $type = 'post'; expect_access( false, 'wrong post type denied' );
    echo "PASS: administrator, guest, membership, group state, and administrator-only operations\n";
}

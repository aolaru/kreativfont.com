<?php
/** Explicit Creative Market deep links for a small, reversible SID pilot. */
function kreativ_cj_pilot_url( $url, $post_id, $placement ) {
    $pilot_posts = array( 94746, 92606, 92469 );
    $post_id     = (int) $post_id;

    if ( ! in_array( $post_id, $pilot_posts, true ) || ! in_array( $placement, array( 'q', 'c' ), true ) || ! is_string( $url ) ) {
        return $url;
    }

    $parts = wp_parse_url( $url );
    if ( ! is_array( $parts ) || 'https' !== strtolower( $parts['scheme'] ?? '' )
        || ! in_array( strtolower( $parts['host'] ?? '' ), array( 'creativemarket.com', 'www.creativemarket.com' ), true )
        || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ) {
        return $url;
    }

    // Both IDs refer to the font post in this single-font-page pilot.
    $sid = 'p' . $post_id . 'f' . $post_id . $placement;
    return 'https://www.jdoqocy.com/click-100743026-15736042?sid=' . rawurlencode( $sid ) . '&url=' . rawurlencode( $url );
}

<?php
/** Exact observed product destinations for the 50-page review cohort. */
function kreativ_cj_50_product_destinations() {
    return array(
        4 => array( 'www.myfonts.com', '/fonts/reserves/sorren' ),
        28 => array( 'www.myfonts.com', '/fonts/harald-geisler/conspired-lovers' ),
        43 => array( 'www.myfonts.com', '/fonts/latinotype/andes-condensed' ),
        66 => array( 'www.myfonts.com', '/collections/clio-font-letype' ),
        71 => array( 'www.myfonts.com', '/collections/clio-xs-font-letype' ),
        76 => array( 'www.myfonts.com', '/collections/clio-condensed-font-letype' ),
        99 => array( 'www.myfonts.com', '/collections/solido-constricted-font-monotype-imaging' ),
        110 => array( 'www.myfonts.com', '/collections/ride-my-bike-font-latinotype' ),
        106 => array( 'www.myfonts.com', '/collections/niks-normal-font-dootype' ),
        123 => array( 'www.myfonts.com', '/collections/museo-sans-cyrillic-font-exljbris' ),
        134 => array( 'www.myfonts.com', '/collections/swissa-piccola-font-jeremia-adatte' ),
        138 => array( 'www.myfonts.com', '/collections/fmbolyar-ornate-pro-font-fontmaker' ),
        144 => array( 'www.myfonts.com', '/collections/hipster-script-pro-font-sudtipos' ),
        150 => array( 'www.myfonts.com', '/collections/headlined-font-thinkdust' ),
        154 => array( 'www.myfonts.com', '/collections/kahlo-font-latinotype' ),
        169 => array( 'www.myfonts.com', '/collections/york-handwriting-font-thinkdust' ),
        179 => array( 'www.myfonts.com', '/collections/lhf-billhead-1890-font-letterhead-fonts' ),
        185 => array( 'www.myfonts.com', '/collections/wide-display-font-gaslight' ),
        212 => array( 'www.myfonts.com', '/collections/enamel-font-reserves' ),
        217 => array( 'www.myfonts.com', '/collections/desoto-font-stephen-rapp' ),
        226 => array( 'www.myfonts.com', '/fonts/durotype/simplo-soft' ),
        233 => array( 'www.myfonts.com', '/fonts/dstype/solido-compact' ),
        239 => array( 'www.myfonts.com', '/fonts/neapolitan/fredericka-the-greatest' ),
        243 => array( 'www.myfonts.com', '/fonts/jan-fromm/rooney-sans' ),
        247 => array( 'www.myfonts.com', '/fonts/fonted-house/canoe' ),
        254 => array( 'www.myfonts.com', '/fonts/uff/branca-poster' ),
        258 => array( 'creativemarket.com', '/Typomancer/10068-Rhyme' ),
        263 => array( 'www.myfonts.com', '/fonts/phospho/aquus' ),
        267 => array( 'www.myfonts.com', '/fonts/adobe/helvetica-rounded' ),
        273 => array( 'www.myfonts.com', '/fonts/cultivated-mind/luella' ),
        283 => array( 'www.myfonts.com', '/fonts/dootype/delicatta' ),
        287 => array( 'www.myfonts.com', '/fonts/pintassilgo/sundowners' ),
        294 => array( 'www.myfonts.com', '/fonts/stawix/soin-sans' ),
        298 => array( 'www.myfonts.com', '/fonts/laura-worthington/hummingbird' ),
        303 => array( 'www.myfonts.com', '/fonts/exljbris/museo-cyrillic' ),
        309 => array( 'www.myfonts.com', '/fonts/northernblock/regan-alt' ),
    );
}

/** Preserve destination URLs, including queries and fragments. */
function kreativ_cj_50_url( $url, $post_id, $placement ) {
    $destinations = kreativ_cj_50_product_destinations();
    $post_id = (int) $post_id;
    if ( ! is_string( $url ) || ! isset( $destinations[ $post_id ] ) || ! in_array( $placement, array( 'q', 'c' ), true ) ) {
        return $url;
    }
    $parts = wp_parse_url( $url );
    if ( ! is_array( $parts ) || 'https' !== strtolower( $parts['scheme'] ?? '' ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ) {
        return $url;
    }
    list( $host, $path ) = $destinations[ $post_id ];
    if ( strtolower( $parts['host'] ?? '' ) !== $host || rtrim( $parts['path'] ?? '', '/' ) !== $path ) {
        return $url;
    }
    $link_id = 'www.myfonts.com' === $host ? '15735335' : '15736042';
    $sid = 'p' . $post_id . 'f' . $post_id . $placement;
    return 'https://www.jdoqocy.com/click-100743026-' . $link_id . '?sid=' . rawurlencode( $sid ) . '&url=' . rawurlencode( $url );
}

/** Update only matching authored product links on the main single-post content. */
function kreativ_cj_50_content_links( $content ) {
    if ( ! is_string( $content ) || ! is_singular( 'post' ) || ! is_main_query() || ! in_the_loop() || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
        return $content;
    }
    $post_id = (int) get_queried_object_id();
    if ( (int) get_the_ID() !== $post_id || ! isset( kreativ_cj_50_product_destinations()[ $post_id ] ) ) {
        return $content;
    }
    $html = new WP_HTML_Tag_Processor( $content );
    while ( $html->next_tag( 'a' ) ) {
        $url = $html->get_attribute( 'href' );
        if ( ! is_string( $url ) ) { continue; }
        $tracked = kreativ_cj_50_url( $url, $post_id, 'c' );
        if ( $tracked !== $url ) {
            $html->set_attribute( 'href', $tracked );
        }
    }
    return $html->get_updated_html();
}
add_filter( 'the_content', 'kreativ_cj_50_content_links', 30 );

/** Existing three-page Creative Market SID pilot and the 50-page extension. */
function kreativ_cj_pilot_url( $url, $post_id, $placement ) {
    $url = kreativ_cj_50_url( $url, $post_id, $placement );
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

<?php
/** Controlled, single-placement AdSense rollout. Set kreativ_ads_enabled to 0 to stop it. */

function kreativ_ads_has_existing_placement( $content ) {
    return (bool) preg_match( '/adsbygoogle|googlesyndication|\[kreativ_adsense\b/i', (string) $content );
}

function kreativ_ads_allowed( $post = null, $minimum_words = 0, $rendered_content = '' ) {
    if ( '0' === (string) get_option( 'kreativ_ads_enabled', '1' ) || is_admin() || is_preview() || is_feed() || is_search() || is_404() || ( function_exists( 'is_amp_endpoint' ) && is_amp_endpoint() ) ) {
        return false;
    }
    if ( ! apply_filters( 'kreativ_ads_enabled', true ) ) {
        return false;
    }
    if ( $post instanceof WP_Post ) {
        $excluded = array( 'about', 'contact', 'privacy-policy', 'terms-of-use', 'terms-of-use-privacy-policy', 'kreativ-font-simple-license', 'faq', 'sitemap' );
        if ( 'publish' !== $post->post_status || ! empty( $post->post_password ) || in_array( $post->post_name, $excluded, true ) || '1' === get_post_meta( $post->ID, '_kreativ_ads_disabled', true ) ) {
            return false;
        }
        if ( kreativ_ads_has_existing_placement( $post->post_content ) || kreativ_ads_has_existing_placement( $rendered_content ) ) {
            return false;
        }
        if ( $minimum_words && str_word_count( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) ) < $minimum_words ) {
            return false;
        }
    }
    return true;
}

function kreativ_ads_markup( $post = null, $minimum_words = 0, $rendered_content = '' ) {
    static $rendered = false;
    if ( $rendered || ! kreativ_ads_allowed( $post, $minimum_words, $rendered_content ) ) {
        return '';
    }
    $rendered = true;
    return '<style>.kreativ-ad:has(> ins.adsbygoogle[data-ad-status="unfilled"]){display:none!important}.kreativ-ad{margin:48px auto;max-width:100%;overflow:hidden}</style>' .
        '<div class="kreativ-ad">' .
        '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-4706844277814411" crossorigin="anonymous"></script>' .
        '<ins class="adsbygoogle" style="display:block" data-ad-client="ca-pub-4706844277814411" data-ad-slot="7153366474" data-ad-format="auto" data-full-width-responsive="true"></ins>' .
        '<script>(adsbygoogle = window.adsbygoogle || []).push({});</script></div>';
}

/** Insert before a top-level second heading; otherwise place after the article. */
function kreativ_ads_article_content( $content, $post ) {
    if ( ! kreativ_ads_allowed( $post, 120, $content ) ) {
        return $content;
    }
    $offset = false;
    $depth = 0;
    $headings = 0;
    $void = array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr' );
    preg_match_all( '/<!--[\s\S]*?-->|<\/?[a-zA-Z][^>]*>/s', $content, $tokens, PREG_OFFSET_CAPTURE );
    foreach ( $tokens[0] as $token ) {
        $tag = $token[0];
        if ( 0 === strpos( $tag, '<!' ) || ! preg_match( '/^<\s*(\/?)\s*([a-zA-Z0-9-]+)/', $tag, $match ) ) {
            continue;
        }
        $name = strtolower( $match[2] );
        if ( '' === $match[1] && 'h2' === $name && 0 === $depth && $token[1] > 0 ) {
            if ( ++$headings === 2 ) {
                $offset = $token[1];
                break;
            }
        }
        if ( '' !== $match[1] ) {
            $depth = max( 0, $depth - 1 );
        } elseif ( ! in_array( $name, $void, true ) && ! preg_match( '/\/\s*>$/', $tag ) ) {
            ++$depth;
        }
    }
    $ad = kreativ_ads_markup( $post, 120, $content );
    return false === $offset ? $content . $ad : substr( $content, 0, $offset ) . $ad . substr( $content, $offset );
}

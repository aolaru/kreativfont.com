<?php
$post         = get_post( $post ?? null );
$content_kind = isset( $content_kind ) ? $content_kind : 'article';

if ( ! $post instanceof WP_Post ) {
    return;
}

// The identifier owns its compact tool UI; never wrap it in the generic hero.
if ( kreativ_is_identifier_page( $post ) ) {
    kreativ_render_partial( 'partials/font-identifier.php' );
    return;
}

if ( function_exists( 'kreativ_get_creative_tool_config' ) && kreativ_get_creative_tool_config( $post ) ) {
    kreativ_render_partial( 'partials/creative-tool.php', array( 'post' => $post ) );
    return;
}

$config = array(
    'tool' => array(
        'eyebrow'          => 'Font tool',
        'icon'             => 'fa-solid fa-screwdriver-wrench',
        'shell_class'      => ' kreativ-tool-page',
        'breadcrumb_label' => 'Tools',
        'breadcrumb_url'   => home_url( '/tools' ),
        'badges'           => array(
            array( 'icon' => 'fa-solid fa-bolt', 'label' => 'Fast utility' ),
            array( 'icon' => 'fa-solid fa-wand-magic-sparkles', 'label' => 'Creative support' ),
        ),
    ),
    'information' => array(
        'eyebrow'          => 'Information',
        'icon'             => 'fa-solid fa-circle-info',
        'shell_class'      => '',
        'breadcrumb_label' => '',
        'breadcrumb_url'   => '',
        'badges'           => array(
            array( 'icon' => 'fa-solid fa-file-lines', 'label' => 'Site information' ),
        ),
    ),
    'article' => array(
        'eyebrow'          => 'Article',
        'icon'             => 'fa-solid fa-newspaper',
        'shell_class'      => '',
        'breadcrumb_label' => 'Blog',
        'breadcrumb_url'   => home_url( '/blog' ),
        'badges'           => array(
            array( 'icon' => 'fa-solid fa-calendar', 'label' => get_the_date( 'F j, Y', $post ) ),
        ),
    ),
);

$view         = $config[ $content_kind ] ?? $config['article'];
$page_summary = 'article' === $content_kind && ! has_excerpt( $post )
    ? ''
    : kreativ_get_content_summary( $post, 28, false );
$is_fancy_generator = 224093 === (int) ( $post->ID ?? 0 ) && has_shortcode( $post->post_content, 'kreativ_font_translator' );
$featured_image_id = 'article' === $content_kind && ! $is_fancy_generator ? (int) get_post_thumbnail_id( $post ) : 0;
$article_hero_image = $featured_image_id ? get_the_post_thumbnail( $post, 'large', array(
    'class'         => 'kreativ-single-hero-image',
    'loading'       => 'eager',
    'fetchpriority' => 'high',
) ) : '';

$holiday_guides = array(
    237453 => 'Free Christmas fonts',
    237463 => 'Free New Year fonts',
    237454 => 'Paid Christmas fonts',
    237464 => 'Paid New Year fonts',
);
$holiday_guide_links = array();
if ( 'article' === $content_kind && isset( $holiday_guides[ $post->ID ] ) ) {
    foreach ( $holiday_guides as $guide_id => $guide_label ) {
        if ( (int) $post->ID === $guide_id ) {
            continue;
        }
        $guide = get_post( $guide_id );
        if ( $guide instanceof WP_Post && 'publish' === $guide->post_status && '' === $guide->post_password ) {
            $permalink = get_permalink( $guide );
            if ( $permalink ) {
                $holiday_guide_links[ $guide_label ] = $permalink;
            }
        }
    }
}

// Older articles often embed the cover in the body as well as assigning it as the thumbnail.
$remove_featured_image = static function ( $content ) use ( $featured_image_id ) {
    // The related-posts plugin appends its own cards to the article HTML.
    $related_offset = preg_match( '/<div\b[^>]*\bdata-ksrp-related="/', $content, $related, PREG_OFFSET_CAPTURE )
        ? $related[0][1]
        : strlen( $content );
    $body = substr( $content, 0, $related_offset );
    $attachment_url = wp_get_attachment_url( $featured_image_id );
    $attachment = wp_parse_url( (string) $attachment_url );
    $normalize_path = static function ( $url ) use ( $attachment ) {
        $parts = wp_parse_url( (string) $url );
        $path = rawurldecode( $parts['path'] ?? '' );
        $host = strtolower( $parts['host'] ?? '' );
        $origin = strtolower( $attachment['host'] ?? '' );

        if ( preg_match( '/^i[0-9]+\.wp\.com$/', $host ) && str_starts_with( $path, '/' . $origin . '/' ) ) {
            return substr( $path, strlen( $origin ) + 1 );
        }

        return '' === $host || $host === $origin ? $path : '';
    };

    $featured_path = $normalize_path( $attachment_url );
    $metadata = wp_get_attachment_metadata( $featured_image_id );
    $featured_paths = array( $featured_path );
    if ( $featured_path ) {
        $directory = trailingslashit( dirname( $featured_path ) );
        foreach ( $metadata['sizes'] ?? array() as $size ) {
            if ( ! empty( $size['file'] ) ) {
                $featured_paths[] = $directory . $size['file'];
            }
        }
        if ( ! empty( $metadata['original_image'] ) ) {
            $featured_paths[] = $directory . $metadata['original_image'];
        }
    }

    // Match only the image and wrappers that contain no other content except a caption.
    $attributes = '(?:"[^"]*"|\'[^\']*\'|[^<>"\'])*+';
    $pattern = '~<!--.*?-->(*SKIP)(*F)|<(?P<raw>script|style|textarea|template|noscript)\b' . $attributes . '>.*?</\k<raw>\s*>(*SKIP)(*F)|'
        . '(?:<(?P<block>figure|p|div|center)\b' . $attributes . '>\s*)?'
        . '(?P<link><a\b' . $attributes . '>\s*)?'
        . '(?P<span><span\b' . $attributes . '>\s*)?'
        . '(?P<picture><picture\b' . $attributes . '>\s*(?:<source\b' . $attributes . '>\s*)*)?'
        . '(?P<image><img\b' . $attributes . '>)'
        . '(?(picture)\s*</picture\s*>)(?(span)\s*</span\s*>)(?(link)\s*</a\s*>)'
        . '(?(block)(?:\s*<figcaption\b' . $attributes . '>(?P<caption>.*?)</figcaption\s*>)?\s*</\k<block>\s*>)~is';

    $updated_body = preg_replace_callback( $pattern, static function ( $match ) use ( $featured_image_id, $featured_paths, $normalize_path ) {
        $image = new WP_HTML_Tag_Processor( $match['image'] );
        $image->next_tag( 'IMG' );
        $src = $normalize_path( $image->get_attribute( 'src' ) );
        $lazy_src = $normalize_path( $image->get_attribute( 'data-src' ) );
        if ( ! $image->has_class( 'wp-image-' . $featured_image_id )
            && ! ( $src && in_array( $src, $featured_paths, true ) )
            && ! ( $lazy_src && in_array( $lazy_src, $featured_paths, true ) ) ) {
            return $match[0];
        }

        $caption = empty( $match['caption'] ) ? '' : '<div class="wp-element-caption">' . $match['caption'] . '</div>';
        if ( empty( $match['link'] ) ) {
            return $caption;
        }
        $link = new WP_HTML_Tag_Processor( $match['link'] );
        $link->next_tag( 'A' );
        $href = $link->get_attribute( 'href' );
        if ( ! $href || in_array( $normalize_path( $href ), $featured_paths, true ) ) {
            return $caption;
        }

        $label = $image->get_attribute( 'alt' ) ?: __( 'Image link', 'kreativfont' );
        return '<p>' . $match['link'] . esc_html( $label ) . '</a></p>' . $caption;
    }, $body );

    return ( $updated_body ?? $body ) . substr( $content, $related_offset );
};
?>

<div class="<?php echo esc_attr( 'kreativ-page-shell' . $view['shell_class'] . ( $is_fancy_generator ? ' kft-tool-page' : '' ) ); ?>">
    <?php if ( $is_fancy_generator ) : ?>
        <section class="kft-page-header" aria-labelledby="kft-page-title">
            <nav class="kft-page-breadcrumb" aria-label="Breadcrumb">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a><span aria-hidden="true">/</span>
                <a href="<?php echo esc_url( home_url( '/tools' ) ); ?>">Tools</a>
            </nav>
            <div class="kft-page-heading">
                <div class="kft-page-copy">
                    <h1 id="kft-page-title"><?php echo esc_html( get_the_title( $post ) ); ?></h1>
                    <p class="kft-page-summary">Create copyable text with 20 Unicode styles, or save 18 typography presets as PNG images.</p>
                    <ol class="kft-page-steps" role="list" aria-label="Create fancy text in three steps">
                        <li><span class="kft-step-number" aria-hidden="true">1</span><span>Enter text</span></li>
                        <li><span class="kft-step-number" aria-hidden="true">2</span><span>Choose a style</span></li>
                        <li><span class="kft-step-number" aria-hidden="true">3</span><span>Copy or download</span></li>
                    </ol>
                </div>
                <?php if ( has_post_thumbnail( $post ) ) : ?>
                    <figure class="kft-featured-artwork"><?php echo get_the_post_thumbnail( $post, 'medium_large', array( 'loading' => 'eager', 'decoding' => 'async', 'fetchpriority' => 'high' ) ); ?></figure>
                <?php endif; ?>
            </div>
            <div class="kft-page-meta"><span>Free · No sign-up · Runs in your browser</span>
                <nav aria-label="Generator guide"><a href="#how-to-use">How to use</a><a href="#choose-your-format">Text or image?</a><a href="#generator-faq">FAQs</a></nav>
            </div>
        </section>
    <?php else : ?>
    <section class="kreativ-page-hero <?php echo $article_hero_image ? 'kreativ-single-hero' : 'kreativ-page-hero-compact'; ?>">
        <div class="kreativ-page-hero-main">
            <div class="kreativ-page-eyebrow">
                <i class="<?php echo esc_attr( $view['icon'] ); ?>" aria-hidden="true"></i>
                <?php echo esc_html( $view['eyebrow'] ); ?>
            </div>

            <h1 class="kreativ-page-title"><?php echo esc_html( get_the_title( $post ) ); ?></h1>

            <?php if ( $page_summary ) : ?>
                <p class="kreativ-page-summary"><?php echo esc_html( wp_strip_all_tags( $page_summary ) ); ?></p>
            <?php endif; ?>

            <div class="kreativ-page-badges">
                <?php foreach ( $view['badges'] as $badge ) : ?>
                    <span class="kreativ-page-badge">
                        <i class="<?php echo esc_attr( $badge['icon'] ); ?>" aria-hidden="true"></i>
                        <?php echo esc_html( $badge['label'] ); ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if ( $article_hero_image ) : ?>
            <div class="kreativ-page-hero-side kreativ-single-hero-media">
                <div class="kreativ-single-hero-image-frame">
                    <?php echo $article_hero_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <?php endif; ?>

    <section class="kreativ-page-content">
        <?php if ( ! $is_fancy_generator ) : ?>
        <nav class="kreativ-post-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <?php if ( $view['breadcrumb_label'] && $view['breadcrumb_url'] ) : ?>
                <span aria-hidden="true">/</span>
                <a href="<?php echo esc_url( $view['breadcrumb_url'] ); ?>"><?php echo esc_html( $view['breadcrumb_label'] ); ?></a>
            <?php endif; ?>
        </nav>
        <?php endif; ?>

        <article class="kreativ-post-content">
            <?php if ( $holiday_guide_links ) : ?>
                <nav aria-labelledby="holiday-font-guides-heading">
                    <h2 id="holiday-font-guides-heading">More holiday font guides</h2>
                    <ul>
                        <?php foreach ( $holiday_guide_links as $label => $permalink ) : ?>
                            <li><a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $label ); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
            <?php endif; ?>
            <?php
            if ( 'article' === $content_kind ) {
                ob_start();
                the_content();
                $article_content = ob_get_clean();
                if ( $article_hero_image ) {
                    $article_content = $remove_featured_image( $article_content );
                }
                if ( function_exists( 'kreativ_ads_article_content' ) ) {
                    $article_content = kreativ_ads_article_content( $article_content, $post );
                }
                echo $article_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            } else {
                the_content();
            }
            ?>
        </article>

        <?php if ( 'tool' === $content_kind ) { echo function_exists( 'kreativ_ads_markup' ) ? kreativ_ads_markup( $post ) : ''; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

        <?php edit_post_link( 'Edit', '<p class="kreativ-post-meta-item kreativ-post-meta-edit">', '</p>' ); ?>
    </section>
</div>

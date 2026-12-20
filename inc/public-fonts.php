<?php
/** Each entry maps one Pro release to its existing public articles, preferred page first. */
function kreativ_original_post_map() {
    return array(
        'andrei-pro'                   => array( 2366, 222028 ),
        'dumitra'                      => array( 201306, 222044 ),
        'erini'                        => array( 201836, 222041 ),
        'gagoo'                        => array( 2612, 222020 ),
        'gross'                        => array( 1897, 222024 ),
        'handa'                        => array( 7054, 222032 ),
        'kreativ-imperfect-bold-serif' => array( 222135 ),
        'kreativ-imperfect-display'    => array( 223131 ),
        'kreativ-imperfect-italic'     => array( 223141 ),
        'kreativ-imperfect-narrow'     => array( 223132 ),
        'kreativ-imperfect-olden'      => array( 223767 ),
        'kreativ-imperfect-serif'      => array( 223123 ),
        'kreativ-imperfect-western'    => array( 223761 ),
        'maria'                        => array( 1846, 222022 ),
        'monomine'                     => array( 195152, 222035 ),
        'muralio'                      => array( 210601, 222046 ),
        'newparty'                     => array( 196753, 222037 ),
        'oceania'                      => array( 2358, 222030 ),
        'papira'                       => array( 199541, 222039 ),
        'toranaga'                     => array( 2371, 222026 ),
        'ultra-dm'                     => array( 2241, 222018 ),
        'kreativ-geometric-sans'       => array( 237185 ),
    );
}

function kreativ_original_post_key( $post ) {
    foreach ( kreativ_original_post_map() as $key => $ids ) {
        if ( in_array( (int) $post->ID, $ids, true ) ) {
            return $key;
        }
    }
    return '';
}

/** Public specimens use the static covers only. Never expose archive or private preview URLs. */
function kreativ_public_pro_families() {
    static $families = null;
    if ( null === $families ) {
        $families = array(
            'andrei-pro' => array( 'name' => 'Andrei Pro 2.0', 'styles' => 'Regular, Bold, Italic' ),
        );
        foreach ( kreativ_original_catalog() as $family ) {
            $slug = $family['slug'];
            if ( 'kreativ-geometric-sans' === $slug && ! is_array( get_option( kreativ_original_key( $slug ), false ) ) ) {
                continue;
            }
            $families[ $slug ] = array(
                'name'   => $family['name'],
                'styles' => implode( ', ', array_column( $family['styles'], 'name' ) ),
            );
        }
    }
    return $families;
}

function kreativ_public_original( $post ) {
    $slug = kreativ_original_post_key( $post );
    if ( ! $slug ) {
        return array();
    }
    $family = kreativ_public_pro_families()[ $slug ] ?? array();
    return $family ? array_merge( $family, array( 'slug' => $slug ) ) : array();
}

function kreativ_pro_family_gallery( $families ) {
    $map = kreativ_original_post_map();
    $articles = get_posts( array(
        'post__in' => array_merge( ...array_values( $map ) ), 'posts_per_page' => -1,
        'post_status' => 'publish', 'has_password' => false,
    ) );
    $articles = array_column( $articles, null, 'ID' );
    ?>
    <details class="kpro-gallery">
        <summary>Preview all <?php echo count( $families ); ?> Pro fonts</summary>
        <p id="font-library">Compare the styles in the current Pro downloads. Linked articles show the design in use and may describe earlier releases.</p>
        <ul role="list">
            <?php foreach ( $families as $key => $family ) :
                $link = '';
                foreach ( $map[ $key ] ?? array() as $id ) {
                    if ( isset( $articles[ $id ] ) && kreativ_is_font_post( $articles[ $id ] ) ) {
                        $link = get_permalink( $articles[ $id ] );
                        break;
                    }
                }
                ?>
                <li>
                    <img loading="lazy" decoding="async" width="960" height="540" src="<?php echo esc_url( get_theme_file_uri( '/assets/pro-library/' . $key . '.webp' ) ); ?>" alt="<?php echo esc_attr( $family['name'] . ' lettering sample' ); ?>">
                    <?php if ( $link ) : ?><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $family['name'] ); ?></a>
                    <?php else : ?><strong><?php echo esc_html( $family['name'] ); ?></strong><?php endif; ?>
                    <small><?php echo esc_html( $family['styles'] ); ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
        <a class="kpro-landing-link" href="#kpro-details-title">Read the Pro license summary</a>
    </details>
    <?php
}

function kreativ_public_original_action( $family ) {
    $target = 'andrei-pro' === $family['slug'] ? 'kpl-specimen-title' : 'kpl-family-' . $family['slug'];
    return array(
        'type'            => 'commercial',
        'eyebrow'         => 'Kreativ Font Foundry',
        'icon'            => 'fa-solid fa-font',
        'title'           => $family['name'] . ' is included in Kreativ Font Pro',
        'copy'            => 'The Pro edition includes ' . $family['styles'] . '. Review the commercial license and compare the other fonts included with lifetime access.',
        'primary_url'     => home_url( '/pro/' ),
        'primary_label'   => 'Explore Kreativ Font Pro',
        'primary_icon'    => 'fa-solid fa-arrow-right',
        'primary_rel'     => '',
        'secondary_url'   => home_url( '/pro/library/' ) . '#' . $target,
        'secondary_label' => 'Already a member? Open the library',
        'secondary_rel'   => 'nofollow',
        'secondary_blank' => false,
    );
}

/**
 * A package declaration is evidence about that download only. Never promote it
 * to reviewed commercial access or alter WordPress licensing metadata.
 */
function kreativ_imported_license_url( $post ) {
    if ( ! preg_match( '/^([a-z0-9-]+)-font-free-download$/D', $post->post_name, $matches ) ) {
        return '';
    }
    $base = home_url( '/wp-content/uploads/kreativ-fonts/' );
    $url = $base . $matches[1] . '/OFL.txt';
    $content = $post->post_content;
    // The first importer linked directly to a per-family ZIP. Later posts use the download handler.
    $direct = $base . 'packages/' . $matches[1] . '-kreativ.zip';
    $handler = home_url( '/?kfi_download=' . (int) $post->ID );
    if ( false === strpos( $content, 'kfi-license' ) ||
        false === strpos( $content, 'SIL Open Font License 1.1' ) ||
        false === strpos( $content, 'href="' . $url . '"' ) ||
        ( false === strpos( $content, 'href="' . $handler . '"' ) && false === strpos( $content, 'href="' . $direct . '"' ) ) ) {
        return '';
    }
    return $url;
}

function kreativ_font_license_record( $post ) {
    $status = kreativ_get_font_usage_rights( $post );
    $labels = kreativ_get_font_usage_rights_options();
    $source = esc_url_raw( get_post_meta( $post->ID, '_kreativ_font_license_source', true ), array( 'http', 'https' ) );
    $checked = get_post_meta( $post->ID, '_kreativ_font_license_checked', true );
    $package = kreativ_imported_license_url( $post );
    $label = $labels[ $status ];
    if ( 'unknown' === $status ) {
        $source = $package;
        $checked = '';
        if ( $package ) {
            $label = 'Package lists SIL OFL 1.1. Check the included license.';
            // Compared the license in the IBM Plex Sans ZIP with its public OFL.txt.
            if ( 231088 === (int) $post->ID && 'ibm-plex-sans-font-free-download' === $post->post_name ) {
                $label = 'SIL Open Font License 1.1 (OFL.txt in the ZIP)';
                $checked = '2026-12-20';
            }
        }
    }
    return compact( 'status', 'source', 'checked', 'label', 'package' );
}

// Avoid the importer’s blanket commercial claim in cards, H1 and document titles.
function kreativ_font_public_title( $title, $id = 0 ) {
    if ( ! $id || is_admin() || false === strpos( $title, '(Commercial Use)' ) ) {
        return $title;
    }
    $post = get_post( $id );
    if ( $post && preg_match( '/-font-free-download$/D', $post->post_name ) && 'commercial_use' !== kreativ_get_font_usage_rights( $post ) ) {
        return preg_replace( '/\s*\(Commercial Use\)\s*$/i', '', $title );
    }
    return $title;
}
add_filter( 'the_title', 'kreativ_font_public_title', 20, 2 );
add_filter( 'single_post_title', 'kreativ_font_public_title', 20, 2 );

function kreativ_original_design_note( $slug ) {
    $notes = array(
        'andrei-pro' => 'Try Andrei Pro for speech bubbles and handwritten notes. Compare the alternate capital A in your opening word and use Bold for emphasis.',
        'dumitra' => 'Dumitra’s painterly strokes suit a signature on a print or a short stationery heading. Leave room around the lettering and set the address in a plain sans.',
        'erini' => 'Use Erini for a playful book title. Compare Regular and Bold over the actual illustration to see which stays clear.',
        'gagoo' => 'GaGoo’s rounded forms bring a playful rhythm to short names. Try it on a sticker and check the smallest spaces at print size.',
        'gross' => 'Set one or two words in Gross for a bold poster headline. Pair it with a much lighter face for the venue and date.',
        'handa' => 'Handa brings pencil-like handwriting to captions and sketches. Test a line at the final size to make sure fine marks survive printing.',
        'kreativ-imperfect-bold-serif' => 'Use the heavy, uneven serifs for a short cover title. Leave extra space above a smaller subtitle to keep the two lines distinct.',
        'kreativ-imperfect-display' => 'Try a single expressive headline on a gig poster, then check the irregular spacing between repeated letters.',
        'kreativ-imperfect-italic' => 'Use this slanted lettering for a pull quote or a brief aside. Leave extra room at the right edge of a narrow text box.',
        'kreativ-imperfect-narrow' => 'Test this narrow style on a bottle neck or a tall label. Check the smallest counters before reducing the type size.',
        'kreativ-imperfect-olden' => 'Try Olden on a heritage label with a short place name. Keep the date and ingredients in simpler lettering.',
        'kreativ-imperfect-serif' => 'Use the uneven serifs on a small press cover. Compare a centred title with a left-aligned setting before adding illustration.',
        'kreativ-imperfect-western' => 'Try Western on a bold event poster or a badge. Set a short title in an arc and check the gaps on the inside curve.',
        'maria' => 'Maria combines handwritten forms with slab details. Try it on a bakery label and check the product name from shelf distance.',
        'monomine' => 'Compare Monomine’s three weights on a handwritten invitation. Save Light for larger lines where its fine strokes stay visible.',
        'muralio' => 'Use Muralio for a hand-painted sign or mural concept. Check the word at a distance before scaling it up to the wall.',
        'newparty' => 'Compare the three NewParty weights for an invitation heading. Pair the script with plain lettering for the time and address.',
        'oceania' => 'Use Oceania on a travel postcard or a beach event title. Proof the lettering against the brightest part of the photograph.',
        'papira' => 'Papira’s loose, wide script needs room to spread. Try a short greeting on a landscape card before fitting it into a narrow design.',
        'toranaga' => 'Try the bamboo-like strokes of Toranaga in a short display heading. Check that the release includes every character in your text.',
        'ultra-dm' => 'Try Ultra DM on a music poster or a single-line cover title. Compare the spacing in pairs of capitals at thumbnail size.',
    );
    return $notes[ $slug ] ?? '';
}

function kreativ_public_font_summary( $post ) {
    $family = kreativ_public_original( $post );
    if ( $family && 'kreativ-geometric-sans' !== $family['slug'] ) {
        return kreativ_original_design_note( $family['slug'] );
    }
    if ( kreativ_imported_license_url( $post ) ) {
        $name = preg_replace( '/ Font Free Download.*$/i', '', $post->post_title );
        return 'Preview ' . $name . ', compare its styles and character coverage, and review the included OFL.txt before downloading the font package.';
    }
    return '';
}

<?php
require_once __DIR__ . '/pro-fancy-text.php';
require_once __DIR__ . '/pro-pairing.php';
require_once __DIR__ . '/pro-naming.php';

add_filter( 'render_block_surecart/saved-items-dialog', static function ( $markup ) {
    return is_page( array( 'checkout', 'checkout-2', 'welcome-to-kreativ-font-pro' ) ) ? '' : $markup;
} );

/** Fail closed unless a published SureMembers group has explicitly been selected. */
function kreativ_pro_has_access() {
    if ( current_user_can( 'manage_options' ) ) { return true; }
    if ( ! is_user_logged_in() ) { return false; }
    $group = (int) get_option( 'kreativ_pro_suremembers_group', 0 );
    $class = '\\SureMembers\\Inc\\Access_Groups';
    if ( $group < 1 || ! defined( 'SUREMEMBERS_POST_TYPE' ) || ! is_callable( array( $class, 'check_if_user_has_access' ) ) || get_post_type( $group ) !== SUREMEMBERS_POST_TYPE || 'publish' !== get_post_status( $group ) ) { return false; }
    return true === $class::check_if_user_has_access( array( $group ), get_current_user_id() );
}

function kreativ_pro_save_membership_group() {
    if ( ! current_user_can( 'manage_options' ) ) { wp_die( '', '', array( 'response' => 403 ) ); }
    check_admin_referer( 'kreativ_pro_membership_group' );
    $group = isset( $_POST['pro_group'] ) ? absint( wp_unslash( $_POST['pro_group'] ) ) : 0;
    if ( $group && ( ! defined( 'SUREMEMBERS_POST_TYPE' ) || get_post_type( $group ) !== SUREMEMBERS_POST_TYPE || 'publish' !== get_post_status( $group ) ) ) {
        wp_die( esc_html__( 'Choose a published SureMembers access group.', 'kreativfont' ), '', array( 'response' => 400 ) );
    }
    update_option( 'kreativ_pro_suremembers_group', $group, false );
    wp_safe_redirect( admin_url( 'admin.php?page=kreativ-pro-workspace' ) );
    exit;
}
add_action( 'admin_post_kreativ_pro_membership_group', 'kreativ_pro_save_membership_group' );
/** Private overview for the Kreativ Font Pro work in progress. */
function kreativ_pro_workspace_menu() {
    add_menu_page( 'Kreativ Font Pro', 'Kreativ Font Pro', 'manage_options', 'kreativ-pro-workspace', 'kreativ_pro_workspace_page', 'dashicons-art', 59 );
}
add_action( 'admin_menu', 'kreativ_pro_workspace_menu' );

function kreativ_pro_workspace_assets( $hook ) {
    if ( 'toplevel_page_kreativ-pro-workspace' !== $hook || ! current_user_can( 'manage_options' ) ) {
        return;
    }
    wp_enqueue_style( 'kreativ-pro-workspace', get_template_directory_uri() . '/css/kreativ-pro-workspace.css', array(), kreativ_asset_version( '/css/kreativ-pro-workspace.css' ) );
    wp_enqueue_script( 'kreativ-pro-workspace', get_template_directory_uri() . '/js/kreativ-pro-workspace.js', array(), kreativ_asset_version( '/js/kreativ-pro-workspace.js' ), true );
}
add_action( 'admin_enqueue_scripts', 'kreativ_pro_workspace_assets' );

function kreativ_pro_sort_releases( $items ) {
    uasort( $items, static function ( $first, $second ) {
        // The original collection was released as one batch. Keep catalog order for items added on the same day.
        return strcmp( $second['added_to_pro'] ?? '2026-12-08', $first['added_to_pro'] ?? '2026-12-08' );
    } );
    return $items;
}

function kreativ_pro_workspace_fonts() {
    $andrei = array( 'slug' => 'andrei-pro', 'name' => 'Andrei Pro', 'added_to_pro' => '2026-12-08' );
    $families = kreativ_pro_sort_releases( array_merge( array( $andrei ), kreativ_original_catalog() ) );
    $cards = array();
    foreach ( $families as $family ) {
        $slug = $family['slug'];
        if ( 'andrei-pro' === $slug ) {
            if ( ! class_exists( 'ZipArchive' ) || false === kreativ_pro_library_bytes() ) { continue; }
            $preview = html_entity_decode( kreativ_pro_library_resource_url( 'regular' ), ENT_QUOTES, 'UTF-8' );
            $target = 'kpl-specimen-title';
        } else {
            if ( ! is_array( get_option( kreativ_original_key( $slug ), false ) ) ) { continue; }
            $preview = kreativ_original_url( $slug, $family['styles'][0]['id'] );
            $target = 'kpl-family-' . $slug;
        }
        $cards[] = array(
            'name'    => $family['name'],
            'preview' => $preview,
            'url'     => home_url( '/pro/library/' ) . '#' . $target,
        );
        if ( 3 === count( $cards ) ) { break; }
    }
    return $cards;
}

function kreativ_pro_workspace_tools() {
    return kreativ_pro_sort_releases( array(
        array(
            'name'        => 'Original geometric generator',
            'path'        => '/pro/geometric-generator/',
            'description' => 'Shape a display font and download TTF and WOFF2 with a resale license.',
            'thumbnail'   => 'geometric-generator.webp',
            'added_to_pro' => '2026-12-14',
        ),
        array(
            'name'        => 'Font Name Pro',
            'path'        => '/pro/naming/',
            'description' => 'Generate names and save a shortlist for your next type family.',
            'thumbnail'   => 'font-name.webp',
            'added_to_pro' => '2026-12-09',
        ),
        array(
            'name'        => 'Font Pairing Pro',
            'path'        => '/pro/pairing/',
            'description' => 'Compare headline and body fonts using your own text.',
            'thumbnail'   => 'font-pairing.webp',
            'added_to_pro' => '2026-12-09',
        ),
        array(
            'name'        => 'Fancy Text Pro',
            'path'        => '/pro/fancy-text/',
            'description' => 'Create and export a text graphic or font specimen.',
            'thumbnail'   => 'fancy-text.webp',
            'added_to_pro' => '2026-12-08',
        ),
    ) );
}

function kreativ_pro_workspace_page() {
    if ( ! kreativ_pro_has_access() || ( is_admin() && ! current_user_can( 'manage_options' ) ) ) {
        wp_die( esc_html__( 'You are not allowed to access this page.', 'kreativfont' ), '', array( 'response' => 403 ) );
    }
    nocache_headers();

    $in_admin = is_admin();
    $fonts = kreativ_pro_workspace_fonts();
    $design_packs = kreativ_pro_design_packs();
    $available_packs = kreativ_pro_sort_releases( array_filter( $design_packs, 'kreativ_pro_design_pack_ready' ) );
    $tools = kreativ_pro_workspace_tools();
    ?>
    <div class="<?php echo $in_admin ? 'wrap kfp-workspace' : 'container kfp-workspace kfp-front'; ?>">
        <header class="kfp-hero">
            <h1 id="kfp-title">Your Pro workspace</h1>
            <p>Find the latest fonts, tools, and design assets added to Pro.</p>
            <div class="kfp-actions">
                <a class="kfp-primary" href="<?php echo esc_url( home_url( '/pro/library/' ) ); ?>">Browse font library <span aria-hidden="true">→</span></a>
                <a class="kfp-link" href="#kfp-tools">Tools <span aria-hidden="true">↓</span></a>
                <?php if ( $available_packs ) : ?>
                    <a class="kfp-link" href="#kfp-design-assets">Design <span aria-hidden="true">↓</span></a>
                <?php endif; ?>
            </div>
        </header>

        <section class="kfp-section" id="kfp-fonts" aria-labelledby="kfp-fonts-title">
            <div class="kfp-section-heading">
                <h2 id="kfp-fonts-title">Fonts</h2>
                <a class="kfp-link" href="<?php echo esc_url( home_url( '/pro/library/' ) ); ?>">View all fonts <span aria-hidden="true">→</span></a>
            </div>
            <?php if ( $fonts ) : ?>
                <div class="kfp-catalog-grid">
                    <?php foreach ( $fonts as $font ) : ?>
                        <article class="kfp-catalog-card">
                            <div class="kfp-cover kfp-font-cover" aria-hidden="true"><span data-workspace-font="<?php echo esc_url( $font['preview'] ); ?>">Aa</span></div>
                            <div class="kfp-card-copy">
                                <h3><?php echo esc_html( $font['name'] ); ?></h3>
                                <a class="kfp-link" href="<?php echo esc_url( $font['url'] ); ?>" aria-label="<?php echo esc_attr( 'Preview and download ' . $font['name'] ); ?>">Preview &amp; download <span aria-hidden="true">→</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else : ?>
                <p>Open the font library to check which families are available.</p>
            <?php endif; ?>
        </section>

        <section class="kfp-section" id="kfp-tools" aria-labelledby="kfp-tools-title">
            <h2 id="kfp-tools-title">Tools</h2>
            <div class="kfp-catalog-grid">
                <?php foreach ( array_slice( $tools, 0, 3 ) as $tool ) : ?>
                    <article class="kfp-catalog-card">
                        <img class="kfp-cover" src="<?php echo esc_url( get_theme_file_uri( '/assets/pro-workspace/' . $tool['thumbnail'] ) ); ?>" width="800" height="450" alt="" loading="lazy" decoding="async">
                        <div class="kfp-card-copy">
                            <h3><?php echo esc_html( $tool['name'] ); ?></h3>
                            <p><?php echo esc_html( $tool['description'] ); ?></p>
                            <a class="kfp-link" href="<?php echo esc_url( home_url( $tool['path'] ) ); ?>" aria-label="<?php echo esc_attr( 'Open ' . $tool['name'] ); ?>">Open tool <span aria-hidden="true">→</span></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <details class="kfp-more">
                <summary>More tools</summary>
                <ul>
                    <?php foreach ( array_slice( $tools, 3 ) as $tool ) : ?>
                        <li><a class="kfp-link" href="<?php echo esc_url( home_url( $tool['path'] ) ); ?>"><?php echo esc_html( $tool['name'] ); ?></a></li>
                    <?php endforeach; ?>
                    <li><a class="kfp-link" href="<?php echo esc_url( kreativ_pro_workspace_link( 'geometric' ) ); ?>">Geometric study</a></li>
                    <li><a class="kfp-link" href="<?php echo esc_url( kreativ_pro_workspace_link( 'generator' ) ); ?>">Roboto Flex prototype</a></li>
                </ul>
            </details>
        </section>

        <?php kreativ_pro_design_assets_section( $design_packs, $available_packs ); ?>

        <section class="kfp-section kfp-help" aria-labelledby="kfp-help-title">
            <h2 id="kfp-help-title">Downloads and licensing</h2>
            <p>Download each family from its page in the library. Check the license in the package for covered uses and limits before starting a project.</p>
            <div class="kfp-help-links">
                <a class="kfp-link" href="<?php echo esc_url( home_url( '/customer-dashboard' ) ); ?>">Orders and receipts <span aria-hidden="true">→</span></a>
                <a class="kfp-link" href="<?php echo esc_url( home_url( '/blog/contact' ) ); ?>">Contact support <span aria-hidden="true">→</span></a>
            </div>
        </section>

        <?php if ( $in_admin ) : ?>
            <section class="kfp-section kfp-setup" aria-labelledby="kfp-setup-title">
                <h2 id="kfp-setup-title">Pro membership access</h2>
                <p>Select the published SureMembers access group connected to your Pro purchase. Until a group is selected, only administrators can enter.</p>
                <?php if ( defined( 'SUREMEMBERS_POST_TYPE' ) ) : ?>
                    <?php
                    $groups = get_posts( array(
                        'post_type'   => SUREMEMBERS_POST_TYPE,
                        'post_status' => 'publish',
                        'numberposts' => -1,
                        'orderby'     => 'title',
                        'order'       => 'ASC',
                    ) );
                    $selected_group = (int) get_option( 'kreativ_pro_suremembers_group', 0 );
                    ?>
                    <form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
                        <input type="hidden" name="action" value="kreativ_pro_membership_group">
                        <?php wp_nonce_field( 'kreativ_pro_membership_group' ); ?>
                        <label for="kfp-group">SureMembers group</label>
                        <select id="kfp-group" name="pro_group">
                            <option value="0">Administrators only</option>
                            <?php foreach ( $groups as $group ) : ?>
                                <option value="<?php echo esc_attr( $group->ID ); ?>" <?php selected( $selected_group, (int) $group->ID ); ?>><?php echo esc_html( $group->post_title ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="button">Save access group</button>
                    </form>
                <?php else : ?>
                    <p>Activate SureMembers to select a group.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
    <?php
}

/** The front-end routes use ordinary WordPress authentication. */
function kreativ_pro_front_route() {
    $request_path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
    $base_path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
    $base_path = '/' . trim( (string) $base_path, '/' );
    $base_path = '/' === $base_path ? '' : $base_path;
    $path = rtrim( (string) $request_path, '/' );
    $routes = array( $base_path . '/pro' => 'landing', $base_path . '/pro/workspace' => 'overview', $base_path . '/pro/geometric' => 'geometric', $base_path . '/pro/generator' => 'generator', $base_path . '/pro/geometric-generator' => 'geometric-generator', $base_path . '/pro/library' => 'library', $base_path . '/pro/fancy-text' => 'fancy-text', $base_path . '/pro/pairing' => 'pairing', $base_path . '/pro/naming' => 'naming' );
    return $routes[ $path ] ?? '';
}

function kreativ_pro_workspace_link( $route ) {
    if ( kreativ_pro_front_route() ) {
        return home_url( 'geometric' === $route ? '/pro/geometric/' : '/pro/generator/' );
    }
    return admin_url( 'geometric' === $route ? 'tools.php?page=kreativ-geometric-study' : 'tools.php?page=kreativ-font-generator' );
}

function kreativ_pro_tool_navigation( $active ) {
    $links = array(
        'workspace'  => array( '/pro/workspace/', 'Pro workspace' ),
        'fancy-text' => array( '/pro/fancy-text/', 'Fancy Text' ),
        'pairing'    => array( '/pro/pairing/', 'Font Pairing' ),
        'naming'     => array( '/pro/naming/', 'Font Name' ),
    );
    ?>
    <nav class="kpt-nav" aria-label="Pro tools">
        <?php foreach ( $links as $tool => $link ) : ?>
            <a href="<?php echo esc_url( home_url( $link[0] ) ); ?>"<?php if ( $active === $tool ) : ?> aria-current="page"<?php endif; ?>>
                <?php if ( 'workspace' === $tool ) : ?><span aria-hidden="true">←</span> <?php endif; ?>
                <?php echo esc_html( $link[1] ); ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php
}

function kreativ_pro_front_no_cache() {
    if ( kreativ_pro_front_route() && ! defined( 'DONOTCACHEPAGE' ) ) {
        define( 'DONOTCACHEPAGE', true );
    }
}
add_action( 'init', 'kreativ_pro_front_no_cache', 0 );

function kreativ_pro_front_navigation( $items, $args ) {
    if ( isset( $args->theme_location ) && 'primary' === $args->theme_location ) {
        $destination = kreativ_pro_has_access() ? '/pro/workspace/' : '/pro/';
        $items .= '<li class="menu-item kreativ-pro-nav"><a href="' . esc_url( home_url( $destination ) ) . '">'
            . '<span class="kreativ-pro-menu-label">PRO <sup class="kreativ-pro-menu-new">NEW</sup></span></a></li>';
    }
    return $items;
}
add_filter( 'wp_nav_menu_items', 'kreativ_pro_front_navigation', 10, 2 );

function kreativ_pro_front_assets() {
    $route = kreativ_pro_front_route();
    if ( ! $route || ( 'landing' !== $route && ! kreativ_pro_has_access() ) ) {
        return;
    }
    $uri = get_template_directory_uri();
    if ( in_array( $route, array( 'fancy-text', 'pairing', 'naming' ), true ) ) {
        wp_enqueue_style( 'kreativ-pro-workspace', $uri . '/css/kreativ-pro-workspace.css', array( 'kreativ-styles' ), kreativ_asset_version( '/css/kreativ-pro-workspace.css' ) );
    }
    if ( 'landing' === $route ) {
        wp_enqueue_style( 'kreativ-pro-landing', $uri . '/css/kreativ-pro-landing.css', array( 'kreativ-styles' ), kreativ_asset_version( '/css/kreativ-pro-landing.css' ) );
    } elseif ( 'overview' === $route ) {
        wp_enqueue_style( 'kreativ-pro-workspace', $uri . '/css/kreativ-pro-workspace.css', array( 'kreativ-styles' ), kreativ_asset_version( '/css/kreativ-pro-workspace.css' ) );
        wp_enqueue_script( 'kreativ-pro-workspace', $uri . '/js/kreativ-pro-workspace.js', array(), kreativ_asset_version( '/js/kreativ-pro-workspace.js' ), true );
    } elseif ( 'library' === $route ) {
        wp_enqueue_style( 'kreativ-pro-library', $uri . '/css/kreativ-pro-library.css', array( 'kreativ-styles' ), kreativ_asset_version( '/css/kreativ-pro-library.css' ) );
        wp_enqueue_script( 'kreativ-pro-library', $uri . '/js/kreativ-pro-library.js', array(), kreativ_asset_version( '/js/kreativ-pro-library.js' ), true );
        wp_localize_script( 'kreativ-pro-library', 'kreativProLibrary', array( 'fonts' => array( 'regular' => html_entity_decode( kreativ_pro_library_resource_url( 'regular' ), ENT_QUOTES, 'UTF-8' ), 'bold' => html_entity_decode( kreativ_pro_library_resource_url( 'bold' ), ENT_QUOTES, 'UTF-8' ), 'italic' => html_entity_decode( kreativ_pro_library_resource_url( 'italic' ), ENT_QUOTES, 'UTF-8' ) ) ) );
    } elseif ( 'naming' === $route ) {
        wp_enqueue_style( 'kreativ-pro-naming', $uri . '/css/kreativ-pro-naming.css', array( 'kreativ-pro-workspace' ), kreativ_asset_version( '/css/kreativ-pro-naming.css' ) );
        wp_enqueue_script( 'kreativ-pro-naming', $uri . '/js/kreativ-pro-naming.js', array(), kreativ_asset_version( '/js/kreativ-pro-naming.js' ), true );
    } elseif ( 'pairing' === $route ) {
        wp_enqueue_style( 'kreativ-pro-pairing', $uri . '/css/kreativ-pro-pairing.css', array( 'kreativ-pro-workspace' ), kreativ_asset_version( '/css/kreativ-pro-pairing.css' ) );
        wp_enqueue_script( 'kreativ-pro-pairing', $uri . '/js/kreativ-pro-pairing.js', array(), kreativ_asset_version( '/js/kreativ-pro-pairing.js' ), true );
    } elseif ( 'fancy-text' === $route ) {
        wp_enqueue_style( 'kreativ-pro-fancy-text', $uri . '/css/kreativ-pro-fancy-text.css', array( 'kreativ-pro-workspace' ), kreativ_asset_version( '/css/kreativ-pro-fancy-text.css' ) );
        wp_enqueue_script( 'kreativ-pro-fancy-text', $uri . '/js/kreativ-pro-fancy-text.js', array(), kreativ_asset_version( '/js/kreativ-pro-fancy-text.js' ), true );
    } elseif ( 'geometric' === $route ) {
        wp_enqueue_style( 'kreativ-geometric-study', $uri . '/css/kreativ-geometric-study.css', array( 'kreativ-styles' ), kreativ_asset_version( '/css/kreativ-geometric-study.css' ) );
        wp_enqueue_script( 'kreativ-geometric-study', $uri . '/js/kreativ-geometric-study.js', array(), kreativ_asset_version( '/js/kreativ-geometric-study.js' ), true );
        wp_localize_script( 'kreativ-geometric-study', 'kreativGeometricStudy', array( 'workerUrl' => $uri . '/js/kreativ-geometric-study-worker.js', 'sourceUrl' => $uri . '/assets/font-generator/geometric-source.txt' ) );
    } elseif ( 'geometric-generator' === $route ) {
        kreativ_enqueue_original_geometric_generator();
    } else {
        wp_enqueue_style( 'kreativ-font-generator', $uri . '/css/kreativ-font-generator.css', array( 'kreativ-styles' ), kreativ_asset_version( '/css/kreativ-font-generator.css' ) );
        wp_enqueue_script( 'kreativ-font-generator', $uri . '/js/kreativ-font-generator.js', array(), kreativ_asset_version( '/js/kreativ-font-generator.js' ), true );
        wp_localize_script( 'kreativ-font-generator', 'kreativFontGenerator', array( 'fontUrl' => $uri . '/assets/font-generator/RobotoFlex-variable.ttf', 'workerUrl' => $uri . '/js/kreativ-font-generator-worker.js' ) );
    }
}
add_action( 'wp_enqueue_scripts', 'kreativ_pro_front_assets', 30 );

function kreativ_pro_public_title() {
    return 'Kreativ Font Pro | Original Fonts and Typography Tools for Commercial Projects';
}

function kreativ_pro_front_render() {
    $route = kreativ_pro_front_route();
    if ( ! $route ) {
        return;
    }
    nocache_headers();
    if ( 'landing' === $route ) {
        // Only this public offer can appear in search. Keep private routes below fail-closed.
        add_filter( 'pre_get_document_title', 'kreativ_pro_public_title' );
        $GLOBALS['kreativ_meta_description_override'] = 'Explore original Kreativ Font families, compare free and Pro typography tools, and get lifetime access to fonts and design assets for commercial projects.';
        global $wp_query;
        $wp_query->is_404 = false;
        status_header( 200 );
        get_header();
        require __DIR__ . '/pro-landing.php';
        get_footer();
        exit;
    }
    header( 'X-Robots-Tag: noindex, nofollow', true );
    if ( ! is_user_logged_in() ) {
        $paths = array( 'overview' => '/pro/workspace/', 'geometric' => '/pro/geometric/', 'generator' => '/pro/generator/', 'geometric-generator' => '/pro/geometric-generator/', 'library' => '/pro/library/', 'fancy-text' => '/pro/fancy-text/', 'pairing' => '/pro/pairing/', 'naming' => '/pro/naming/' );
        wp_safe_redirect( wp_login_url( home_url( $paths[ $route ] ) ) );
        exit;
    }
    if ( ! kreativ_pro_has_access() ) {
        wp_die( esc_html__( 'You are not allowed to access this page.', 'kreativfont' ), '', array( 'response' => 403 ) );
    }
    global $wp_query;
    $wp_query->is_404 = false;
    status_header( 200 );
    get_header();
    if ( 'overview' === $route ) {
        kreativ_pro_workspace_page();
    } elseif ( 'library' === $route ) {
        kreativ_pro_library_page();
    } elseif ( 'naming' === $route ) {
        kreativ_pro_naming_page();
    } elseif ( 'pairing' === $route ) {
        kreativ_pro_pairing_page();
    } elseif ( 'fancy-text' === $route ) {
        kreativ_pro_fancy_text_page();
    } elseif ( 'geometric' === $route ) {
        kreativ_geometric_study_admin_page();
    } elseif ( 'geometric-generator' === $route ) {
        kreativ_original_geometric_generator_page();
    } else {
        kreativ_font_generator_admin_page();
    }
    get_footer();
    exit;
}
add_action( 'template_redirect', 'kreativ_pro_front_render', -100 );

function kreativ_pro_design_packs() {
    return array(
        'noire-scapes' => array(
            'name'        => 'Noire Scapes',
            'added_to_pro' => '2026-12-12',
            'description' => 'Dark skies, fog and coastal scenes for covers, posters and type specimens.',
            'format'      => '7 JPG photographs',
            'alt'         => 'A dark, foggy lakeshore from Noire Scapes',
            'download'    => array( 'bytes' => 7976564, 'sha' => '33ad6a60d23dbfa60b6f0c779a0e95a00b6bbdbf673bc05a4df6bcce63468393' ),
            'preview'     => array( 'bytes' => 7270, 'sha' => '824863256af03f6a54d346bf0b08ffdaf70d6955eaf5dde3ece0f4c91ebe4cc0' ),
        ),
        'red-wool' => array(
            'name'        => 'Red Wool',
            'added_to_pro' => '2026-12-12',
            'description' => 'Warm red textile close-ups for editorial layouts, backgrounds and lettering.',
            'format'      => '7 PNG photographs',
            'alt'         => 'A deep-red wool close-up from Red Wool',
            'download'    => array( 'bytes' => 30536742, 'sha' => '96420c3bb7a0827161482a51f04b84b2e1ce6deca984b410c9a2799bd539a063' ),
            'preview'     => array( 'bytes' => 22048, 'sha' => '723cef1cd0412266a0a64ca3a28eccdcad52c0f905237fd78d1c5ea75c165d26' ),
        ),
        'old-brush-strokes' => array(
            'name'        => 'Old Brush Strokes',
            'added_to_pro' => '2026-12-14',
            'description' => 'Vintage paint textures in ochre, rust and teal for posters, lettering and editorial backgrounds.',
            'format'      => '4 PNG textures · 2432 × 1664 px',
            'alt'         => 'Weathered brush strokes in ochre, rust and teal',
            'download'    => array( 'bytes' => 31105636, 'sha' => '64ff3d643d1ada8195b1866a2d150f1028520a7c4cf2a81714a8985254046c9a' ),
            'preview'     => array( 'bytes' => 159966, 'sha' => '657ff8ed2c13d75ce395edf3b606643324b3e067015b1f0b95f361b7a46ac893' ),
            'poster'      => array( 'layout' => 'poster', 'font' => 'muralio-style-1', 'text' => "Painted\nLetters" ),
        ),
    );
}

function kreativ_pro_design_pack_ready( $pack ) {
    return (bool) get_option( 'kreativ_pro_design_ready_' . $pack['download']['sha'], false );
}

function kreativ_pro_design_asset_url( $slug, $kind ) {
    $url = add_query_arg( array( 'action' => 'kreativ_pro_design_asset', 'pack' => $slug, 'resource' => $kind ), admin_url( 'admin-post.php' ) );
    return wp_nonce_url( $url, 'kreativ_pro_design_asset' );
}

/**
 * Store and retrieve private assets in bounded, non-autoloaded options.
 * The pack becomes visible only after both resources have been saved and checked.
 */
function kreativ_pro_design_asset_stream( $resource, $upload = null ) {
    $writing = null !== $upload;
    $stream = fopen( $writing ? $upload : 'php://temp', $writing ? 'rb' : 'w+b' );
    if ( false === $stream ) {
        return false;
    }

    $chunk_size = 384 * 1024;
    $hash = hash_init( 'sha256' );
    for ( $offset = 0, $index = 0; $offset < $resource['bytes']; $offset += $chunk_size, ++$index ) {
        $key = 'kreativ_pro_design_' . $resource['sha'] . '_' . $index;
        $length = min( $chunk_size, $resource['bytes'] - $offset );
        if ( $writing ) {
            $bytes = fread( $stream, $length );
        } else {
            $encoded = get_option( $key, false );
            $bytes = is_string( $encoded ) ? base64_decode( $encoded, true ) : false;
        }
        if ( false === $bytes || strlen( $bytes ) !== $length ) {
            fclose( $stream );
            return false;
        }
        if ( $writing ) {
            $encoded = base64_encode( $bytes );
            $saved = add_option( $key, $encoded, '', false ) || get_option( $key, false ) === $encoded;
        } else {
            $saved = fwrite( $stream, $bytes ) === $length;
        }
        if ( ! $saved ) {
            fclose( $stream );
            return false;
        }
        hash_update( $hash, $bytes );
    }

    if ( ! hash_equals( $resource['sha'], hash_final( $hash ) ) ) {
        fclose( $stream );
        return false;
    }
    if ( $writing ) {
        fclose( $stream );
        return true;
    }
    rewind( $stream );
    return $stream;
}

function kreativ_pro_install_design_pack() {
    kreativ_pro_library_authorize( true );
    check_admin_referer( 'kreativ_pro_install_design_pack' );
    $slug = isset( $_POST['pack'] ) ? sanitize_key( wp_unslash( $_POST['pack'] ) ) : '';
    $pack = kreativ_pro_design_packs()[ $slug ] ?? null;
    if ( ! $pack ) {
        wp_die( esc_html__( 'Design pack unavailable.', 'kreativfont' ), '', array( 'response' => 404 ) );
    }

    $files = array();
    foreach ( array( 'download', 'preview' ) as $kind ) {
        $file = $_FILES[ $kind ] ?? array();
        $path = $file['tmp_name'] ?? '';
        if ( UPLOAD_ERR_OK !== ( $file['error'] ?? null ) || ! is_string( $path ) || ! is_uploaded_file( $path ) ) {
            wp_die( esc_html__( 'The upload was incomplete. Check the server’s upload limit.', 'kreativfont' ), '', array( 'response' => 400 ) );
        }
        $checksum = hash_file( 'sha256', $path );
        if ( filesize( $path ) !== $pack[ $kind ]['bytes'] || ! $checksum || ! hash_equals( $pack[ $kind ]['sha'], $checksum ) ) {
            wp_die( esc_html__( 'The files do not match the prepared pack.', 'kreativfont' ), '', array( 'response' => 400 ) );
        }
        $files[ $kind ] = $path;
    }

    foreach ( $files as $kind => $path ) {
        if ( ! kreativ_pro_design_asset_stream( $pack[ $kind ], $path ) ) {
            wp_die( esc_html__( 'Private storage could not save the pack. Try uploading it again.', 'kreativfont' ), '', array( 'response' => 500 ) );
        }
    }
    add_option( 'kreativ_pro_design_ready_' . $pack['download']['sha'], true, '', false );
    if ( ! kreativ_pro_design_pack_ready( $pack ) ) {
        wp_die( esc_html__( 'The pack could not be activated.', 'kreativfont' ), '', array( 'response' => 500 ) );
    }
    wp_safe_redirect( home_url( '/pro/workspace/#kfp-design-assets' ) );
    exit;
}
add_action( 'admin_post_kreativ_pro_install_design_pack', 'kreativ_pro_install_design_pack' );

function kreativ_pro_send_design_asset() {
    kreativ_pro_library_authorize();
    check_admin_referer( 'kreativ_pro_design_asset' );
    $slug = isset( $_GET['pack'] ) ? sanitize_key( wp_unslash( $_GET['pack'] ) ) : '';
    $kind = isset( $_GET['resource'] ) ? sanitize_key( wp_unslash( $_GET['resource'] ) ) : '';
    $pack = kreativ_pro_design_packs()[ $slug ] ?? null;
    if ( ! $pack || ! in_array( $kind, array( 'download', 'preview' ), true ) || ! kreativ_pro_design_pack_ready( $pack ) ) {
        wp_die( esc_html__( 'Design asset unavailable.', 'kreativfont' ), '', array( 'response' => 404 ) );
    }
    $stream = kreativ_pro_design_asset_stream( $pack[ $kind ] );
    if ( false === $stream ) {
        wp_die( esc_html__( 'Design asset unavailable.', 'kreativfont' ), '', array( 'response' => 503 ) );
    }

    if ( 'download' === $kind ) {
        header( 'Content-Type: application/zip' );
        header( 'Content-Disposition: attachment; filename="' . $slug . '.zip"' );
    } else {
        header( 'Content-Type: image/webp' );
    }
    header( 'Content-Length: ' . $pack[ $kind ]['bytes'] );
    fpassthru( $stream );
    fclose( $stream );
    exit;
}
add_action( 'admin_post_kreativ_pro_design_asset', 'kreativ_pro_send_design_asset' );
add_action( 'admin_post_nopriv_kreativ_pro_design_asset', 'kreativ_pro_send_design_asset' );

function kreativ_pro_design_asset_cards( $packs ) {
    ?>
    <div class="kfp-catalog-grid">
        <?php foreach ( $packs as $slug => $pack ) : ?>
            <article class="kfp-catalog-card kfp-design-pack">
                <img class="kfp-cover" src="<?php echo esc_url( kreativ_pro_design_asset_url( $slug, 'preview' ) ); ?>" width="960" height="540" alt="<?php echo esc_attr( $pack['alt'] ); ?>" loading="lazy" decoding="async">
                <div class="kfp-card-copy">
                    <h3><?php echo esc_html( $pack['name'] ); ?></h3>
                    <p><?php echo esc_html( $pack['description'] ); ?></p>
                    <p class="kfp-design-meta"><?php echo esc_html( $pack['format'] . ' · ' . size_format( $pack['download']['bytes'], 1 ) ); ?></p>
                    <p class="kfp-design-meta">Personal and commercial design use. License included.</p>
                    <div class="kfp-card-actions">
                        <a class="kfp-primary" href="<?php echo esc_url( kreativ_pro_design_asset_url( $slug, 'download' ) ); ?>" aria-label="<?php echo esc_attr( 'Download ' . $pack['name'] . ' ZIP' ); ?>">Download ZIP <span aria-hidden="true">↓</span></a>
                        <?php if ( isset( $pack['poster'] ) ) : ?>
                            <?php $poster_fragment = http_build_query( $pack['poster'] + array( 'photo' => $slug ), '', '&', PHP_QUERY_RFC3986 ); ?>
                            <a class="kfp-link" href="<?php echo esc_url( home_url( '/pro/fancy-text/' ) ); ?>#<?php echo esc_attr( $poster_fragment ); ?>" aria-label="<?php echo esc_attr( 'Edit ' . $pack['name'] . ' poster' ); ?>">Edit poster <span aria-hidden="true">→</span></a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php
}

function kreativ_pro_design_assets_section( $packs, $available ) {
    $pending = current_user_can( 'manage_options' ) ? array_diff_key( $packs, $available ) : array();
    ?>
    <section class="kfp-section" id="kfp-design-assets" aria-labelledby="kfp-design-assets-title">
        <h2 id="kfp-design-assets-title">Design</h2>
        <?php if ( $available ) : ?>
            <?php kreativ_pro_design_asset_cards( array_slice( $available, 0, 3, true ) ); ?>
            <?php if ( count( $available ) > 3 ) : ?>
                <details class="kfp-more">
                    <summary>More design packs</summary>
                    <?php kreativ_pro_design_asset_cards( array_slice( $available, 3, null, true ) ); ?>
                </details>
            <?php endif; ?>
        <?php else : ?>
            <p>Design packs will appear here when they are available.</p>
        <?php endif; ?>
        <?php foreach ( $pending as $slug => $pack ) : ?>
            <div class="kfp-setup kfp-design-install">
                <h3>Install <?php echo esc_html( $pack['name'] ); ?></h3>
                <form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="kreativ_pro_install_design_pack">
                    <input type="hidden" name="pack" value="<?php echo esc_attr( $slug ); ?>">
                    <?php wp_nonce_field( 'kreativ_pro_install_design_pack' ); ?>
                    <label>Pack ZIP <input type="file" name="download" accept=".zip,application/zip" required></label>
                    <label>Cover image <input type="file" name="preview" accept=".webp,image/webp" required></label>
                    <button class="button" type="submit">Install private pack</button>
                </form>
            </div>
        <?php endforeach; ?>
    </section>
    <?php
}

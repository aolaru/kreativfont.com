<?php
require_once __DIR__ . '/pro-fancy-text.php';
require_once __DIR__ . '/pro-pairing.php';
require_once __DIR__ . '/pro-naming.php';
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
}
add_action( 'admin_enqueue_scripts', 'kreativ_pro_workspace_assets' );

function kreativ_pro_workspace_page() {
    if ( ! kreativ_pro_has_access() || ( is_admin() && ! current_user_can( 'manage_options' ) ) ) {
        wp_die( esc_html__( 'You are not allowed to access this page.', 'kreativfont' ), '', array( 'response' => 403 ) );
    }
    nocache_headers();
    ?>
    <div class="wrap kfp-workspace<?php echo is_admin() ? '' : ' kfp-front'; ?>">
        <?php if ( is_admin() && current_user_can( 'manage_options' ) ) : ?>
        <section class="kfp-setup"><h2>Pro membership access</h2><p>Select the published SureMembers access group connected to your Pro purchase. Until a group is selected, only administrators can enter.</p>
        <?php if ( defined( 'SUREMEMBERS_POST_TYPE' ) ) : $groups = get_posts( array( 'post_type' => SUREMEMBERS_POST_TYPE, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ); ?>
        <form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post"><input type="hidden" name="action" value="kreativ_pro_membership_group"><?php wp_nonce_field( 'kreativ_pro_membership_group' ); ?><label for="kfp-group">SureMembers group</label> <select id="kfp-group" name="pro_group"><option value="0">Administrators only</option><?php foreach ( $groups as $group ) : ?><option value="<?php echo esc_attr( $group->ID ); ?>" <?php selected( (int) get_option( 'kreativ_pro_suremembers_group', 0 ), (int) $group->ID ); ?>><?php echo esc_html( $group->post_title ); ?></option><?php endforeach; ?></select> <button type="submit" class="button">Save access group</button></form>
        <?php else : ?><p>Activate SureMembers to select a group.</p><?php endif; ?></section>
        <?php endif; ?>
        <header class="kfp-top"><span>KREATIV FONT <b>PRO</b></span><span>PRO WORKSPACE</span></header>
        <section class="kfp-intro"><p class="kfp-kicker">YOUR CREATIVE WORKSPACE</p><h1>Make more with <em>type.</em></h1><p>Explore your original font collection, create typography, and develop ideas in one place.</p><span class="kfp-pill">PRO WORKSPACE</span></section>
        <section class="kfp-start" aria-labelledby="kfp-start-title"><p class="kfp-kicker">GETTING STARTED</p><h2 id="kfp-start-title">Your next idea starts here.</h2><p>Explore a family and download its files in the <a href="<?php echo esc_url( home_url( '/pro/library/' ) ); ?>">font library</a>, then try <a href="<?php echo esc_url( home_url( '/pro/fancy-text/' ) ); ?>">Fancy Text Pro</a>, <a href="<?php echo esc_url( home_url( '/pro/pairing/' ) ); ?>">Font Pairing Pro</a>, or <a href="<?php echo esc_url( home_url( '/pro/naming/' ) ); ?>">Font Name Pro</a>. Font downloads are found beside each family in the library. Your <a href="<?php echo esc_url( home_url( '/customer-dashboard/' ) ); ?>">customer dashboard</a> holds your order and receipt.</p><p>Font generator studies are early experiments. Check the license included with each download before using a font.</p></section>
        <div class="kfp-section-heading"><div><p class="kfp-kicker">YOUR PRO WORKSPACE</p><h2>Three ways to create.</h2></div><p>Your fonts and tools are ready to explore.</p></div>
        <div class="kfp-grid">
            <article class="kfp-card"><div class="kfp-card-top"><span>01 / TYPE</span><span aria-hidden="true">✳</span></div><div class="kfp-art kfp-type" aria-hidden="true">Ag<span>.</span></div><h3>Exclusive fonts</h3><p>Browse your original typefaces, preview characters and languages, and download releases.</p><a class="kfp-link" href="<?php echo esc_url( home_url( '/pro/library/' ) ); ?>">Open font library <span aria-hidden="true">→</span></a><span class="kfp-state">PRO ACCESS</span></article>
            <article class="kfp-card"><div class="kfp-card-top"><span>02 / TOOLS</span><span aria-hidden="true">↗</span></div><div class="kfp-art kfp-tools" aria-hidden="true"><span>Find</span><span>Pair</span><span>Create</span></div><h3>Pro typography tools</h3><p>Create graphics, compare typefaces, and find names for your next font family.</p><a class="kfp-link" href="<?php echo esc_url( home_url( '/pro/fancy-text/' ) ); ?>">Open Fancy Text Pro <span aria-hidden="true">→</span></a><a class="kfp-link" href="<?php echo esc_url( home_url( '/pro/pairing/' ) ); ?>">Open Font Pairing Pro <span aria-hidden="true">→</span></a><a class="kfp-link" href="<?php echo esc_url( home_url( '/pro/naming/' ) ); ?>">Open Font Name Pro <span aria-hidden="true">→</span></a><a class="kfp-link kfp-secondary" href="<?php echo esc_url( home_url( '/tools/' ) ); ?>">Explore free tools →</a><span class="kfp-state">PRO ACCESS</span></article>
            <article class="kfp-card"><div class="kfp-card-top"><span>03 / CREATE</span><span aria-hidden="true">✦</span></div><div class="kfp-art kfp-create" aria-hidden="true">a <span>→</span> A<span>✦</span></div><h3>Font generator</h3><p>Experiment with sliders, previews, and downloadable test fonts.</p><a class="kfp-link" href="<?php echo esc_url( kreativ_pro_workspace_link( 'geometric' ) ); ?>">Open geometric study <span aria-hidden="true">→</span></a><a class="kfp-link kfp-secondary" href="<?php echo esc_url( kreativ_pro_workspace_link( 'generator' ) ); ?>">Open Roboto Flex prototype <span aria-hidden="true">→</span></a><span class="kfp-state">EARLY STUDIES</span></article>
        </div>
        <?php if ( current_user_can( 'manage_options' ) ) : ?><section class="kfp-offer" aria-labelledby="kfp-offer-title">
            <div><p class="kfp-kicker">FOUNDING OFFER · ADMIN PREVIEW</p><h2 id="kfp-offer-title">Pro, for good.</h2><p>One payment gives you ongoing access to Kreativ Font Pro, including future fonts and products.</p><p class="kfp-offer-note">Preview only. Checkout and member access are not yet active.</p></div>
            <div class="kfp-offer-price"><span>ONE-TIME PAYMENT</span><strong>€29</strong><span>NO SUBSCRIPTION</span></div>
        </section><?php endif; ?>
        <section class="kfp-roadmap" aria-labelledby="kfp-roadmap-title">
            <div class="kfp-section-heading"><div><p class="kfp-kicker">THE ROAD AHEAD</p><h2 id="kfp-roadmap-title">Ideas taking shape.</h2></div><p>Explore what is available now and where the workspace is heading.</p></div>
            <div class="kfp-roadmap-list">
                <article class="kfp-roadmap-item"><span class="kfp-roadmap-number">01</span><div><h3>Original font library</h3><p>Explore installed families with character, language and OpenType previews.</p></div><span class="kfp-roadmap-tag">PRO ACCESS</span></article>
                <article class="kfp-roadmap-item"><span class="kfp-roadmap-number">02</span><div><h3>A more capable type toolkit</h3><p>Use Fancy Text, Font Pairing and Font Name Pro to explore creative ideas.</p></div><span class="kfp-roadmap-tag">PRO ACCESS</span></article>
                <article class="kfp-roadmap-item"><span class="kfp-roadmap-number">03</span><div><h3>Build your own type</h3><p>Grow the geometric study from its first six characters into a broader, carefully drawn font with adjustable proportions and exports.</p></div><span class="kfp-roadmap-tag">EARLY STUDY</span></article>
            </div>
        </section>
        <p class="kfp-footer">PRO IS IN DEVELOPMENT <span>TYPE · TOOLS · POSSIBILITY</span></p>
    </div>
    <?php
}

/** The administrator-only front-end preview uses ordinary WordPress authentication. */
function kreativ_pro_front_route() {
    $request_path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
    $base_path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
    $base_path = '/' . trim( (string) $base_path, '/' );
    $base_path = '/' === $base_path ? '' : $base_path;
    $path = rtrim( (string) $request_path, '/' );
    $routes = array( $base_path . '/pro' => 'landing', $base_path . '/pro/workspace' => 'overview', $base_path . '/pro/geometric' => 'geometric', $base_path . '/pro/generator' => 'generator', $base_path . '/pro/library' => 'library', $base_path . '/pro/fancy-text' => 'fancy-text', $base_path . '/pro/pairing' => 'pairing', $base_path . '/pro/naming' => 'naming' );
    return $routes[ $path ] ?? '';
}

function kreativ_pro_workspace_link( $route ) {
    if ( kreativ_pro_front_route() ) {
        return home_url( 'geometric' === $route ? '/pro/geometric/' : '/pro/generator/' );
    }
    return admin_url( 'geometric' === $route ? 'tools.php?page=kreativ-geometric-study' : 'tools.php?page=kreativ-font-generator' );
}

function kreativ_pro_front_no_cache() {
    if ( kreativ_pro_front_route() && ! defined( 'DONOTCACHEPAGE' ) ) {
        define( 'DONOTCACHEPAGE', true );
    }
}
add_action( 'init', 'kreativ_pro_front_no_cache', 0 );

function kreativ_pro_front_navigation( $items, $args ) {
    if ( isset( $args->theme_location ) && 'primary' === $args->theme_location ) {
        $items .= '<li class="menu-item kreativ-pro-nav"><a href="' . esc_url( home_url( '/pro/' ) ) . '">'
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
    if ( 'landing' === $route ) {
        wp_enqueue_style( 'kreativ-pro-landing', $uri . '/css/kreativ-pro-landing.css', array( 'kreativ-styles' ), kreativ_asset_version( '/css/kreativ-pro-landing.css' ) );
    } elseif ( 'overview' === $route ) {
        wp_enqueue_style( 'kreativ-pro-workspace', $uri . '/css/kreativ-pro-workspace.css', array( 'kreativ-styles' ), kreativ_asset_version( '/css/kreativ-pro-workspace.css' ) );
    } elseif ( 'library' === $route ) {
        wp_enqueue_style( 'kreativ-pro-library', $uri . '/css/kreativ-pro-library.css', array( 'kreativ-styles' ), kreativ_asset_version( '/css/kreativ-pro-library.css' ) );
        wp_enqueue_script( 'kreativ-pro-library', $uri . '/js/kreativ-pro-library.js', array(), kreativ_asset_version( '/js/kreativ-pro-library.js' ), true );
        wp_localize_script( 'kreativ-pro-library', 'kreativProLibrary', array( 'fonts' => array( 'regular' => html_entity_decode( kreativ_pro_library_resource_url( 'regular' ), ENT_QUOTES, 'UTF-8' ), 'bold' => html_entity_decode( kreativ_pro_library_resource_url( 'bold' ), ENT_QUOTES, 'UTF-8' ), 'italic' => html_entity_decode( kreativ_pro_library_resource_url( 'italic' ), ENT_QUOTES, 'UTF-8' ) ) ) );
    } elseif ( 'naming' === $route ) {
        wp_enqueue_style( 'kreativ-pro-naming', $uri . '/css/kreativ-pro-naming.css', array( 'kreativ-styles' ), kreativ_asset_version( '/css/kreativ-pro-naming.css' ) );
        wp_enqueue_script( 'kreativ-pro-naming', $uri . '/js/kreativ-pro-naming.js', array(), kreativ_asset_version( '/js/kreativ-pro-naming.js' ), true );
    } elseif ( 'pairing' === $route ) {
        wp_enqueue_style( 'kreativ-pro-pairing', $uri . '/css/kreativ-pro-pairing.css', array( 'kreativ-styles' ), kreativ_asset_version( '/css/kreativ-pro-pairing.css' ) );
        wp_enqueue_script( 'kreativ-pro-pairing', $uri . '/js/kreativ-pro-pairing.js', array(), kreativ_asset_version( '/js/kreativ-pro-pairing.js' ), true );
    } elseif ( 'fancy-text' === $route ) {
        wp_enqueue_style( 'kreativ-pro-fancy-text', $uri . '/css/kreativ-pro-fancy-text.css', array( 'kreativ-styles' ), kreativ_asset_version( '/css/kreativ-pro-fancy-text.css' ) );
        wp_enqueue_script( 'kreativ-pro-fancy-text', $uri . '/js/kreativ-pro-fancy-text.js', array(), kreativ_asset_version( '/js/kreativ-pro-fancy-text.js' ), true );
    } elseif ( 'geometric' === $route ) {
        wp_enqueue_style( 'kreativ-geometric-study', $uri . '/css/kreativ-geometric-study.css', array( 'kreativ-styles' ), kreativ_asset_version( '/css/kreativ-geometric-study.css' ) );
        wp_enqueue_script( 'kreativ-geometric-study', $uri . '/js/kreativ-geometric-study.js', array(), kreativ_asset_version( '/js/kreativ-geometric-study.js' ), true );
        wp_localize_script( 'kreativ-geometric-study', 'kreativGeometricStudy', array( 'workerUrl' => $uri . '/js/kreativ-geometric-study-worker.js', 'sourceUrl' => $uri . '/assets/font-generator/geometric-source.txt' ) );
    } else {
        wp_enqueue_style( 'kreativ-font-generator', $uri . '/css/kreativ-font-generator.css', array( 'kreativ-styles' ), kreativ_asset_version( '/css/kreativ-font-generator.css' ) );
        wp_enqueue_script( 'kreativ-font-generator', $uri . '/js/kreativ-font-generator.js', array(), kreativ_asset_version( '/js/kreativ-font-generator.js' ), true );
        wp_localize_script( 'kreativ-font-generator', 'kreativFontGenerator', array( 'fontUrl' => $uri . '/assets/font-generator/RobotoFlex-variable.ttf', 'workerUrl' => $uri . '/js/kreativ-font-generator-worker.js' ) );
    }
}
add_action( 'wp_enqueue_scripts', 'kreativ_pro_front_assets', 30 );

function kreativ_pro_front_render() {
    $route = kreativ_pro_front_route();
    if ( ! $route ) {
        return;
    }
    nocache_headers();
    header( 'X-Robots-Tag: noindex, nofollow', true );
    if ( 'landing' === $route ) {
        global $wp_query;
        $wp_query->is_404 = false;
        status_header( 200 );
        get_header();
        require __DIR__ . '/pro-landing.php';
        get_footer();
        exit;
    }
    if ( ! is_user_logged_in() ) {
        $paths = array( 'overview' => '/pro/workspace/', 'geometric' => '/pro/geometric/', 'generator' => '/pro/generator/', 'library' => '/pro/library/', 'fancy-text' => '/pro/fancy-text/', 'pairing' => '/pro/pairing/', 'naming' => '/pro/naming/' );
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
    } else {
        kreativ_font_generator_admin_page();
    }
    get_footer();
    exit;
}
add_action( 'template_redirect', 'kreativ_pro_front_render', -100 );

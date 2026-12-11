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

    $in_admin = is_admin();
    $tools = array(
        array(
            'name' => 'Fancy Text Pro',
            'path' => '/pro/fancy-text/',
            'description' => 'Turn text into a downloadable PNG or copy it in a Unicode style.',
        ),
        array(
            'name' => 'Font Pairing Pro',
            'path' => '/pro/pairing/',
            'description' => 'Compare headline and body fonts using your own text. Save your pairings in this browser.',
        ),
        array(
            'name' => 'Font Name Pro',
            'path' => '/pro/naming/',
            'description' => 'Brainstorm names for a type family, save your favorites, and sketch out its styles.',
        ),
    );
    ?>
    <div class="<?php echo $in_admin ? 'wrap kfp-workspace' : 'container kfp-workspace kfp-front'; ?>">
        <section class="kfp-hero" aria-labelledby="kfp-title">
            <div class="kfp-welcome">
                <h1 id="kfp-title">Your Pro workspace</h1>
                <p>Preview original typefaces and download individual family packages with their licenses. Then try the Pro tools on your next project.</p>
                <div class="kfp-actions">
                    <a class="kfp-primary" href="<?php echo esc_url( home_url( '/pro/library/' ) ); ?>">Browse font library <span aria-hidden="true">→</span></a>
                    <a class="kfp-link" href="#kfp-tools">Explore the tools <span aria-hidden="true">↓</span></a>
                </div>
            </div>

            <aside class="kfp-account" aria-labelledby="kfp-account-title">
                <h2 id="kfp-account-title">Your account</h2>
                <p>Find your order details and receipt in the customer dashboard.</p>
                <a class="kfp-link" href="<?php echo esc_url( home_url( '/customer-dashboard' ) ); ?>">Orders and receipts <span aria-hidden="true">→</span></a>
            </aside>
        </section>

        <section class="kfp-section" id="kfp-tools" aria-labelledby="kfp-tools-title">
            <h2 id="kfp-tools-title">Pro typography tools</h2>
            <div class="kfp-grid">
                <?php foreach ( $tools as $tool ) : ?>
                    <a class="kfp-tool-card" href="<?php echo esc_url( home_url( $tool['path'] ) ); ?>">
                        <h3><?php echo esc_html( $tool['name'] ); ?> <span aria-hidden="true">→</span></h3>
                        <p><?php echo esc_html( $tool['description'] ); ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="kfp-section kfp-lab" aria-labelledby="kfp-lab-title">
            <div>
                <h2 id="kfp-lab-title">Font generator lab</h2>
                <p>Try two early studies and see how weight and width change a typeface.</p>
            </div>
            <div class="kfp-lab-links">
                <a href="<?php echo esc_url( kreativ_pro_workspace_link( 'geometric' ) ); ?>">
                    <div><h3>Geometric study</h3><p>Adjust six original letterforms.</p></div>
                    <span aria-hidden="true">→</span>
                </a>
                <a href="<?php echo esc_url( kreativ_pro_workspace_link( 'generator' ) ); ?>">
                    <div><h3>Roboto Flex prototype</h3><p>Customize a font and export a test TTF.</p></div>
                    <span aria-hidden="true">→</span>
                </a>
            </div>
        </section>

        <section class="kfp-section kfp-help" aria-labelledby="kfp-help-title">
            <h2 id="kfp-help-title">Downloads and licensing</h2>
            <p>Download each family from its page in the library. Check the license in the package for covered uses and limits before starting a project.</p>
            <a class="kfp-link" href="<?php echo esc_url( home_url( '/blog/contact' ) ); ?>">Contact support <span aria-hidden="true">→</span></a>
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

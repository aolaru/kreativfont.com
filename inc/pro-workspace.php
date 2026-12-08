<?php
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
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You are not allowed to access this page.', 'kreativfont' ), '', array( 'response' => 403 ) );
    }
    nocache_headers();
    ?>
    <div class="wrap kfp-workspace">
        <header class="kfp-top"><span>KREATIV FONT <b>PRO</b></span><span>PRIVATE WORKSPACE</span></header>
        <section class="kfp-intro"><p class="kfp-kicker">A CREATIVE SPACE IN THE MAKING</p><h1>More room for <em>your ideas.</em></h1><p>Explore the fonts, tools, and experiments taking shape for Kreativ Font Pro.</p><span class="kfp-pill">ADMINISTRATOR PREVIEW</span></section>
        <div class="kfp-section-heading"><div><p class="kfp-kicker">YOUR PRO WORKSPACE</p><h2>Three ways to create.</h2></div><p>Each area is at a different stage of development.</p></div>
        <div class="kfp-grid">
            <article class="kfp-card"><div class="kfp-card-top"><span>01 / TYPE</span><span aria-hidden="true">✳</span></div><div class="kfp-art kfp-type" aria-hidden="true">Ag<span>.</span></div><h3>Exclusive fonts</h3><p>A home for original Kreativ Font typefaces, beginning with Andrei Pro.</p><span class="kfp-state">IN PLANNING</span></article>
            <article class="kfp-card"><div class="kfp-card-top"><span>02 / TOOLS</span><span aria-hidden="true">↗</span></div><div class="kfp-art kfp-tools" aria-hidden="true"><span>Find</span><span>Pair</span><span>Create</span></div><h3>Pro typography tools</h3><p>Explore the existing tools while we develop ideas for more capable workflows.</p><a class="kfp-link" href="<?php echo esc_url( home_url( '/tools/' ) ); ?>">Explore current tools <span aria-hidden="true">→</span></a><span class="kfp-state">PRO FEATURES IN PLANNING</span></article>
            <article class="kfp-card"><div class="kfp-card-top"><span>03 / CREATE</span><span aria-hidden="true">✦</span></div><div class="kfp-art kfp-create" aria-hidden="true">a <span>→</span> A<span>✦</span></div><h3>Font generator</h3><p>Experiment with sliders, previews, and downloadable test fonts.</p><a class="kfp-link" href="<?php echo esc_url( admin_url( 'tools.php?page=kreativ-geometric-study' ) ); ?>">Open geometric study <span aria-hidden="true">→</span></a><a class="kfp-link kfp-secondary" href="<?php echo esc_url( admin_url( 'tools.php?page=kreativ-font-generator' ) ); ?>">Open Roboto Flex prototype <span aria-hidden="true">→</span></a><span class="kfp-state">PRIVATE PROTOTYPES</span></article>
        </div>
        <p class="kfp-footer">PRO IS IN DEVELOPMENT <span>TYPE · TOOLS · POSSIBILITY</span></p>
    </div>
    <?php
}

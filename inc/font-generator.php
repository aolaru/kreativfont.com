<?php
/** Administrator-only font generator prototype. */
function kreativ_font_generator_menu() {
    add_management_page( 'Font Generator', 'Font Generator', 'manage_options', 'kreativ-font-generator', 'kreativ_font_generator_admin_page' );
    add_management_page( 'Geometric Type Study', 'Geometric Type Study', 'manage_options', 'kreativ-geometric-study', 'kreativ_geometric_study_admin_page' );
}
add_action( 'admin_menu', 'kreativ_font_generator_menu' );

function kreativ_font_generator_assets( $hook ) {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    if ( 'tools_page_kreativ-geometric-study' === $hook ) {
        $uri = get_template_directory_uri();
        wp_enqueue_style( 'kreativ-geometric-study', $uri . '/css/kreativ-geometric-study.css', array(), kreativ_asset_version( '/css/kreativ-geometric-study.css' ) );
        wp_enqueue_script( 'kreativ-geometric-study', $uri . '/js/kreativ-geometric-study.js', array(), kreativ_asset_version( '/js/kreativ-geometric-study.js' ), true );
        wp_localize_script( 'kreativ-geometric-study', 'kreativGeometricStudy', array(
            'workerUrl' => $uri . '/js/kreativ-geometric-study-worker.js',
            'sourceUrl' => $uri . '/assets/font-generator/geometric-source.txt',
        ) );
        return;
    }
    if ( 'tools_page_kreativ-font-generator' !== $hook ) {
        return;
    }
    $uri = get_template_directory_uri();
    wp_enqueue_style( 'kreativ-font-generator', $uri . '/css/kreativ-font-generator.css', array(), kreativ_asset_version( '/css/kreativ-font-generator.css' ) );
    wp_enqueue_script( 'kreativ-font-generator', $uri . '/js/kreativ-font-generator.js', array(), kreativ_asset_version( '/js/kreativ-font-generator.js' ), true );
    wp_localize_script( 'kreativ-font-generator', 'kreativFontGenerator', array(
        'fontUrl' => $uri . '/assets/font-generator/RobotoFlex-variable.ttf',
        'workerUrl' => $uri . '/js/kreativ-font-generator-worker.js',
    ) );
}
add_action( 'admin_enqueue_scripts', 'kreativ_font_generator_assets' );

function kreativ_font_generator_admin_page() {
    if ( ! kreativ_pro_has_access() || ( is_admin() && ! current_user_can( 'manage_options' ) ) ) {
        wp_die( esc_html__( 'You are not allowed to access this page.', 'kreativfont' ), '', array( 'response' => 403 ) );
    }
    nocache_headers();
    ?>
    <div class="wrap kfg-wrap">
        <header class="kfg-top"><span>KREATIV FONT <b>PRO</b></span><span>PRIVATE PROTOTYPE</span></header>
        <section class="kfg-intro"><p class="kfg-label">A TYPE EXPERIMENT</p><h1>Make type <em>your own.</em></h1><p>Start with a preset, find your balance, and download a font to try in your projects.</p><p><a href="<?php echo esc_url( kreativ_pro_workspace_link( 'geometric' ) ); ?>">Explore the original geometric type study →</a></p></section>
        <div class="kfg-workspace">
            <section class="kfg-controls" aria-label="Font controls">
                <p class="kfg-label">01 / STARTING POINT</p>
                <div class="kfg-presets" role="group" aria-label="Presets">
                    <button type="button" class="kfg-preset active" data-weight="400" data-width="100" aria-pressed="true"><strong>Everyday</strong><span>Balanced &amp; versatile</span></button>
                    <button type="button" class="kfg-preset" data-weight="750" data-width="75" aria-pressed="false"><strong>Bold condensed</strong><span>Confident &amp; compact</span></button>
                </div>
                <p class="kfg-label kfg-adjust">02 / FINE TUNE</p>
                <label for="kfg-weight">Weight <output id="kfg-weight-value" for="kfg-weight">400</output></label>
                <input id="kfg-weight" type="range" min="100" max="1000" value="400" step="1">
                <div class="kfg-ends"><span>Light</span><span>Heavy</span></div>
                <label for="kfg-width">Width <output id="kfg-width-value" for="kfg-width">100</output></label>
                <input id="kfg-width" type="range" min="25" max="151" value="100" step="1">
                <div class="kfg-ends"><span>Narrow</span><span>Wide</span></div>
                <button id="kfg-download" class="kfg-download" type="button">Download TTF <span aria-hidden="true">↗</span></button>
                <p class="kfg-status" id="kfg-status" role="status" aria-live="polite"></p>
                <p class="kfg-fineprint">Prototype based on Roboto Flex. Generated files are subject to the <a href="<?php echo esc_url( get_template_directory_uri() . '/assets/font-generator/OFL.txt' ); ?>" target="_blank" rel="noopener">SIL Open Font License</a>. Export runs in your browser and loads its engine from jsDelivr on first use.</p>
            </section>
            <section class="kfg-preview" aria-labelledby="kfg-preview-title">
                <div class="kfg-preview-head"><p class="kfg-label" id="kfg-preview-title">03 / YOUR PREVIEW</p><span>LIVE SPECIMEN</span></div>
                <label class="kfg-sample-label" for="kfg-sample">Your text</label>
                <textarea id="kfg-sample" rows="3" maxlength="180" spellcheck="false">The shape of your next idea.</textarea>
                <div class="kfg-specimen"><p class="kfg-label">CHARACTER PREVIEW</p><p>ABCDEFGHIJKLMNOPQRSTUVWXYZ<br>abcdefghijklmnopqrstuvwxyz<br>0123456789 &amp; ! ? @</p></div>
            </section>
        </div>
    </div>
    <?php
}

function kreativ_geometric_study_admin_page() {
    if ( ! kreativ_pro_has_access() || ( is_admin() && ! current_user_can( 'manage_options' ) ) ) {
        wp_die( esc_html__( 'You are not allowed to access this page.', 'kreativfont' ), '', array( 'response' => 403 ) );
    }
    nocache_headers();
    ?>
    <div class="wrap kfg-wrap kfg-geometry">
        <header class="kfg-top"><span>KREATIV FONT <b>PRO</b></span><span>PRIVATE TYPE STUDY / 01</span></header>
        <section class="kfg-intro"><p class="kfg-label">A FONT FROM THE GROUND UP</p><h1>Geometry, <em>in motion.</em></h1><p>An original type study built from geometric rules. Adjust its proportions and explore six early characters.</p><p><a href="<?php echo esc_url( kreativ_pro_workspace_link( 'generator' ) ); ?>">← Back to Font Generator</a></p></section>
        <div class="kfg-workspace">
            <section class="kfg-controls" aria-label="Font controls">
                <p class="kfg-label">01 / FINE TUNE</p>
                <label for="kfg-geo-weight">Stroke weight <output id="kfg-geo-weight-value" for="kfg-geo-weight">90</output></label>
                <input id="kfg-geo-weight" type="range" min="60" max="145" value="90" step="1">
                <div class="kfg-ends"><span>Light</span><span>Heavy</span></div>
                <label for="kfg-geo-width">Width <output id="kfg-geo-width-value" for="kfg-geo-width">100</output></label>
                <input id="kfg-geo-width" type="range" min="75" max="125" value="100" step="1">
                <div class="kfg-ends"><span>Narrow</span><span>Wide</span></div>
                <button id="kfg-geo-download" class="kfg-download" type="button" disabled>Download test font <span aria-hidden="true">↗</span></button>
                <p class="kfg-status" id="kfg-geo-status" role="status" aria-live="polite">Loading the font engine…</p>
                <p class="kfg-fineprint">Early design study: H, O, A, n, o, a and space only. Export runs in your browser and loads its engine from jsDelivr. This is not a finished typeface.</p>
            </section>
            <section class="kfg-preview kfg-geo-preview" aria-labelledby="kfg-geo-preview-title">
                <div class="kfg-preview-head"><p class="kfg-label" id="kfg-geo-preview-title">02 / LIVE SPECIMEN</p><span>ORIGINAL STUDY</span></div>
                <label class="kfg-sample-label" for="kfg-geo-sample">Type with H O A n o a</label>
                <textarea id="kfg-geo-sample" rows="3" maxlength="180" spellcheck="false">HA noona</textarea>
                <div class="kfg-specimen"><p class="kfg-label">CHARACTER SET / 06</p><p class="kfg-geo-characters">H O A n o a</p></div>
            </section>
        </div>
    </div>
    <?php
}

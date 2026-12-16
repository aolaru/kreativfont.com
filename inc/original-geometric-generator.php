<?php

const KREATIV_GEOMETRIC_GENERATOR_VERSION = '1.1.0';
const KREATIV_GEOMETRIC_LEGACY_VERSION = '1.0.0';
const KREATIV_GEOMETRIC_LICENSE_VERSION = '1.0';

function kreativ_geometric_license_text() {
    $path = get_template_directory() . '/licenses/generated-font-resale-v1.txt';
    return is_readable( $path ) ? (string) file_get_contents( $path ) : '';
}

function kreativ_geometric_issue_grant() {
    global $wpdb;
    nocache_headers();
    if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! kreativ_pro_has_access() ||
        ! check_ajax_referer( 'kreativ_geometric_export', 'nonce', false ) ) {
        wp_send_json_error( array( 'message' => 'Sign in with Pro access and reload this page to export.' ), 403 );
    }

    $license = kreativ_geometric_license_text();
    if ( '' === $license ) {
        wp_send_json_error( array( 'message' => 'The resale license is temporarily unavailable.' ), 503 );
    }

    $payload = $_POST['export'] ?? '';
    $data = is_string( $payload ) && strlen( $payload ) <= 2048 ? json_decode( wp_unslash( $payload ), true, 8 ) : null;
    $license_hash = hash( 'sha256', $license );
    $version = $data['generator_version'] ?? '';
    if ( ! is_array( $data ) || ( $data['accept'] ?? false ) !== true ||
        ( $data['license_sha256'] ?? '' ) !== $license_hash ||
        ! in_array( $version, array( KREATIV_GEOMETRIC_GENERATOR_VERSION, KREATIV_GEOMETRIC_LEGACY_VERSION ), true ) ) {
        wp_send_json_error( array( 'message' => 'Reload the page and accept the current resale license to export.' ), 409 );
    }

    $family = $data['family'] ?? '';
    $settings = $data['settings'] ?? array();
    $weight = $settings['weight'] ?? 0;
    $width = $settings['width'] ?? 0;
    $terminals = $settings['terminals'] ?? '';
    if ( ! is_string( $family ) || ! preg_match( '/\A[A-Za-z0-9][A-Za-z0-9 -]{0,39}\z/D', $family ) ||
        trim( $family ) !== $family || str_contains( $family, '  ' ) ||
        ! is_int( $weight ) || $weight < 60 || $weight > 112 ||
        ! is_int( $width ) || $width < 85 || $width > 118 ||
        ! in_array( $terminals, array( 'flat', 'round' ), true ) ) {
        wp_send_json_error( array( 'message' => 'Use a valid family name and the supported font settings.' ), 400 );
    }
    if ( KREATIV_GEOMETRIC_LEGACY_VERSION === $version ) {
        $alternates = $settings['alternates'] ?? '';
        if ( ! in_array( $alternates, array( 'upright', 'curved' ), true ) ) {
            wp_send_json_error( array( 'message' => 'Choose supported letterforms.' ), 400 );
        }
        $settings = compact( 'alternates', 'terminals', 'weight', 'width' );
    } else {
        $a_crossbar = $settings['a_crossbar'] ?? '';
        $a_form = $settings['a_form'] ?? '';
        $g_form = $settings['g_form'] ?? '';
        $spacing = $settings['spacing'] ?? null;
        if ( ! in_array( $a_crossbar, array( 'high', 'low' ), true ) ||
            ! in_array( $a_form, array( 'upright', 'curved' ), true ) ||
            ! in_array( $g_form, array( 'upright', 'curved' ), true ) ||
            ! is_int( $spacing ) || $spacing < -16 || $spacing > 80 ) {
            wp_send_json_error( array( 'message' => 'Choose supported letterforms and spacing.' ), 400 );
        }
        $settings = compact( 'a_crossbar', 'a_form', 'g_form', 'spacing', 'terminals', 'weight', 'width' );
    }

    $stem = rtrim( preg_replace( '/[ -]+/', '-', $family ), '-' );
    $files = array();
    foreach ( array( $stem . '-Regular.ttf', $stem . '-Regular.woff2' ) as $filename ) {
        $digest = $data['font_sha256'][ $filename ] ?? '';
        if ( ! is_string( $digest ) || ! preg_match( '/\A[0-9a-f]{64}\z/D', $digest ) ) {
            wp_send_json_error( array( 'message' => 'The font files could not be recorded. Build them again to export.' ), 400 );
        }
        $files[ $filename ] = $digest;
    }

    $design_id = hash( 'sha256', wp_json_encode( array( 'generator' => $version, 'settings' => $settings ) ) );
    $record = array(
        'family' => $family,
        'generator_version' => $version,
        'design_id' => $design_id,
        'settings' => $settings,
        'license_version' => KREATIV_GEOMETRIC_LICENSE_VERSION,
        'license_sha256' => $license_hash,
        'font_sha256' => $files,
    );
    // Keep an immutable account link privately. Retrying the same export reuses its grant.
    $member_id = get_current_user_id();
    $key = 'kreativ_geometric_grant_' . hash( 'sha256', wp_json_encode( array( $member_id, $record ) ) );
    $record['grant_id'] = wp_generate_uuid4();
    $record['issued_at_utc'] = gmdate( 'Y-m-d\TH:i:s\Z' );
    $value = wp_json_encode( array( 'member_id' => $member_id, 'record' => $record ) );
    // The unique option name makes first issuance atomic even with concurrent requests.
    $saved = $wpdb->query( $wpdb->prepare(
        "INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no') ON DUPLICATE KEY UPDATE option_name = option_name",
        $key,
        $value
    ) );
    if ( 0 === $saved ) {
        $stored = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key ) );
        $record = json_decode( (string) $stored, true )['record'] ?? null;
    }
    if ( false === $saved || ! $record ) {
        wp_send_json_error( array( 'message' => 'The export record could not be saved. Try again.' ), 503 );
    }

    wp_send_json_success( array( 'record' => $record, 'license' => $license ) );
}
add_action( 'wp_ajax_kreativ_geometric_export', 'kreativ_geometric_issue_grant' );
add_action( 'wp_ajax_nopriv_kreativ_geometric_export', 'kreativ_geometric_issue_grant' );

/** The original geometric generator uses the workspace's Pro access gate. */
function kreativ_enqueue_original_geometric_generator() {
    $uri = get_template_directory_uri();
    $worker_path = '/js/kreativ-original-geometric-worker.js';
    $source_path = '/assets/font-generator/original-geometric-source.txt';
    wp_enqueue_style( 'kreativ-font-generator', $uri . '/css/kreativ-font-generator.css', array( 'kreativ-styles' ), kreativ_asset_version( '/css/kreativ-font-generator.css' ) );
    wp_enqueue_script( 'kreativ-original-geometric', $uri . '/js/kreativ-original-geometric.js', array(), kreativ_asset_version( '/js/kreativ-original-geometric.js' ), true );
    wp_localize_script( 'kreativ-original-geometric', 'kreativOriginalGeometric', array(
        'workerUrl' => add_query_arg( 'ver', kreativ_asset_version( $worker_path ), $uri . $worker_path ),
        'sourceUrl' => add_query_arg( 'ver', kreativ_asset_version( $source_path ), $uri . $source_path ),
        'exportUrl' => admin_url( 'admin-ajax.php' ),
        'exportNonce' => wp_create_nonce( 'kreativ_geometric_export' ),
        'draftScope' => wp_hash( 'kreativ-geometric-drafts:' . get_current_user_id() ),
    ) );
}

function kreativ_original_geometric_generator_page() {
    if ( ! kreativ_pro_has_access() ) {
        wp_die( esc_html__( 'You are not allowed to access this page.', 'kreativfont' ), '', array( 'response' => 403 ) );
    }
    $license = kreativ_geometric_license_text();
    ?>
    <div class="container kfg-generator" data-original-geometric>
        <header class="kfg-header">
            <a class="kfg-back" href="<?php echo esc_url( home_url( '/pro/workspace/' ) ); ?>">← Pro workspace</a>
            <h1>Original geometric generator</h1>
            <p>Create a geometric display font you can sell. The character set covers the English and Romanian alphabets, digits and punctuation.</p>
        </header>
        <div class="kfg-studio">
            <section class="kfg-panel kfg-screen" aria-labelledby="kgo-preview-title">
                <div class="kfg-panel-heading">
                    <h2 id="kgo-preview-title">Live preview</h2>
                    <button class="kfg-reset" type="button" id="kgo-alphabet">Show character sample</button>
                </div>
                <div class="kfg-preview-size">
                    <label for="kgo-size">Preview size <output id="kgo-size-value" for="kgo-size" aria-live="off">68 px</output></label>
                    <input id="kgo-size" type="range" min="18" max="112" value="68">
                </div>
                <label class="kfg-sample-caption" for="kgo-sample">Edit the sample text</label>
                <textarea id="kgo-sample" class="kfg-live-text" rows="4" maxlength="400" spellcheck="false" dir="auto">Make room for new ideas.</textarea>
                <p id="kgo-preview-status" class="kfg-inline-status" role="status">Loading the original font engine…</p>
                <p id="kgo-coverage-status" class="kfg-inline-status" role="status"></p>
                <section class="kfg-spacing-preview" aria-labelledby="kgo-spacing-title">
                    <h3 id="kgo-spacing-title">Spacing preview</h3>
                    <label class="kfg-check"><input id="kgo-kern" type="checkbox" checked> Show kerning</label>
                    <div id="kgo-spacing-sample">
                        <p>AV VA To Ta Wa Yo</p>
                        <p>WAVE · Type · Away</p>
                    </div>
                </section>
            </section>
            <section class="kfg-panel kfg-settings" aria-labelledby="kgo-settings-title">
                <div class="kfg-panel-heading"><h2 id="kgo-settings-title">Font settings</h2></div>
                <div class="kfg-starts" role="group" aria-label="Font presets">
                    <button type="button" data-weight="82" data-width="100" data-terminals="flat" data-a-crossbar="high" data-a-form="upright" data-g-form="upright" data-spacing="0" aria-pressed="true">Standard</button>
                    <button type="button" data-weight="64" data-width="88" data-terminals="flat" data-a-crossbar="high" data-a-form="upright" data-g-form="curved" data-spacing="-8" aria-pressed="false">Light compact</button>
                    <button type="button" data-weight="102" data-width="114" data-terminals="round" data-a-crossbar="low" data-a-form="curved" data-g-form="curved" data-spacing="24" aria-pressed="false">Rounded wide</button>
                </div>
                <div class="kfg-axis">
                    <label for="kgo-weight">Stroke weight <output id="kgo-weight-value" for="kgo-weight" aria-live="off">82</output></label>
                    <input id="kgo-weight" type="range" min="60" max="112" value="82">
                    <div class="kfg-range-labels"><span>Light</span><span>Heavy</span></div>
                </div>
                <div class="kfg-axis">
                    <label for="kgo-width">Width <output id="kgo-width-value" for="kgo-width" aria-live="off">100%</output></label>
                    <input id="kgo-width" type="range" min="85" max="118" value="100">
                    <div class="kfg-range-labels"><span>Narrow</span><span>Wide</span></div>
                </div>
                <div class="kfg-axis">
                    <label for="kgo-terminals">Stroke ends</label>
                    <select id="kgo-terminals">
                        <option value="flat">Flat</option>
                        <option value="round">Rounded</option>
                    </select>
                </div>
                <fieldset class="kfg-letterforms">
                    <legend>Letterform alternates</legend>
                    <div class="kfg-axis">
                        <label for="kgo-a-crossbar">A crossbar</label>
                        <select id="kgo-a-crossbar"><option value="high">High</option><option value="low">Low</option></select>
                    </div>
                    <div class="kfg-axis">
                        <label for="kgo-a-form">Lowercase a</label>
                        <select id="kgo-a-form"><option value="upright">Straight stem</option><option value="curved">Curved tail</option></select>
                    </div>
                    <div class="kfg-axis">
                        <label for="kgo-g-form">Lowercase g</label>
                        <select id="kgo-g-form"><option value="upright">Plain</option><option value="curved">With spur</option></select>
                    </div>
                </fieldset>
                <div class="kfg-axis">
                    <label for="kgo-spacing">Letter spacing <output id="kgo-spacing-value" for="kgo-spacing" aria-live="off">0 units</output></label>
                    <input id="kgo-spacing" type="range" min="-16" max="80" value="0">
                    <div class="kfg-range-labels"><span>Tighter</span><span>Looser</span></div>
                    <p class="kfg-help">Spacing is built into the exported font.</p>
                </div>
                <div class="kfg-axis">
                    <label for="kgo-name">Family name</label>
                    <input id="kgo-name" form="kgo-export" type="text" maxlength="40" pattern="[A-Za-z0-9][A-Za-z0-9 \-]{0,39}" placeholder="Example: Offset Studio" required>
                </div>
                <section class="kfg-drafts" aria-labelledby="kgo-drafts-title">
                    <h3 id="kgo-drafts-title">Saved designs</h3>
                    <p class="kfg-help">Designs are saved in this browser.</p>
                    <button class="kfg-reset" id="kgo-save-draft" type="button">Save current design</button>
                    <label class="kfg-sample-caption" for="kgo-draft">Choose a saved design</label>
                    <select id="kgo-draft"><option value="">Choose a design</option></select>
                    <div class="kfg-draft-actions">
                        <button class="kfg-reset" id="kgo-open-draft" type="button" disabled>Open</button>
                        <button class="kfg-reset" id="kgo-remove-draft" type="button" disabled>Remove</button>
                    </div>
                    <p id="kgo-draft-status" class="kfg-inline-status" role="status"></p>
                </section>
                <?php if ( '' !== $license ) : ?>
                    <form id="kgo-export" class="kfg-export" data-license-hash="<?php echo esc_attr( hash( 'sha256', $license ) ); ?>">
                        <h2>Export your font</h2>
                        <p id="kgo-help" class="kfg-help">The ZIP includes desktop TTF, web WOFF2, an SVG specimen, the resale license and your export record.</p>
                        <details class="kfg-help">
                            <summary>Read the resale license</summary>
                            <?php foreach ( explode( "\n\n", trim( $license ) ) as $section ) : ?>
                                <p><?php echo nl2br( esc_html( $section ), false ); ?></p>
                            <?php endforeach; ?>
                        </details>
                        <label><input id="kgo-accept" type="checkbox" required> I accept the resale license for this export.</label>
                        <button class="kfg-export-button" type="submit" disabled>Download font ZIP <span aria-hidden="true">↓</span></button>
                        <p id="kgo-status" class="kfg-inline-status" role="status"></p>
                    </form>
                <?php else : ?>
                    <p class="kfg-help">Font downloads are temporarily unavailable.</p>
                <?php endif; ?>
            </section>
        </div>
        <noscript><p>Enable JavaScript to preview and export fonts.</p></noscript>
    </div>
    <?php
}

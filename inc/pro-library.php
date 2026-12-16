<?php
require_once __DIR__ . '/original-font-library.php';
/** Andrei Pro's private archive stays outside the web root and is served only to administrators. */
function kreativ_pro_library_bytes() {
    $encoded = get_option( 'kreativ_pro_andrei_archive_v2', '' );
    if ( ! is_string( $encoded ) || '' === $encoded ) { return false; }
    $bytes = base64_decode( $encoded, true );
    return false !== $bytes && hash_equals( '53904571a7ed1a98df54836cf277b41c8f6666f01ca7411ce92cf94bc15e8cc4', hash( 'sha256', $bytes ) ) ? $bytes : false;
}
function kreativ_pro_specimen_link( $family, $style, $name ) {
    $fragment = http_build_query( array( 'layout' => 'showcase', 'font' => $family . '-' . $style ), '', '&', PHP_QUERY_RFC3986 );
    ?>
    <a class="kpl-specimen-link" href="<?php echo esc_url( home_url( '/pro/fancy-text/' ) . '#' . $fragment ); ?>" data-specimen-family="<?php echo esc_attr( $family ); ?>" aria-label="<?php echo esc_attr( 'Create specimen for ' . $name ); ?>">Create specimen <span aria-hidden="true">→</span></a>
    <?php
}
function kreativ_pro_library_authorize( $administrator_only = false ) {
    nocache_headers();
    header( 'X-Robots-Tag: noindex, nofollow', true );
    header( 'X-Content-Type-Options: nosniff', true );
    if ( $administrator_only ? ! current_user_can( 'manage_options' ) : ! kreativ_pro_has_access() ) {
        wp_die( esc_html__( 'You are not allowed to access this resource.', 'kreativfont' ), '', array( 'response' => 403 ) );
    }
}
function kreativ_pro_library_install() {
    kreativ_pro_library_authorize( true );
    check_admin_referer( 'kreativ_pro_install_andrei' );
    $file = isset( $_FILES['andrei_archive'] ) ? $_FILES['andrei_archive'] : array();
    $result = 'upload';
    if ( ! empty( $file['tmp_name'] ) && isset( $file['error'] ) && UPLOAD_ERR_OK === $file['error'] && is_uploaded_file( $file['tmp_name'] ) ) {
        $bytes = file_get_contents( $file['tmp_name'] );
        $result = 'checksum';
        if ( false !== $bytes && hash_equals( '53904571a7ed1a98df54836cf277b41c8f6666f01ca7411ce92cf94bc15e8cc4', hash( 'sha256', $bytes ) ) ) {
            $existing = get_option( 'kreativ_pro_andrei_archive_v2', '' );
            $result = 'error';
            if ( '' === $existing || kreativ_pro_library_bytes() !== false ) {
                update_option( 'kreativ_pro_andrei_archive_v2', base64_encode( $bytes ), false );
                if ( kreativ_pro_library_bytes() !== false ) { $result = 'installed'; }
            }
        }
    }
    wp_safe_redirect( add_query_arg( 'library_setup', $result, home_url( '/pro/library/' ) ) );
    exit;
}
add_action( 'admin_post_kreativ_pro_install_andrei', 'kreativ_pro_library_install' );
function kreativ_pro_library_resource() {
    kreativ_pro_library_authorize();
    check_admin_referer( 'kreativ_pro_andrei_resource' );
    $bytes = kreativ_pro_library_bytes();
    if ( false === $bytes ) {
        wp_die( esc_html__( 'The Andrei Pro release package is unavailable.', 'kreativfont' ), '', array( 'response' => 404 ) );
    }
    $resource = isset( $_GET['resource'] ) ? sanitize_key( wp_unslash( $_GET['resource'] ) ) : '';
    if ( 'download' === $resource ) {
        $bytes = kreativ_pro_lifetime_package( $bytes, true );
        if ( false === $bytes ) { wp_die( esc_html__( 'The licensed release could not be prepared.', 'kreativfont' ), '', array( 'response' => 500 ) ); }
        header( 'Content-Type: application/zip' );
        header( 'Content-Disposition: attachment; filename="Andrei-Pro-2.0.zip"' );
        header( 'Content-Length: ' . strlen( $bytes ) );
        echo $bytes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary archive data.
        exit;
    }
    $styles = array( 'regular' => 'Regular', 'bold' => 'Bold', 'italic' => 'Italic' );
    if ( ! isset( $styles[ $resource ] ) || ! class_exists( 'ZipArchive' ) ) {
        wp_die( esc_html__( 'The requested font preview is unavailable.', 'kreativfont' ), '', array( 'response' => 404 ) );
    }
    $temp_dir = realpath( sys_get_temp_dir() );
    $web_root = realpath( isset( $_SERVER['DOCUMENT_ROOT'] ) ? $_SERVER['DOCUMENT_ROOT'] : '' );
    if ( ! $temp_dir || ! $web_root || '/' === $web_root || $temp_dir === $web_root || 0 === strpos( $temp_dir . '/', rtrim( $web_root, '/' ) . '/' ) ) {
        wp_die( esc_html__( 'Private temporary storage is unavailable.', 'kreativfont' ), '', array( 'response' => 500 ) );
    }
    $temp = tempnam( $temp_dir, 'kfp-' );
    if ( ! $temp || false === file_put_contents( $temp, $bytes ) ) {
        if ( $temp ) { unlink( $temp ); }
        wp_die( esc_html__( 'The font preview could not be prepared.', 'kreativfont' ), '', array( 'response' => 500 ) );
    }
    $zip = new ZipArchive();
    if ( true !== $zip->open( $temp ) ) {
        unlink( $temp );
        wp_die( esc_html__( 'The font archive could not be opened.', 'kreativfont' ), '', array( 'response' => 500 ) );
    }
    $font = $zip->getFromName( 'Andrei-Pro-2.0/webfonts/AndreiPro-' . $styles[ $resource ] . '.woff2' );
    $zip->close();
    unlink( $temp );
    if ( false === $font ) {
        wp_die( esc_html__( 'The requested font preview is unavailable.', 'kreativfont' ), '', array( 'response' => 404 ) );
    }
    header( 'Content-Type: font/woff2' );
    header( 'Content-Length: ' . strlen( $font ) );
    echo $font; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary font data.
    exit;
}
add_action( 'admin_post_kreativ_pro_andrei_resource', 'kreativ_pro_library_resource' );
add_action( 'admin_post_nopriv_kreativ_pro_andrei_resource', 'kreativ_pro_library_resource' );
function kreativ_pro_library_resource_url( $resource ) {
    return wp_nonce_url( add_query_arg( array( 'action' => 'kreativ_pro_andrei_resource', 'resource' => $resource ), admin_url( 'admin-post.php' ) ), 'kreativ_pro_andrei_resource' );
}
function kreativ_pro_library_page() {
    if ( ! kreativ_pro_has_access() ) { wp_die( '', '', array( 'response' => 403 ) ); }
    $ready = false !== kreativ_pro_library_bytes();
    $preview_ready = $ready && class_exists( 'ZipArchive' );
    ?>
    <div class="kpl-page">
      <a class="kpl-back" href="<?php echo esc_url( home_url( '/pro/workspace/' ) ); ?>">← Pro workspace</a>
      <header class="kpl-hero"><div><p class="kpl-eyebrow">KREATIV FONT PRO / FONT LIBRARY</p><h1>Andrei <em>Pro.</em></h1><p>A distinctive typeface for expressive ideas. Explore the original family and its three styles.</p><span class="kpl-badge">PRO FONT LIBRARY</span><p><a href="#kpl-originals-title">Explore all original fonts ↓</a></p></div><div class="kpl-hero-art" aria-hidden="true">Aa<span>.</span></div></header>
      <?php if ( ! $ready && current_user_can( 'manage_options' ) ) : ?>
      <section class="kpl-setup"><h2>Set up the release package</h2><p>Upload the original Andrei-Pro-2.0.zip to enable previews and downloads. It will be stored in private site storage, outside the public web directory.</p><?php $setup_status = isset( $_GET['library_setup'] ) ? sanitize_key( wp_unslash( $_GET['library_setup'] ) ) : ''; $setup_errors = array( 'storage' => 'Private storage is unavailable or cannot be created outside the web directory.', 'upload' => 'The server did not receive the package. Check its upload size limit.', 'checksum' => 'The uploaded file does not match the original Andrei Pro 2.0 package.', 'error' => 'The package could not be saved to private storage.' ); if ( isset( $setup_errors[ $setup_status ] ) ) : ?><p role="alert"><?php echo esc_html( $setup_errors[ $setup_status ] ); ?></p><?php endif; ?><form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="kreativ_pro_install_andrei"><?php wp_nonce_field( 'kreativ_pro_install_andrei' ); ?><label for="kpl-archive">Andrei Pro 2.0 release ZIP</label><input id="kpl-archive" name="andrei_archive" type="file" accept=".zip,application/zip" required><button type="submit">Install private package</button></form></section>
      <?php elseif ( $ready && ! $preview_ready ) : ?><p class="kpl-notice" role="status">The package is ready to download. Font previews require the server’s PHP ZIP extension.</p><?php endif; ?>
      <section class="kpl-specimen" aria-labelledby="kpl-specimen-title"><div class="kpl-section-top"><div><p class="kpl-eyebrow">TRY THE FAMILY</p><h2 id="kpl-specimen-title">Make it yours.</h2></div><p>Type your own words and explore each style.</p></div><div class="kpl-controls"><label>Style <select id="kpl-style"><option value="regular">Regular</option><option value="bold">Bold</option><option value="italic">Italic</option></select></label><label>Size <input id="kpl-size" type="range" min="30" max="120" value="64"> <output id="kpl-size-output">64 px</output></label></div><label class="kpl-sample-label" for="kpl-sample">Preview text</label><textarea id="kpl-sample" class="kpl-sample" rows="3"<?php echo $preview_ready ? '' : ' disabled'; ?>>Ideas become something beautiful.</textarea><?php if ( $preview_ready ) { kreativ_pro_specimen_link( 'andrei', 'regular', 'Andrei Pro' ); } ?><?php if ( ! $preview_ready ) : ?><p>The preview will be available when the package and font engine are ready.</p><?php endif; ?></section>
      <?php if ( $preview_ready ) : ?>
      <section class="kpl-features" aria-labelledby="kpl-features-title">
        <div class="kpl-section-top"><div><p class="kpl-eyebrow">A CLOSER LOOK</p><h2 id="kpl-features-title">The details in the type.</h2></div><p>Compare OpenType features and try them in your own text above. The selected style applies throughout.</p></div>
        <div class="kpl-feature-list">
          <?php
          $features = array(
              array( 'liga', 'Standard ligatures', 'fi fl ff ffi ffl', 'Five common letter combinations.', true ),
              array( 'dlig', 'Discretionary ligatures', 'tt ft st ct', 'Four optional letter combinations.', false ),
              array( 'ss01', 'Simple capital A', 'A À Á Â Ã Ä Å Ā Ă Ą', 'An alternate capital A and supported accented forms.', false ),
              array( 'frac', 'Fractions', '1/2 1/4 3/4', 'Three built-in fraction substitutions.', false ),
          );
          foreach ( $features as $feature ) : ?>
          <article class="kpl-feature"><div class="kpl-feature-description"><p class="kpl-eyebrow"><?php echo esc_html( strtoupper( $feature[0] ) ); ?></p><h3><?php echo esc_html( $feature[1] ); ?></h3><p><?php echo esc_html( $feature[3] ); ?></p><label><input class="kpl-feature-toggle" type="checkbox" value="<?php echo esc_attr( $feature[0] ); ?>" <?php checked( $feature[4] ); ?>> Apply to your preview</label></div><div class="kpl-feature-examples"><div><span>OFF</span><p class="kpl-font-preview kpl-feature-off"><?php echo esc_html( $feature[2] ); ?></p></div><div><span>ON</span><p class="kpl-font-preview kpl-feature-on kpl-feature-<?php echo esc_attr( $feature[0] ); ?>"><?php echo esc_html( $feature[2] ); ?></p></div></div></article>
          <?php endforeach; ?>
        </div>
      </section>
      <section class="kpl-characters" aria-labelledby="kpl-characters-title">
        <div class="kpl-section-top"><div><p class="kpl-eyebrow">CHARACTER SET / 362</p><h2 id="kpl-characters-title">Every character, in view.</h2></div><p>Select a character to inspect and copy it. Combining marks are shown with a dotted circle; spaces are labelled.</p></div>
        <?php $language_data = kreativ_original_language_data(); ?>
        <div class="kpl-andrei-languages" data-coverage="<?php echo esc_attr( wp_json_encode( isset( $language_data['andrei'] ) ? $language_data['andrei'] : array() ) ); ?>"></div>
        <div class="kpl-character-inspector-mount"></div>
        <?php $character_groups = require __DIR__ . '/andrei-pro-charset.php'; foreach ( $character_groups as $group => $characters ) : ?>
        <details class="kpl-character-group"<?php echo 'Uppercase' === $group ? ' open' : ''; ?>><summary><?php echo esc_html( $group ); ?> <span><?php echo esc_html( count( $characters ) ); ?> characters</span></summary><div class="kpl-character-grid">
          <?php foreach ( $characters as $character ) : $code = sprintf( 'U+%04X', $character[0] ); ?>
          <button type="button" class="kpl-character" data-codepoint="<?php echo esc_attr( $character[0] ); ?>" data-name="<?php echo esc_attr( $character[1] ); ?>" data-category="<?php echo esc_attr( $character[2] ); ?>" aria-pressed="false" title="<?php echo esc_attr( $code . ' ' . $character[1] ); ?>" aria-label="<?php echo esc_attr( $character[1] . ', ' . $code ); ?>"><span class="kpl-font-preview" aria-hidden="true"><?php if ( 'Zs' === $character[2] ) : ?><small>SPACE</small><?php else : ?><?php if ( 'Mn' === $character[2] ) : ?>◌<?php endif; ?>&#x<?php echo esc_html( strtoupper( dechex( $character[0] ) ) ); ?>;<?php endif; ?></span><span class="kpl-character-code" aria-hidden="true"><?php echo esc_html( $code ); ?></span></button>
          <?php endforeach; ?>
        </div></details>
        <?php endforeach; ?>
      </section>
      <?php endif; ?>
      <?php kreativ_original_library_section( $preview_ready ); ?>
      <section class="kpl-details"><div><p class="kpl-eyebrow">ABOUT THIS RELEASE</p><h2>Thoughtfully made<br>to stand out.</h2><p>Andrei Pro 2.0 includes extended Latin, nine ligatures, and a simple capital A alternate. The family includes Regular, Bold and Italic; no Bold Italic or variable font is supplied.</p></div><div class="kpl-facts"><p><span>STYLES</span> Regular · Bold · Italic</p><p><span>FORMATS</span> OTF · TTF · WOFF2</p><p><span>CHARACTER COVERAGE</span> 362 mapped codepoints per style</p><p><span>RELEASE</span> Version 2.000</p><p><span>LICENSE</span> Commercial design use includes up to 5 named users. Where webfonts are supplied, use them on up to 3 domains with 100,000 combined monthly pageviews. See the included license for full terms.</p><?php if ( $ready ) : ?><a class="kpl-download" href="<?php echo esc_url( kreativ_pro_library_resource_url( 'download' ) ); ?>">Download release package ↗</a><p class="kpl-small">Includes fonts, license, specimen, manual and checksums. Review the included license for its exact terms.</p><?php endif; ?></div></section>
    </div>
    <?php
}

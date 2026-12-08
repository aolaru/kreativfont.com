<?php
/** Andrei Pro's private archive stays outside the web root and is served only to administrators. */
function kreativ_pro_library_bytes() {
    $encoded = get_option( 'kreativ_pro_andrei_archive_v2', '' );
    if ( ! is_string( $encoded ) || '' === $encoded ) { return false; }
    $bytes = base64_decode( $encoded, true );
    return false !== $bytes && hash_equals( '53904571a7ed1a98df54836cf277b41c8f6666f01ca7411ce92cf94bc15e8cc4', hash( 'sha256', $bytes ) ) ? $bytes : false;
}
function kreativ_pro_library_authorize() {
    nocache_headers();
    header( 'X-Robots-Tag: noindex, nofollow', true );
    header( 'X-Content-Type-Options: nosniff', true );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You are not allowed to access this resource.', 'kreativfont' ), '', array( 'response' => 403 ) );
    }
}
function kreativ_pro_library_install() {
    kreativ_pro_library_authorize();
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
    if ( ! current_user_can( 'manage_options' ) ) { wp_die( '', '', array( 'response' => 403 ) ); }
    $ready = false !== kreativ_pro_library_bytes();
    $preview_ready = $ready && class_exists( 'ZipArchive' );
    ?>
    <div class="kpl-page">
      <a class="kpl-back" href="<?php echo esc_url( home_url( '/pro/' ) ); ?>">← Pro workspace</a>
      <header class="kpl-hero"><div><p class="kpl-eyebrow">KREATIV FONT PRO / FONT LIBRARY</p><h1>Andrei <em>Pro.</em></h1><p>A distinctive typeface for expressive ideas. Explore the original family and its three styles.</p><span class="kpl-badge">PRIVATE ADMINISTRATOR PREVIEW</span></div><div class="kpl-hero-art" aria-hidden="true">Aa<span>.</span></div></header>
      <?php if ( ! $ready ) : ?>
      <section class="kpl-setup"><h2>Set up the release package</h2><p>Upload the original Andrei-Pro-2.0.zip to enable previews and downloads. It will be stored in private site storage, outside the public web directory.</p><?php $setup_status = isset( $_GET['library_setup'] ) ? sanitize_key( wp_unslash( $_GET['library_setup'] ) ) : ''; $setup_errors = array( 'storage' => 'Private storage is unavailable or cannot be created outside the web directory.', 'upload' => 'The server did not receive the package. Check its upload size limit.', 'checksum' => 'The uploaded file does not match the original Andrei Pro 2.0 package.', 'error' => 'The package could not be saved to private storage.' ); if ( isset( $setup_errors[ $setup_status ] ) ) : ?><p role="alert"><?php echo esc_html( $setup_errors[ $setup_status ] ); ?></p><?php endif; ?><form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="kreativ_pro_install_andrei"><?php wp_nonce_field( 'kreativ_pro_install_andrei' ); ?><label for="kpl-archive">Andrei Pro 2.0 release ZIP</label><input id="kpl-archive" name="andrei_archive" type="file" accept=".zip,application/zip" required><button type="submit">Install private package</button></form></section>
      <?php elseif ( ! $preview_ready ) : ?><p class="kpl-notice" role="status">The package is ready to download. Font previews require the server’s PHP ZIP extension.</p><?php endif; ?>
      <?php if ( $preview_ready ) : ?><style>
      @font-face{font-family:AndreiProPrivate;src:url('<?php echo esc_url_raw( kreativ_pro_library_resource_url( 'regular' ) ); ?>') format('woff2');font-weight:400;font-style:normal;font-display:swap}
      @font-face{font-family:AndreiProPrivate;src:url('<?php echo esc_url_raw( kreativ_pro_library_resource_url( 'bold' ) ); ?>') format('woff2');font-weight:700;font-style:normal;font-display:swap}
      @font-face{font-family:AndreiProPrivate;src:url('<?php echo esc_url_raw( kreativ_pro_library_resource_url( 'italic' ) ); ?>') format('woff2');font-weight:400;font-style:italic;font-display:swap}
      </style><?php endif; ?>
      <section class="kpl-specimen" aria-labelledby="kpl-specimen-title"><div class="kpl-section-top"><div><p class="kpl-eyebrow">TRY THE FAMILY</p><h2 id="kpl-specimen-title">Make it yours.</h2></div><p>Type your own words and explore each style.</p></div><div class="kpl-controls"><label>Style <select id="kpl-style"><option value="regular">Regular</option><option value="bold">Bold</option><option value="italic">Italic</option></select></label><label>Size <input id="kpl-size" type="range" min="30" max="120" value="64"> <output id="kpl-size-output">64 px</output></label></div><label class="kpl-sample-label" for="kpl-sample">Preview text</label><textarea id="kpl-sample" class="kpl-sample" rows="3"<?php echo $preview_ready ? '' : ' disabled'; ?>>Ideas become something beautiful.</textarea><?php if ( ! $preview_ready ) : ?><p>The preview will be available when the package and font engine are ready.</p><?php endif; ?></section>
      <section class="kpl-details"><div><p class="kpl-eyebrow">ABOUT THIS RELEASE</p><h2>Thoughtfully made<br>to stand out.</h2><p>Andrei Pro 2.0 includes extended Latin, nine ligatures, and a simple capital A alternate. The family includes Regular, Bold and Italic; no Bold Italic or variable font is supplied.</p></div><div class="kpl-facts"><p><span>STYLES</span> Regular · Bold · Italic</p><p><span>FORMATS</span> OTF · TTF · WOFF2</p><p><span>CHARACTER COVERAGE</span> 362 mapped codepoints per style</p><p><span>RELEASE</span> Version 2.000</p><p><span>LICENSE</span> Pro membership license included</p><?php if ( $ready ) : ?><a class="kpl-download" href="<?php echo esc_url( kreativ_pro_library_resource_url( 'download' ) ); ?>">Download release package ↗</a><p class="kpl-small">Includes fonts, license, specimen, manual and checksums. Review the included license for its exact terms.</p><?php endif; ?></div></section>
    </div>
    <?php
}

<?php
/** Private reference-font collection. The archive is verified before storing anything. */
function kreativ_original_catalog() {
    static $catalog = null;
    if ( null === $catalog ) {
        $data = file_get_contents( __DIR__ . '/original-font-catalog.json' );
        $catalog = json_decode( $data, true );
        if ( ! is_array( $catalog ) ) { $catalog = array(); }
    }
    return $catalog;
}
function kreativ_original_language_data() {
    static $data = null;
    if ( null === $data ) { $data = require __DIR__ . '/original-font-languages.php'; }
    return is_array( $data ) ? $data : array();
}
function kreativ_original_family( $slug ) {
    foreach ( kreativ_original_catalog() as $family ) {
        if ( $family['slug'] === $slug ) { return $family; }
    }
    return false;
}
function kreativ_original_key( $slug ) { return 'kreativ_original_font_' . $slug; }
function kreativ_original_install() {
    kreativ_pro_library_authorize( true );
    check_admin_referer( 'kreativ_original_install' );
    $slug = isset( $_POST['family'] ) ? sanitize_key( wp_unslash( $_POST['family'] ) ) : '';
    $family = $slug ? kreativ_original_family( $slug ) : false;
    $expected_hash = $slug ? ( $family['archive_sha256'] ?? '' ) : 'cc261444e997d4b5abe61a847b557af02837f8286c2a5b6bbe5c95a8a6036cfb';
    $families = $slug ? array( $family ) : array_filter( kreativ_original_catalog(), static function ( $entry ) {
        return empty( $entry['archive_sha256'] );
    } );
    $file = isset( $_FILES['original_archive'] ) ? $_FILES['original_archive'] : array();
    $status = 'upload';
    if ( class_exists( 'ZipArchive' ) && ! empty( $file['tmp_name'] ) && isset( $file['error'] ) && UPLOAD_ERR_OK === $file['error'] && is_uploaded_file( $file['tmp_name'] ) ) {
        $path = $file['tmp_name'];
        $status = 'checksum';
        $checksum = hash_file( 'sha256', $path );
        if ( $expected_hash && false !== $checksum && hash_equals( $expected_hash, $checksum ) ) {
            $zip = new ZipArchive();
            $status = 'archive';
            if ( true === $zip->open( $path ) ) {
                $records = array();
                foreach ( $families as $family ) {
                    $package = $zip->getFromName( $family['entry'] );
                    if ( false === $package ) { $records = array(); break; }
                    $record = array( 'package' => base64_encode( $package ), 'fonts' => array() );
                    foreach ( $family['styles'] as $style ) {
                        $font = $zip->getFromName( $style['entry'] );
                        if ( false === $font ) { $records = array(); break 2; }
                        $record['fonts'][ $style['id'] ] = base64_encode( $font );
                    }
                    $records[ $family['slug'] ] = $record;
                }
                $zip->close();
                if ( count( $records ) === count( $families ) ) {
                    $status = 'storage';
                    foreach ( $records as $slug => $record ) {
                        $key = kreativ_original_key( $slug );
                        $existing = get_option( $key, false );
                        if ( false !== $existing && $existing !== $record ) { break; }
                        if ( false === $existing ) { add_option( $key, $record, '', false ); }
                        if ( get_option( $key, false ) !== $record ) { break; }
                        unset( $records[ $slug ] );
                    }
                    if ( empty( $records ) ) { $status = 'installed'; }
                }
            }
        }
    }
    wp_safe_redirect( add_query_arg( 'original_setup', $status, home_url( '/pro/library/' ) ) );
    exit;
}
add_action( 'admin_post_kreativ_original_install', 'kreativ_original_install' );
function kreativ_original_resource() {
    kreativ_pro_library_authorize();
    check_admin_referer( 'kreativ_original_resource' );
    $slug = isset( $_GET['family'] ) ? sanitize_key( wp_unslash( $_GET['family'] ) ) : '';
    $kind = isset( $_GET['resource'] ) ? sanitize_key( wp_unslash( $_GET['resource'] ) ) : '';
    $family = kreativ_original_family( $slug );
    $record = $family ? get_option( kreativ_original_key( $slug ), false ) : false;
    if ( ! is_array( $record ) ) { wp_die( 'Font unavailable.', '', array( 'response' => 404 ) ); }
    $encoded = false;
    if ( 'download' === $kind ) {
        $encoded = isset( $record['package'] ) ? $record['package'] : false;
        header( 'Content-Type: application/zip' );
        header( 'Content-Disposition: attachment; filename="' . $slug . '.zip"' );
    } else {
        foreach ( $family['styles'] as $style ) {
            if ( $style['id'] === $kind && isset( $record['fonts'][ $kind ] ) ) { $encoded = $record['fonts'][ $kind ]; break; }
        }
        header( 'Content-Type: font/ttf' );
    }
    $bytes = is_string( $encoded ) ? base64_decode( $encoded, true ) : false;
    if ( false === $bytes ) { wp_die( 'Font unavailable.', '', array( 'response' => 404 ) ); }
    if ( 'download' === $kind ) {
        $bytes = kreativ_pro_lifetime_package( $bytes, false, $slug );
        if ( false === $bytes ) { wp_die( 'The licensed release could not be prepared.', '', array( 'response' => 500 ) ); }
    }
    header( 'Content-Length: ' . strlen( $bytes ) );
    echo $bytes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary font data.
    exit;
}
add_action( 'admin_post_kreativ_original_resource', 'kreativ_original_resource' );
add_action( 'admin_post_nopriv_kreativ_original_resource', 'kreativ_original_resource' );
function kreativ_original_url( $slug, $resource ) {
    return html_entity_decode( wp_nonce_url( add_query_arg( array( 'action' => 'kreativ_original_resource', 'family' => $slug, 'resource' => $resource ), admin_url( 'admin-post.php' ) ), 'kreativ_original_resource' ), ENT_QUOTES, 'UTF-8' );
}

function kreativ_original_library_cover( $slug, $name ) {
    $path = '/assets/pro-library/' . $slug . '.webp';
    if ( is_file( get_theme_file_path( $path ) ) ) {
        ?>
        <img class="kpl-family-cover" src="<?php echo esc_url( get_theme_file_uri( $path ) ); ?>" width="960" height="540" alt="" loading="lazy" decoding="async">
        <?php
    } else {
        ?>
        <div class="kpl-family-cover kpl-cover-fallback" aria-hidden="true"><?php echo esc_html( $name ); ?></div>
        <?php
    }
}

function kreativ_original_library_section( $andrei_ready = false ) {
    $catalog = kreativ_original_catalog();
    $languages = kreativ_original_language_data();
    $analysis = json_decode( file_get_contents( __DIR__ . '/original-font-analysis.json' ), true );
    if ( ! is_array( $analysis ) ) { $analysis = array(); }
    $installed = 0;
    $collection_size = 0;
    foreach ( $catalog as $family ) {
        if ( ! empty( $family['archive_sha256'] ) ) { continue; }
        ++$collection_size;
        if ( is_array( get_option( kreativ_original_key( $family['slug'] ), false ) ) ) { ++$installed; }
    }
    ?>
    <section class="kpl-originals" aria-labelledby="kpl-originals-title">
      <h2 id="kpl-originals-title">Font families</h2>
      <?php if ( $installed < $collection_size && current_user_can( 'manage_options' ) ) : ?>
      <div class="kpl-setup"><h3>Install the private collection</h3><p>Upload the prepared original-font collection ZIP to enable the font previews and individual downloads. <?php echo esc_html( $installed . ' of ' . $collection_size ); ?> installed.</p>
        <?php $state = isset( $_GET['original_setup'] ) ? sanitize_key( wp_unslash( $_GET['original_setup'] ) ) : ''; if ( $state && 'installed' !== $state ) : ?><p role="alert">The collection could not be installed (<?php echo esc_html( $state ); ?>). Check the package and server upload limit.</p><?php endif; ?>
        <form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" enctype="multipart/form-data"><input type="hidden" name="action" value="kreativ_original_install"><?php wp_nonce_field( 'kreativ_original_install' ); ?><label>Original font collection ZIP <input type="file" name="original_archive" accept=".zip,application/zip" required></label> <button type="submit">Install private collection</button></form></div>
      <?php endif; ?>
      <div class="kpl-library-filters" hidden>
        <div class="kpl-library-fields">
          <label>Family name <input id="kpl-family-search" type="search" placeholder="Search fonts" autocomplete="off"></label>
          <label>Language coverage <select id="kpl-family-language" aria-describedby="kpl-coverage-filter-note"><option value="">All languages</option></select></label>
          <label>Style <select id="kpl-family-style"><option value="">All styles</option></select></label>
        </div>
        <p id="kpl-coverage-filter-note">Matches use estimated character coverage for the selected style or any style when all styles are shown.</p>
        <div class="kpl-library-footer">
          <p id="kpl-library-status" role="status"></p>
          <button id="kpl-clear-filters" type="button" disabled>Clear filters</button>
        </div>
      </div>
      <div class="kpl-original-grid">
      <?php if ( $andrei_ready ) : ?>
        <article class="kpl-original-card" data-library-featured data-coverage="<?php echo esc_attr( wp_json_encode( $languages['andrei'] ?? array() ) ); ?>">
          <?php kreativ_original_library_cover( 'andrei-pro', 'Andrei Pro' ); ?>
          <div class="kpl-family-body">
            <h3>Andrei Pro</h3>
            <div class="kpl-family-meta">
              <span>3 styles</span>
              <a href="<?php echo esc_url( kreativ_pro_library_resource_url( 'download' ) ); ?>">Download font files <span aria-hidden="true">↓</span></a>
            </div>
          </div>
          <a class="kpl-family-preview-link" href="#kpl-specimen-title">Preview Andrei Pro <span aria-hidden="true">↓</span></a>
        </article>
      <?php endif; ?>
      <?php foreach ( $catalog as $family ) :
          $ready = is_array( get_option( kreativ_original_key( $family['slug'] ), false ) );
          $family_languages = $family['languages'] ?? $languages['original'][ $family['slug'] ] ?? array();
          $family_analysis = $family['analysis'] ?? $analysis[ $family['slug'] ] ?? array();
      ?>
        <article class="kpl-original-card" id="kpl-family-<?php echo esc_attr( $family['slug'] ); ?>" data-original-font="<?php echo esc_attr( $family['slug'] ); ?>" tabindex="-1">
          <?php kreativ_original_library_cover( $family['slug'], $family['name'] ); ?>
          <div class="kpl-family-body">
            <h3><?php echo esc_html( $family['name'] ); ?></h3>
            <div class="kpl-family-meta">
              <span><?php echo esc_html( count( $family['styles'] ) ); ?> <?php echo 1 === count( $family['styles'] ) ? 'style' : 'styles'; ?></span>
              <?php if ( $ready ) : ?>
                <a href="<?php echo esc_url( kreativ_original_url( $family['slug'], 'download' ) ); ?>">Download font files <span aria-hidden="true">↓</span></a>
              <?php endif; ?>
            </div>
          </div>
          <?php if ( $ready ) : ?>
            <details class="kpl-family-preview">
              <summary aria-label="<?php echo esc_attr( 'Preview ' . $family['name'] ); ?>">Preview &amp; inspect</summary>
              <div class="kpl-family-preview-body">
                <label>Style
                  <select class="kpl-original-style">
                    <?php foreach ( $family['styles'] as $style ) : ?>
                      <option value="<?php echo esc_attr( $style['id'] ); ?>" data-font-url="<?php echo esc_url( kreativ_original_url( $family['slug'], $style['id'] ) ); ?>"><?php echo esc_html( $style['name'] ); ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label class="kpl-original-preview-label">Preview text
                  <textarea class="kpl-original-preview" rows="2"><?php echo esc_textarea( $family['name'] . ' makes an impression.' ); ?></textarea>
                </label>
                <details class="kpl-original-details" data-coverage="<?php echo esc_attr( wp_json_encode( $family_languages ) ); ?>" data-analysis="<?php echo esc_attr( wp_json_encode( $family_analysis ) ); ?>">
                  <summary>Character set &amp; OpenType features</summary>
                  <div class="kpl-original-analysis"></div>
                </details>
                <?php kreativ_pro_specimen_link( $family['slug'], $family['styles'][0]['id'], $family['name'] ); ?>
                <div class="kpl-package-info"><p><strong>Styles:</strong> <?php echo esc_html( implode( ', ', array_column( $family['styles'], 'name' ) ) ); ?>. Downloaded as a ZIP; open it to see the font files and included license.</p><p><strong>Commercial use:</strong> Up to 5 named users. Where webfonts are supplied: up to 3 domains and 100,000 combined monthly pageviews. Review the included license for full terms.</p></div>
              </div>
            </details>
          <?php else : ?>
            <div class="kpl-family-preview-body">
            <p>Preview and download available after installation.</p>
            <?php if ( ! empty( $family['archive_sha256'] ) && current_user_can( 'manage_options' ) ) : ?>
              <?php $state = isset( $_GET['original_setup'] ) ? sanitize_key( wp_unslash( $_GET['original_setup'] ) ) : ''; if ( $state && 'installed' !== $state ) : ?><p role="alert">This release could not be installed (<?php echo esc_html( $state ); ?>).</p><?php endif; ?>
              <form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="kreativ_original_install">
                <input type="hidden" name="family" value="<?php echo esc_attr( $family['slug'] ); ?>">
                <?php wp_nonce_field( 'kreativ_original_install' ); ?>
                <label>Private release ZIP <input type="file" name="original_archive" accept=".zip,application/zip" required></label>
                <button type="submit">Install private release</button>
              </form>
            <?php endif; ?>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
      </div>
    </section>
    <?php
}

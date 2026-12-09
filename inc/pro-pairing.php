<?php
/** Private, administrator-only pairing studio. */
function kreativ_pro_pairing_options() {
    $options = array();
    if ( false !== kreativ_pro_library_bytes() ) {
        foreach ( array( 'regular' => 'Regular', 'bold' => 'Bold', 'italic' => 'Italic' ) as $id => $label ) {
            $options[] = array( 'id' => 'andrei-' . $id, 'label' => 'Andrei Pro — ' . $label, 'url' => html_entity_decode( kreativ_pro_library_resource_url( $id ), ENT_QUOTES, 'UTF-8' ) );
        }
    }
    foreach ( kreativ_original_catalog() as $family ) {
        if ( ! is_array( get_option( kreativ_original_key( $family['slug'] ), false ) ) ) { continue; }
        foreach ( $family['styles'] as $style ) {
            $options[] = array( 'id' => $family['slug'] . '-' . $style['id'], 'label' => $family['name'] . ' — ' . $style['name'], 'url' => kreativ_original_url( $family['slug'], $style['id'] ) );
        }
    }
    return $options;
}
function kreativ_pro_pairing_page() {
    if ( ! current_user_can( 'manage_options' ) ) { wp_die( '', '', array( 'response' => 403 ) ); }
    $fonts = kreativ_pro_pairing_options();
    ?>
    <main class="kpp" id="kpp-studio">
      <a class="kpp-back" href="<?php echo esc_url( home_url( '/pro/workspace/' ) ); ?>">← Pro workspace</a>
      <header class="kpp-header"><p>PRO TYPOGRAPHY TOOLS / 02</p><h1>Font Pairing <em>Pro.</em></h1><p>Bring your original fonts together and see how they work in context.</p><span>ADMINISTRATOR PREVIEW</span></header>
      <?php if ( ! $fonts ) : ?><div class="kpp-empty"><h2>Your font library is empty.</h2><p>Install your fonts in the private library to start pairing.</p><a href="<?php echo esc_url( home_url( '/pro/library/' ) ); ?>">Open font library →</a></div><?php else : ?>
      <div class="kpp-grid"><section class="kpp-controls" aria-labelledby="kpp-settings-title"><h2 id="kpp-settings-title">Build your pairing.</h2><p class="kpp-help">Choose a style for each role and edit the sample to suit your project.</p>
        <?php foreach ( array( 'heading' => 'Headline', 'body' => 'Body' ) as $role => $label ) : ?>
        <fieldset><legend><?php echo esc_html( $label ); ?></legend><label for="kpp-<?php echo esc_attr( $role ); ?>-font">Font and style</label><select id="kpp-<?php echo esc_attr( $role ); ?>-font"><?php foreach ( $fonts as $font ) : ?><option value="<?php echo esc_attr( $font['id'] ); ?>" data-font-url="<?php echo esc_url( $font['url'] ); ?>"><?php echo esc_html( $font['label'] ); ?></option><?php endforeach; ?></select><label for="kpp-<?php echo esc_attr( $role ); ?>-size">Size <output id="kpp-<?php echo esc_attr( $role ); ?>-size-value"><?php echo 'heading' === $role ? '64' : '20'; ?> px</output></label><input id="kpp-<?php echo esc_attr( $role ); ?>-size" type="range" min="<?php echo 'heading' === $role ? '24' : '12'; ?>" max="<?php echo 'heading' === $role ? '120' : '40'; ?>" value="<?php echo 'heading' === $role ? '64' : '20'; ?>"><label for="kpp-<?php echo esc_attr( $role ); ?>-leading">Line height <output id="kpp-<?php echo esc_attr( $role ); ?>-leading-value"><?php echo 'heading' === $role ? '1.1' : '1.5'; ?></output></label><input id="kpp-<?php echo esc_attr( $role ); ?>-leading" type="range" min="0.8" max="2.2" step="0.1" value="<?php echo 'heading' === $role ? '1.1' : '1.5'; ?>"><p class="kpp-font-status" id="kpp-<?php echo esc_attr( $role ); ?>-status" role="status">Loading font…</p></fieldset>
        <?php endforeach; ?>
        <label for="kpp-heading-text">Headline text</label><textarea id="kpp-heading-text" rows="2" maxlength="250">Thoughtful type makes ideas visible.</textarea><label for="kpp-body-text">Body text</label><textarea id="kpp-body-text" rows="5" maxlength="1000">The right combination brings clarity and character to a design. Explore the details, find your rhythm, and make something worth sharing.</textarea>
        <div class="kpp-colors"><div><label for="kpp-color">Text color</label><input type="color" id="kpp-color" value="#253020"></div><div><label for="kpp-background">Background</label><input type="color" id="kpp-background" value="#f0f3e7"></div></div>
        <div class="kpp-actions"><button type="button" id="kpp-swap">Swap fonts</button><button type="button" id="kpp-save" disabled>Save pairing</button></div><p class="kpp-help" id="kpp-status" role="status"></p>
      </section><div class="kpp-right"><section class="kpp-preview" aria-labelledby="kpp-preview-title"><div class="kpp-preview-top"><div><p>LIVE SPECIMEN</p><h2 id="kpp-preview-title">See them together.</h2></div><span>01 / 02</span></div><div id="kpp-specimen" class="kpp-specimen"><p class="kpp-specimen-label">THE ART OF COMBINATION</p><p id="kpp-heading-preview" class="kpp-heading-preview"></p><p id="kpp-body-preview" class="kpp-body-preview"></p><div class="kpp-preview-line"></div><p class="kpp-specimen-footer">A FONT PAIRING STUDY <span>✳</span></p></div><p class="kpp-help">Missing characters may be shown in a fallback font. Compare the actual font files and their licenses before using a pairing.</p></section>
        <section class="kpp-saved" aria-labelledby="kpp-saved-title"><div class="kpp-saved-top"><div><p>SAVED IN THIS BROWSER</p><h2 id="kpp-saved-title">Your pairings.</h2></div><span id="kpp-count">0 saved</span></div><p class="kpp-help">Saved locally on this device. Clearing browser data removes them.</p><div id="kpp-saved-list"></div></section></div></div>
      <?php endif; ?>
    </main>
    <?php
}

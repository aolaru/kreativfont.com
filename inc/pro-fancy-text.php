<?php
/** Administrator preview of the Pro text studio. */
function kreativ_pro_fancy_text_page() {
    if ( ! current_user_can( 'manage_options' ) ) { wp_die( '', '', array( 'response' => 403 ) ); }
    $andrei_ready = false !== kreativ_pro_library_bytes();
    ?>
    <main class="kftpro" id="kftpro">
      <a class="kftpro-back" href="<?php echo esc_url( home_url( '/pro/workspace/' ) ); ?>">← Pro workspace</a>
      <header class="kftpro-header"><p>PRO TYPOGRAPHY TOOLS / 01</p><h1>Fancy Text <em>Pro.</em></h1><p>Create expressive text for sharing, or make a graphic with your original fonts.</p><span>ADMINISTRATOR PREVIEW</span></header>
      <div class="kftpro-layout">
        <section class="kftpro-controls" aria-labelledby="kftpro-compose"><h2 id="kftpro-compose">Make something yours.</h2>
          <label for="kftpro-text">Your text</label><textarea id="kftpro-text" rows="4" maxlength="500">Make something beautiful.</textarea>
          <div class="kftpro-unicode"><label for="kftpro-unicode-style">Copy a Unicode style</label><select id="kftpro-unicode-style"><option value="bold">Bold</option><option value="italic">Italic</option><option value="bolditalic">Bold italic</option><option value="monospace">Monospace</option><option value="circled">Circled</option></select><p id="kftpro-unicode-output"></p><button id="kftpro-copy" type="button">Copy styled text</button><span id="kftpro-copy-status" role="status"></span><p class="kftpro-help">Unicode styles change basic Latin letters and some numbers. Other characters stay as entered. Appearance varies by app.</p></div>
          <div class="kftpro-rule"></div><h3>Design your graphic</h3>
          <label for="kftpro-font">Font and style</label><select id="kftpro-font">
          <?php if ( $andrei_ready ) : foreach ( array( 'regular' => 'Regular', 'bold' => 'Bold', 'italic' => 'Italic' ) as $id => $label ) : ?><option value="<?php echo esc_attr( 'andrei-' . $id ); ?>" data-font-url="<?php echo esc_url( kreativ_pro_library_resource_url( $id ) ); ?>">Andrei Pro — <?php echo esc_html( $label ); ?></option><?php endforeach; endif; ?>
          <?php foreach ( kreativ_original_catalog() as $family ) : if ( ! is_array( get_option( kreativ_original_key( $family['slug'] ), false ) ) ) { continue; } foreach ( $family['styles'] as $style ) : ?><option value="<?php echo esc_attr( $family['slug'] . '-' . $style['id'] ); ?>" data-font-url="<?php echo esc_url( kreativ_original_url( $family['slug'], $style['id'] ) ); ?>"><?php echo esc_html( $family['name'] . ' — ' . $style['name'] ); ?></option><?php endforeach; endforeach; ?>
          </select>
          <?php if ( ! $andrei_ready ) : ?><p class="kftpro-help">Install Andrei Pro in the <a href="<?php echo esc_url( home_url( '/pro/library/' ) ); ?>">font library</a> to use it here.</p><?php endif; ?>
          <div class="kftpro-pair"><div><label for="kftpro-size">Text size <output id="kftpro-size-value">100 px</output></label><input id="kftpro-size" type="range" min="24" max="200" value="100"></div><div><label for="kftpro-leading">Line spacing <output id="kftpro-leading-value">1.2</output></label><input id="kftpro-leading" type="range" min="0.8" max="2" step="0.1" value="1.2"></div></div>
          <div class="kftpro-pair"><div><label for="kftpro-color">Text color</label><input id="kftpro-color" type="color" value="#263321"></div><div><label for="kftpro-background">Background color</label><input id="kftpro-background" type="color" value="#edf2df"></div></div>
          <div class="kftpro-pair"><div><label for="kftpro-format">Canvas</label><select id="kftpro-format"><option value="1200x1200">Square · 1200 × 1200</option><option value="1600x900">Landscape · 1600 × 900</option><option value="1080x1350">Portrait · 1080 × 1350</option></select></div><div><label for="kftpro-align">Text alignment</label><select id="kftpro-align"><option value="center">Center</option><option value="left">Left</option><option value="right">Right</option></select></div></div>
          <label class="kftpro-check"><input id="kftpro-transparent" type="checkbox"> Transparent background</label>
          <button type="button" id="kftpro-download" disabled>Download PNG</button><p class="kftpro-help" id="kftpro-status" role="status">Preparing preview…</p>
        </section>
        <section class="kftpro-stage" aria-labelledby="kftpro-preview-title"><div class="kftpro-stage-head"><div><p>LIVE PREVIEW</p><h2 id="kftpro-preview-title">Your composition.</h2></div><span>PNG</span></div><div class="kftpro-canvas-wrap"><canvas id="kftpro-canvas" width="1200" height="1200" aria-label="Graphic preview of your text"></canvas></div><p>Use line breaks to arrange your text. Long lines wrap within the canvas.</p></section>
      </div>
    </main>
    <?php
}

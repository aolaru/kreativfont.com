<?php
function kreativ_pro_fancy_text_page() {
    if ( ! kreativ_pro_has_access() ) { wp_die( '', '', array( 'response' => 403 ) ); }
    $fonts = kreativ_pro_tool_font_options();
    $photos = array_filter( kreativ_pro_design_packs(), 'kreativ_pro_design_pack_ready' );
    ?>
    <div class="kftpro kpt container" id="kftpro">
        <?php kreativ_pro_tool_navigation( 'fancy-text' ); ?>
        <header class="kpt-header">
            <h1>Fancy Text <span>Pro</span></h1>
            <p>Create a font specimen or text graphic, export it as a PNG, or copy styled text for another app.</p>
        </header>

        <div class="kpt-layout">
            <section class="kpt-panel kftpro-controls" aria-labelledby="kftpro-compose">
                <h2 id="kftpro-compose">Design your graphic</h2>
                <label for="kftpro-layout">Layout preset</label>
                <select id="kftpro-layout">
                    <option value="custom">Custom</option>
                    <option value="showcase">Typeface showcase · Landscape</option>
                    <option value="poster">Poster · Portrait</option>
                    <option value="social">Social graphic · Square</option>
                </select>
                <label for="kftpro-text">Your text</label>
                <textarea id="kftpro-text" rows="3" maxlength="500">Make something beautiful.</textarea>
                <label for="kftpro-font">Font and style</label>
                <select id="kftpro-font">
                    <?php foreach ( $fonts as $font ) : ?>
                        <option value="<?php echo esc_attr( $font['id'] ); ?>" data-font-url="<?php echo esc_url( $font['url'] ); ?>"><?php echo esc_html( $font['label'] ); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ( ! $fonts ) : ?>
                    <p class="kpt-help">Open the <a href="<?php echo esc_url( home_url( '/pro/library/' ) ); ?>">font library</a> to check which originals are available.</p>
                <?php endif; ?>
                <?php if ( $photos ) : ?>
                    <label for="kftpro-photo">Background photo</label>
                    <select id="kftpro-photo" aria-describedby="kftpro-photo-status">
                        <option value="">No photo</option>
                        <?php foreach ( $photos as $slug => $pack ) : ?>
                            <option value="<?php echo esc_attr( $slug ); ?>" data-image-url="<?php echo esc_url( kreativ_pro_design_asset_url( $slug, 'preview' ) ); ?>"><?php echo esc_html( $pack['name'] ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="kpt-help" id="kftpro-photo-status" role="status"></p>
                <?php endif; ?>

                <div class="kpt-fields">
                    <div><label for="kftpro-size">Text size <output id="kftpro-size-value">100 px</output></label><input id="kftpro-size" type="range" min="24" max="200" value="100"></div>
                    <div><label for="kftpro-leading">Line spacing <output id="kftpro-leading-value">1.2</output></label><input id="kftpro-leading" type="range" min="0.8" max="2" step="0.1" value="1.2"></div>
                    <div><label for="kftpro-color">Text color</label><input id="kftpro-color" type="color" value="#242147"></div>
                    <div><label for="kftpro-background">Background color</label><input id="kftpro-background" type="color" value="#eeebff"></div>
                    <div>
                        <label for="kftpro-format">Canvas</label>
                        <select id="kftpro-format">
                            <option value="1200x1200">Square</option>
                            <option value="1600x900">Landscape</option>
                            <option value="1080x1350">Portrait</option>
                        </select>
                    </div>
                    <div>
                        <label for="kftpro-align">Text alignment</label>
                        <select id="kftpro-align">
                            <option value="center">Center</option>
                            <option value="left">Left</option>
                            <option value="right">Right</option>
                        </select>
                    </div>
                </div>
                <label class="kpt-check"><input id="kftpro-transparent" type="checkbox"> Transparent background</label>
                <div class="kpt-actions">
                    <button class="kpt-primary" type="button" id="kftpro-download" disabled>Download PNG</button>
                    <button type="button" id="kftpro-fit" disabled>Fit text</button>
                </div>
                <p class="kpt-help" id="kftpro-status" role="status">Preparing preview…</p>

                <details class="kftpro-unicode">
                    <summary>Copy styled Unicode text</summary>
                    <label for="kftpro-unicode-style">Unicode style</label>
                    <select id="kftpro-unicode-style">
                        <option value="bold">Bold</option><option value="italic">Italic</option>
                        <option value="bolditalic">Bold italic</option><option value="monospace">Monospace</option>
                        <option value="circled">Circled</option>
                    </select>
                    <p id="kftpro-unicode-output"></p>
                    <div class="kpt-actions"><button type="button" id="kftpro-copy">Copy styled text</button><span id="kftpro-copy-status" role="status"></span></div>
                    <p class="kpt-help">Styles change basic Latin letters and some numbers. Appearance varies by app.</p>
                </details>
            </section>
            <section class="kpt-panel kftpro-stage" aria-labelledby="kftpro-preview-title">
                <div class="kpt-panel-heading">
                    <h2 id="kftpro-preview-title">Live preview</h2>
                    <span id="kftpro-dimensions">1200 × 1200</span>
                </div>
                <div class="kftpro-canvas-wrap">
                    <canvas id="kftpro-canvas" width="1200" height="1200" aria-label="Graphic preview of your text"></canvas>
                </div>
                <p class="kpt-help">Line breaks are preserved. Long lines wrap within the canvas.</p>
            </section>
        </div>
    </div>
    <?php
}

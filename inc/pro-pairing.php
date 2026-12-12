<?php
/** Installed font styles available to the Pro tools. */
function kreativ_pro_tool_font_options() {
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
    if ( ! kreativ_pro_has_access() ) { wp_die( '', '', array( 'response' => 403 ) ); }
    $fonts = kreativ_pro_tool_font_options();
    ?>
    <div class="kpp kpt container" id="kpp-studio">
        <?php kreativ_pro_tool_navigation( 'pairing' ); ?>
        <header class="kpt-header">
            <h1>Font Pairing <span>Pro</span></h1>
            <p>Compare headline and body styles using your own text or a sample layout.</p>
        </header>

        <?php if ( ! $fonts ) : ?>
            <div class="kpt-panel">
                <h2>Your font library is empty</h2>
                <p>Open the font library to check which original fonts are available.</p>
                <a href="<?php echo esc_url( home_url( '/pro/library/' ) ); ?>">Open font library →</a>
            </div>
        <?php else : ?>
            <div class="kpt-layout">
                <section class="kpt-panel kpp-controls" aria-labelledby="kpp-settings-title">
                    <h2 id="kpp-settings-title">Build your pairing</h2>
                    <label for="kpp-sample">Sample text</label>
                    <select id="kpp-sample">
                        <option value="">Custom</option>
                        <option value="editorial">Editorial</option>
                        <option value="poster">Event poster</option>
                        <option value="product">Product page</option>
                    </select>
                    <?php foreach ( array( 'heading' => 'Headline', 'body' => 'Body' ) as $role => $label ) : ?>
                        <?php $headline = 'heading' === $role; ?>
                        <fieldset>
                            <legend><?php echo esc_html( $label ); ?></legend>
                            <label for="kpp-<?php echo esc_attr( $role ); ?>-font">Font and style</label>
                            <select id="kpp-<?php echo esc_attr( $role ); ?>-font">
                                <?php foreach ( $fonts as $font ) : ?>
                                    <option value="<?php echo esc_attr( $font['id'] ); ?>" data-font-url="<?php echo esc_url( $font['url'] ); ?>"><?php echo esc_html( $font['label'] ); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="kpt-fields">
                                <div>
                                    <label for="kpp-<?php echo esc_attr( $role ); ?>-size">Size <output id="kpp-<?php echo esc_attr( $role ); ?>-size-value"><?php echo $headline ? '64' : '20'; ?> px</output></label>
                                    <input id="kpp-<?php echo esc_attr( $role ); ?>-size" type="range" min="<?php echo $headline ? '24' : '12'; ?>" max="<?php echo $headline ? '120' : '40'; ?>" value="<?php echo $headline ? '64' : '20'; ?>">
                                </div>
                                <div>
                                    <label for="kpp-<?php echo esc_attr( $role ); ?>-leading">Line height <output id="kpp-<?php echo esc_attr( $role ); ?>-leading-value"><?php echo $headline ? '1.1' : '1.5'; ?></output></label>
                                    <input id="kpp-<?php echo esc_attr( $role ); ?>-leading" type="range" min="0.8" max="2.2" step="0.1" value="<?php echo $headline ? '1.1' : '1.5'; ?>">
                                </div>
                            </div>
                            <p class="kpt-help kpp-font-status" id="kpp-<?php echo esc_attr( $role ); ?>-status" role="status">Loading font…</p>
                        </fieldset>
                    <?php endforeach; ?>
                    <label for="kpp-heading-text">Headline text</label>
                    <textarea id="kpp-heading-text" rows="2" maxlength="250">Thoughtful type makes ideas visible.</textarea>
                    <label for="kpp-body-text">Body text</label>
                    <textarea id="kpp-body-text" rows="3" maxlength="1000">The right combination brings clarity and character to a design. Explore the details, find your rhythm, and make something worth sharing.</textarea>
                    <div class="kpt-fields">
                        <div><label for="kpp-color">Text color</label><input type="color" id="kpp-color" value="#242147"></div>
                        <div><label for="kpp-background">Background</label><input type="color" id="kpp-background" value="#eeebff"></div>
                    </div>
                    <div class="kpt-actions">
                        <button class="kpt-primary" type="button" id="kpp-save" disabled>Save pairing</button>
                        <button type="button" id="kpp-swap">Swap fonts</button>
                        <button type="button" id="kpp-copy" disabled>Copy settings</button>
                    </div>
                    <p class="kpt-help" id="kpp-status" role="status"></p>
                </section>
                <div class="kpp-right">
                    <section class="kpt-panel" aria-labelledby="kpp-preview-title">
                        <h2 id="kpp-preview-title">Live specimen</h2>
                        <div id="kpp-specimen" class="kpp-specimen">
                            <p id="kpp-heading-preview" class="kpp-heading-preview"></p>
                            <p id="kpp-body-preview" class="kpp-body-preview"></p>
                        </div>
                        <p class="kpt-help">Missing characters may appear in a fallback font.</p>
                    </section>
                    <section class="kpt-panel" aria-labelledby="kpp-saved-title">
                        <div class="kpt-panel-heading">
                            <h2 id="kpp-saved-title">Saved pairings</h2>
                            <span id="kpp-count">0 saved</span>
                        </div>
                        <p class="kpt-help">Pairings are saved in this browser.</p>
                        <div id="kpp-saved-list"></div>
                    </section>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

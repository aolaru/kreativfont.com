<?php
function kreativ_pro_naming_page() {
    if ( ! kreativ_pro_has_access() ) { wp_die( '', '', array( 'response' => 403 ) ); }
    ?>
    <div class="kpn kpt container" id="kpn-studio" data-fancy-url="<?php echo esc_url( home_url( '/pro/fancy-text/' ) ); ?>">
        <?php kreativ_pro_tool_navigation( 'naming' ); ?>
        <header class="kpt-header">
            <h1>Font Name <span>Pro</span></h1>
            <p>Generate ideas for a type family, save your shortlist, and try a name in a specimen.</p>
        </header>

        <div class="kpt-layout">
            <section class="kpt-panel">
                <h2>Find a name</h2>
                <form id="kpn-form">
                    <label for="kpn-keyword">Starting word <small>Optional</small></label>
                    <input id="kpn-keyword" maxlength="30" placeholder="e.g. Studio, River, Forma">
                    <label for="kpn-direction">Creative direction</label>
                    <select id="kpn-direction">
                        <option value="modern">Modern</option><option value="editorial">Editorial</option>
                        <option value="playful">Playful</option><option value="heritage">Heritage</option>
                        <option value="geometric">Geometric</option>
                    </select>
                    <label for="kpn-format">Name format</label>
                    <select id="kpn-format"><option value="one">One word</option><option value="two">Two words</option></select>
                    <div class="kpt-actions"><button class="kpt-primary" id="kpn-generate" type="submit">Generate ideas</button></div>
                </form>
                <p class="kpt-help">Check existing fonts and trademarks before choosing a name.</p>
            </section>
            <div class="kpn-right">
                <section class="kpt-panel" aria-labelledby="kpn-results-title">
                    <div class="kpt-panel-heading"><h2 id="kpn-results-title">Name ideas</h2><span id="kpn-count" role="status"></span></div>
                    <div id="kpn-results"></div>
                </section>
                <section class="kpt-panel" aria-labelledby="kpn-saved-title">
                    <div class="kpt-panel-heading">
                        <h2 id="kpn-saved-title">Shortlist</h2>
                        <button type="button" id="kpn-copy-list" disabled>Copy shortlist</button>
                    </div>
                    <p class="kpt-help">Your shortlist is saved in this browser.</p>
                    <p class="kpt-help" id="kpn-saved-empty">Save a name to start your shortlist.</p>
                    <div id="kpn-saved-list"></div>
                </section>
                <p id="kpn-status" class="kpt-help" role="status"></p>
            </div>
        </div>
    </div>
    <?php
}

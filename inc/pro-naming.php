<?php
function kreativ_pro_naming_page() {
    if ( ! current_user_can( 'manage_options' ) ) { wp_die( '', '', array( 'response' => 403 ) ); }
    ?>
    <main class="kpn" id="kpn-studio">
      <a class="kpn-back" href="<?php echo esc_url( home_url( '/pro/workspace/' ) ); ?>">← Pro workspace</a>
      <header class="kpn-header"><p>PRO TYPOGRAPHY TOOLS / 03</p><h1>Font Name <em>Pro.</em></h1><p>Explore names for a type family, save your favorites, and sketch out its styles.</p><span>ADMINISTRATOR PREVIEW</span></header>
      <div class="kpn-grid"><section class="kpn-panel"><h2>Find a name.</h2><label for="kpn-keyword">Starting word <small>optional</small></label><input id="kpn-keyword" maxlength="30" placeholder="e.g. Studio, River, Forma"><label for="kpn-direction">Creative direction</label><select id="kpn-direction"><option value="modern">Modern</option><option value="editorial">Editorial</option><option value="playful">Playful</option><option value="heritage">Heritage</option><option value="geometric">Geometric</option></select><label for="kpn-format">Name format</label><select id="kpn-format"><option value="one">One word</option><option value="two">Two words</option></select><button id="kpn-generate" type="button">Generate ideas</button><p class="kpn-help">Names are starting points, not availability checks. Research trademarks and existing fonts before choosing one.</p></section>
      <section class="kpn-panel"><div class="kpn-heading"><div><p>NAME IDEAS</p><h2>Explore possibilities.</h2></div><span id="kpn-count"></span></div><div id="kpn-results" class="kpn-results"></div><p id="kpn-status" class="kpn-help" role="status"></p><div class="kpn-saved"><div class="kpn-heading"><div><p>YOUR SHORTLIST</p><h2>Saved names.</h2></div></div><p class="kpn-help">Saved in this browser on this device. Clearing browser data removes them.</p><div id="kpn-saved-list"></div></div></section></div>
    </main>
    <?php
}

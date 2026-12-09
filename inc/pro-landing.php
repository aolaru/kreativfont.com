<?php /** Public introduction; checkout will be connected when the offer is ready. */ ?>
<main class="kpro">
  <div class="kpro-inner">
    <div class="kpro-top"><span>KREATIV FONT <b>PRO</b></span><span>MADE FOR PEOPLE WHO LOVE TYPE</span></div>
    <section class="kpro-hero" aria-labelledby="kpro-title">
      <div class="kpro-hero-copy"><p class="kpro-eyebrow">A LITTLE MORE ROOM TO CREATE</p><h1 id="kpro-title">Make more<br>with <em>type.</em></h1><p class="kpro-lead">Original fonts, thoughtful tools, and new creative possibilities. All yours for one simple payment.</p><div class="kpro-actions"><a class="kpro-button" href="#included">Explore what’s included <span aria-hidden="true">↗</span></a><span>€29 once · no subscription</span></div></div>
      <div class="kpro-specimen" aria-hidden="true"><div class="kpro-specimen-top"><span>TYPE / TOOLS / POSSIBILITY</span><span>01 — ∞</span></div><div class="kpro-letters">Aa<span>.</span></div><div class="kpro-specimen-bottom"><span>YOUR CREATIVE<br>TYPE TOOLKIT</span><span>✳</span></div></div>
    </section>
    <section class="kpro-benefits" id="included" aria-labelledby="kpro-benefits-title"><div class="kpro-heading"><div><p class="kpro-eyebrow">YOUR CREATIVE TOOLKIT</p><h2 id="kpro-benefits-title">More ways to make.</h2></div><p>From finding the right typeface to making something of your own.</p></div><div class="kpro-grid">
      <article><span class="kpro-number">01 / THE LIBRARY</span><div class="kpro-card-art kpro-art-type" aria-hidden="true">Ag<span>.</span></div><h3>Original fonts</h3><p>Explore the Kreativ font collection with live previews, character sets, language coverage and OpenType features.</p></article>
      <article><span class="kpro-number">02 / THE TOOLS</span><div class="kpro-card-art kpro-art-tools" aria-hidden="true"><span>Pair</span><span>Name</span><span>Create</span></div><h3>Pro typography tools</h3><p>Explore combinations, find the right name, and create expressive text with enhanced typography tools.</p></article>
      <article><span class="kpro-number">03 / THE POSSIBILITIES</span><div class="kpro-card-art kpro-art-create" aria-hidden="true">a <span>→</span> A<span>✦</span></div><h3>More to come</h3><p>Explore early font generator studies as Pro grows. Future fonts and products are included in your purchase.</p></article>
    </div></section>
    <section class="kpro-offer" aria-labelledby="kpro-offer-title"><div><p class="kpro-eyebrow">THE FOUNDING OFFER</p><h2 id="kpro-offer-title">Pay once.<br><em>Create more.</em></h2><p>Get Pro for a one-time payment, with future fonts and products included. No recurring subscription.</p></div><div class="kpro-price"><span>ONE-TIME PAYMENT</span><strong>€29</strong><span>PRO ACCESS · NO SUBSCRIPTION</span><button type="button" disabled>Checkout coming soon</button><small>Pro is being prepared for launch.</small></div></section>
    <div class="kpro-end"><span>TYPE · TOOLS · POSSIBILITY</span><?php if ( current_user_can( 'manage_options' ) ) : ?><a href="<?php echo esc_url( home_url( '/pro/workspace/' ) ); ?>">Open administrator workspace →</a><?php else : ?><a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>">Explore free tools →</a><?php endif; ?></div>
  </div>
</main>

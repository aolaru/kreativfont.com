<?php /** Public Pro introduction. */ ?>
<main class="kpro">
  <div class="kpro-inner">
    <section class="kpro-hero" aria-labelledby="kpro-title">
      <div>
        <p class="kpro-eyebrow">Kreativ Font Pro</p>
        <h1 id="kpro-title">More fonts. More tools. More possibilities.</h1>
        <p class="kpro-lead">Discover original fonts and practical typography tools for your creative projects. Pay once and enjoy Pro access without a subscription.</p>
        <div class="kpro-actions"><a class="kpro-button" href="#kpro-offer-title">Get Pro for €29 <span aria-hidden="true">→</span></a><a class="kpro-secondary-link" href="#included">See what’s included</a></div>
      </div>
      <div class="kpro-hero-card" aria-label="Pro offer summary"><span class="kpro-card-label">THE FOUNDING OFFER</span><strong>€29 <small>one time</small></strong><p>Original fonts, Pro tools, and future fonts and products included.</p><span class="kpro-pill">No subscription</span></div>
    </section>

    <section class="kpro-benefits" id="included" aria-labelledby="kpro-benefits-title">
      <div class="kpro-heading"><p class="kpro-eyebrow">What’s included</p><h2 id="kpro-benefits-title">A toolkit for better typography</h2><p>Everything you need to explore type and create with confidence.</p></div>
      <div class="kpro-grid">
        <article><span class="kpro-icon" aria-hidden="true">Aa</span><h3>Original font library</h3><p>Browse and download individual font families, including Andrei Pro. Preview characters, languages, and OpenType features.</p></article>
        <article><span class="kpro-icon" aria-hidden="true">✦</span><h3>Pro typography tools</h3><p>Create expressive text, explore font pairings, and find ideas with Fancy Text Pro, Font Pairing Pro, and Font Name Pro.</p></article>
        <article><span class="kpro-icon" aria-hidden="true">↗</span><h3>Future additions</h3><p>Future fonts and products are included. You can also explore our early font generator studies as they develop.</p></article>
      </div>
    </section>

    <section class="kpro-how" aria-labelledby="kpro-how-title">
      <div><p class="kpro-eyebrow">Simple from the start</p><h2 id="kpro-how-title">Your Pro access</h2><p>One purchase gives you access to your fonts and tools in one place.</p></div>
      <div class="kpro-details">
        <article><h3>Sign in after checkout</h3><p>Use the account associated with your checkout email to open your Pro workspace. Your order and receipt are available in your customer dashboard.</p></article>
        <article><h3>Use fonts in commercial projects</h3><p>The included license covers up to five named users. Where webfonts are supplied, use them on up to three domains with 100,000 combined monthly pageviews. See each package for full terms.</p></article>
        <p>Need help? <a href="<?php echo esc_url( home_url( '/blog/contact' ) ); ?>">Contact us</a>.</p>
      </div>
    </section>

    <section class="kpro-offer" aria-labelledby="kpro-offer-title">
      <div><p class="kpro-eyebrow">The founding offer</p><h2 id="kpro-offer-title">Get Kreativ Font Pro</h2><p>Original fonts, typography tools, and future fonts and products, all for one payment.</p></div>
      <div class="kpro-price"><strong>€29</strong><span>One-time payment · No subscription</span><a class="kpro-button" href="<?php echo esc_url( 'https://kreativfont.com/checkout-2?line_items%5B0%5D%5Bprice_id%5D=231694c7-31c0-4480-988d-46221b504e14&line_items%5B0%5D%5Bquantity%5D=1' ); ?>">Get Pro for €29 <span aria-hidden="true">→</span></a></div>
    </section>
    <div class="kpro-end"><?php if ( kreativ_pro_has_access() ) : ?><a href="<?php echo esc_url( home_url( '/pro/workspace/' ) ); ?>">Open Pro workspace →</a><?php else : ?><span>Already a Pro member?</span> <a href="<?php echo esc_url( wp_login_url( home_url( '/pro/workspace/' ) ) ); ?>">Sign in →</a><?php endif; ?></div>
  </div>
</main>

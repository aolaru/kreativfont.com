<?php
/** Public Pro introduction. */

$checkout_url = 'https://kreativfont.com/checkout-2?line_items%5B0%5D%5Bprice_id%5D=231694c7-31c0-4480-988d-46221b504e14&line_items%5B0%5D%5Bquantity%5D=1';
$workspace_url = home_url( '/pro/workspace/' );
?>
<div class="kpro-landing kreativ-page-shell">
    <section class="kpro-landing-hero" aria-labelledby="kpro-title">
        <div class="kpro-landing-intro">
            <h1 id="kpro-title">Kreativ Font <span>Pro</span></h1>
            <p>Original fonts for commercial projects, plus tools to pair fonts, name typefaces, and style text.</p>
            <a class="kpro-landing-link kpro-included-link" href="#included">See what’s included <span aria-hidden="true">↓</span></a>
        </div>

        <div class="kpro-landing-purchase">
            <h2 id="kpro-offer-title">Lifetime access</h2>
            <p class="kpro-landing-price"><strong>€29</strong><span>One-time payment</span></p>
            <p class="kpro-landing-offer-copy">Future fonts and products included. No subscription.</p>
            <a class="kpro-landing-button" href="<?php echo esc_url( $checkout_url ); ?>">
                Buy Now <span aria-hidden="true">→</span>
            </a>
            <p class="kpro-landing-member">
                <?php if ( kreativ_pro_has_access() ) : ?>
                    <a href="<?php echo esc_url( $workspace_url ); ?>">Open Pro workspace</a>
                <?php else : ?>
                    Already a member? <a href="<?php echo esc_url( wp_login_url( $workspace_url ) ); ?>">Sign in</a>
                <?php endif; ?>
            </p>
        </div>
    </section>

    <section class="kpro-landing-section" id="included" aria-labelledby="kpro-benefits-title">
        <h2 id="kpro-benefits-title">What’s included</h2>
        <div class="kpro-landing-grid">
            <article>
                <span class="kpro-landing-icon" aria-hidden="true">Aa</span>
                <h3>Original font library</h3>
                <p>Download individual families, including Andrei Pro. Preview character sets, supported languages, and OpenType features before downloading.</p>
            </article>
            <article>
                <span class="kpro-landing-icon" aria-hidden="true"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
                <h3>Pro typography tools</h3>
                <p>Style text with Fancy Text Pro, compare typefaces with Font Pairing Pro, and brainstorm names with Font Name Pro.</p>
            </article>
            <article>
                <span class="kpro-landing-icon" aria-hidden="true"><i class="fa-solid fa-sliders"></i></span>
                <h3>Font generator studies</h3>
                <p>Try early prototypes with weight and width controls, live previews, and downloadable test fonts.</p>
            </article>
        </div>
    </section>

    <section class="kpro-landing-section" aria-labelledby="kpro-details-title">
        <h2 id="kpro-details-title">Access and licensing</h2>
        <div class="kpro-landing-details">
            <details>
                <summary>How do I access Pro after checkout?</summary>
                <p>Sign in with the account associated with your checkout email and open the Pro workspace. Your order and receipt are available in your customer dashboard.</p>
            </details>
            <details>
                <summary>Can I use the fonts in commercial projects?</summary>
                <p>Yes. The included license covers up to five named users. Where webfonts are supplied, you can use them on up to three domains with 100,000 combined monthly pageviews. See each font package for the full terms.</p>
            </details>
        </div>
        <p class="kpro-landing-help">Need a hand? <a class="kpro-landing-link" href="<?php echo esc_url( home_url( '/blog/contact' ) ); ?>">Contact us</a>.</p>
    </section>
</div>

<?php
/** Public Pro offer. */

$checkout_url = 'https://kreativfont.com/checkout-2?line_items%5B0%5D%5Bprice_id%5D=231694c7-31c0-4480-988d-46221b504e14&line_items%5B0%5D%5Bquantity%5D=1';
$workspace_url = home_url( '/pro/workspace/' );
$has_pro = kreativ_pro_has_access();
$design_packs = array_filter( kreativ_pro_design_packs(), 'kreativ_pro_design_pack_ready' );
$design_pack_count = count( $design_packs );
// Count the families actually listed in the library, including the featured Andrei Pro.
$geometric_family = kreativ_original_family( 'kreativ-geometric-sans' );
$geometric_ready = $geometric_family && is_array( get_option( kreativ_original_key( 'kreativ-geometric-sans' ), false ) );
$pro_font_family_count = 1 + count( kreativ_original_catalog() ) - (int) ( $geometric_family && ! $geometric_ready );
$holiday_cover = 'kreativ-pro-holiday-greetings.webp';
$holiday_cover_attachment = 237207;
$has_holiday_cover = is_file( get_theme_file_path( '/assets/pro-landing/' . $holiday_cover ) ) || wp_get_attachment_url( $holiday_cover_attachment );

$tool_comparison = [
    [
        'Fancy Text',
        'Copy Unicode styles or download a styled PNG.',
        'Make PNG font specimens with original Kreativ fonts, ready-made layouts, and photo or texture backgrounds.',
    ],
    [
        'Font Pairing',
        'Find pairings, explore similar fonts, and compare typefaces.',
        'Pair fonts from the original library, style headlines and body text independently, and save pairings in your browser.',
    ],
    [
        'Font Name Generator',
        'Generate names, save favorites, and explore family variants.',
        'Build a shortlist from a starting word and a creative direction, then try names in a Fancy Text Pro specimen.',
    ],
    [
        'Font Identifier',
        'Upload a lettering image to find possible font matches.',
        'The same free tool is available to members.',
    ],
    [
        'Original Geometric Generator',
        'Pro membership required.',
        'Shape letterforms, adjust spacing, and download TTF and WOFF2 with a non-exclusive resale license.',
    ],
];

$example_image = static function ( $filename, $attachment_id, $alt, $featured = false, $width = 960, $height = 540 ) {
    $path = '/assets/pro-landing/' . $filename;
    $src = get_theme_file_uri( $path );
    // Allow a selective WordPress deployment before the bundled theme images are mirrored.
    if ( ! is_file( get_theme_file_path( $path ) ) ) {
        $attachment_url = wp_get_attachment_url( $attachment_id );
        if ( $attachment_url ) {
            $src = $attachment_url;
        }
    }
    ?>
    <img src="<?php echo esc_url( $src ); ?>" alt="<?php echo esc_attr( $alt ); ?>"
        width="<?php echo (int) $width; ?>" height="<?php echo (int) $height; ?>"
        <?php if ( $featured ) : ?>fetchpriority="high"<?php else : ?>loading="lazy"<?php endif; ?> decoding="async">
    <?php
};
?>
<div class="kpro-landing kreativ-page-shell">
    <section class="kpro-landing-hero" aria-labelledby="kpro-title">
        <span class="kpro-landing-snow" aria-hidden="true">❄</span>
        <div class="kpro-landing-intro">
            <div class="kpro-landing-brand">
                <span>Kreativ Font Pro</span>
                <span class="kpro-landing-holiday"><span aria-hidden="true">❄</span> Christmas offer</span>
            </div>
            <h1 id="kpro-title">Original fonts and creative tools. <span>Yours for life.</span></h1>
            <div class="kpro-landing-offer">
                <p class="kpro-landing-price"><strong>€29</strong><span>One-time payment</span></p>
                <p class="kpro-landing-regular-price">€39 after the Christmas offer</p>
            </div>
            <p class="kpro-landing-lead">Download original Kreativ Font Foundry typefaces for commercial projects and make your own type graphics.</p>
            <ul class="kpro-landing-inclusions" aria-label="Included in Pro" role="list">
                <li><strong><?php echo (int) $pro_font_family_count; ?></strong> original font families</li>
                <li><strong>3</strong> Pro tools</li>
                <li><strong><?php echo (int) $design_pack_count; ?></strong> design asset packs</li>
            </ul>
            <div class="kpro-landing-actions">
                <a class="kpro-landing-button" href="<?php echo esc_url( $checkout_url ); ?>">Get Pro for €29 <span aria-hidden="true">→</span></a>
                <a class="kpro-landing-link" href="#compare">Compare Free and Pro <span aria-hidden="true">↓</span></a>
            </div>
            <p class="kpro-landing-member">
                <?php if ( $has_pro ) : ?>
                    <a href="<?php echo esc_url( $workspace_url ); ?>">Open Pro workspace</a>
                <?php else : ?>
                    Already a member? <a href="<?php echo esc_url( wp_login_url( $workspace_url ) ); ?>">Sign in</a>
                <?php endif; ?>
            </p>
        </div>

        <figure class="kpro-landing-featured<?php echo $has_holiday_cover ? ' kpro-landing-featured--portrait' : ''; ?>">
            <?php if ( $has_holiday_cover ) : ?>
                <?php $example_image( $holiday_cover, $holiday_cover_attachment, 'Merry Christmas & Happy New Year! From the Kreativ Font team. Holiday ornaments on red wool.', true, 1080, 1440 ); ?>
                <figcaption>Andrei Pro Bold and Italic on Red Wool</figcaption>
            <?php else : ?>
                <?php $example_image( 'kreativ-pro-merry-and-bright.webp', 237167, 'Merry & Bright lettered in Andrei Pro Bold over a deep red wool texture', true, 1200, 675 ); ?>
                <figcaption>Andrei Pro on Red Wool, made in Fancy Text Pro</figcaption>
            <?php endif; ?>
        </figure>
    </section>

    <section class="kpro-landing-section" id="included" aria-labelledby="kpro-benefits-title">
        <h2 id="kpro-benefits-title">What’s included</h2>
        <div class="kpro-landing-grid">
            <article>
                <?php $example_image( 'kreativ-pro-font-families.webp', 237168, 'Letterform samples from Andrei Pro, Dumitra, and Monomine' ); ?>
                <div class="kpro-landing-card-content">
                    <h3><?php echo (int) $pro_font_family_count; ?> original font families</h3>
                    <p>Download individual families, including Andrei Pro<?php if ( $geometric_ready ) : ?> and Kreativ Geometric Sans<?php endif; ?>, for commercial projects. Preview characters, languages, and OpenType features before downloading. Fonts by other foundries featured on Kreativ Font are offered separately by their publishers.</p>
                </div>
            </article>
            <article>
                <?php $example_image( 'kreativ-pro-tool-examples.webp', 237169, 'A Winter notes headline and body pairing beside a three-name shortlist' ); ?>
                <div class="kpro-landing-card-content">
                    <h3>Three Pro typography tools</h3>
                    <ul>
                        <li><strong>Fancy Text Pro</strong> creates font specimens and text graphics you can export as PNGs.</li>
                        <li><strong>Font Pairing Pro</strong> previews headline and body fonts together in sample layouts.</li>
                        <li><strong>Font Name Pro</strong> generates ideas and saves a shortlist to try in a specimen.</li>
                    </ul>
                </div>
            </article>
            <article>
                <?php $example_image( 'kreativ-pro-photo-packs.webp', 237170, 'A foggy lakeshore from Noire Scapes and a textile close-up from Red Wool' ); ?>
                <div class="kpro-landing-card-content">
                    <h3>Downloadable design assets</h3>
                    <p><strong>Noire Scapes</strong> includes seven moody landscape JPGs. <strong>Red Wool</strong> includes seven textile PNGs. Download the packs or use a background from each pack in Fancy Text Pro.</p>
                    <?php if ( isset( $design_packs['old-brush-strokes'] ) ) : ?>
                        <p><strong>Old Brush Strokes</strong> includes four vintage paint textures and an editable poster in Fancy Text Pro.</p>
                    <?php endif; ?>
                </div>
            </article>
        </div>
    </section>

    <section class="kpro-landing-section" id="compare" aria-labelledby="kpro-compare-title">
        <h2 id="kpro-compare-title">Free vs. Pro tools</h2>
        <table class="kpro-landing-compare" role="table" aria-labelledby="kpro-compare-title">
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader">Tool</th>
                    <th scope="col" role="columnheader">Free</th>
                    <th scope="col" role="columnheader">Pro</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                <?php foreach ( $tool_comparison as [ $tool, $free, $pro ] ) : ?>
                    <tr role="row">
                        <th scope="row" role="rowheader"><?php echo esc_html( $tool ); ?></th>
                        <td role="cell"><span class="kpro-compare-label" aria-hidden="true">Free</span><?php echo esc_html( $free ); ?></td>
                        <td role="cell"><span class="kpro-compare-label" aria-hidden="true">Pro</span><?php echo esc_html( $pro ); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="kpro-landing-actions kpro-landing-help">
            <a class="kpro-landing-button" href="<?php echo esc_url( $checkout_url ); ?>">Get Pro for €29 <span aria-hidden="true">→</span></a>
            <a class="kpro-landing-link" href="<?php echo esc_url( home_url( '/tools' ) ); ?>">Browse the free tools <span aria-hidden="true">→</span></a>
        </div>
    </section>

    <section class="kpro-landing-section" aria-labelledby="kpro-access-title">
        <h2 id="kpro-access-title">How to get access</h2>
        <ol class="kpro-landing-steps">
            <li><strong>Buy Pro</strong><span>Pay once for lifetime access.</span></li>
            <li><strong>Sign in</strong><span>Use the account associated with your checkout email.</span></li>
            <li><strong>Open your workspace</strong><span>Download fonts and photos, or start with a Pro tool.</span></li>
        </ol>
        <p class="kpro-landing-help">Your order and receipt are available in the <a class="kpro-landing-link" href="<?php echo esc_url( home_url( '/customer-dashboard' ) ); ?>">customer dashboard</a>.</p>
    </section>

    <figure class="kpro-landing-section kpro-landing-founder">
        <blockquote>
            <p>I designed the original fonts in Pro and built these tools to help you use them in your own projects, from finding a pairing to making a specimen.</p>
        </blockquote>
        <figcaption><strong>Andrei Olaru</strong><span>Founder, Kreativ Font</span></figcaption>
    </figure>

    <section class="kpro-landing-section kpro-landing-faq" aria-labelledby="kpro-details-title">
        <h2 id="kpro-details-title">Questions about Pro</h2>
        <div class="kpro-landing-details">
            <details>
                <summary>Can I use the fonts in commercial projects?</summary>
                <p>Yes. The font license covers up to five named users. Where webfonts are supplied, you can use them on up to three domains with 100,000 combined monthly pageviews. Each download includes the full terms.</p>
            </details>
            <details>
                <summary>Are future releases included?</summary>
                <p>Yes. Your one-time purchase includes future fonts and Pro products as they’re released.</p>
            </details>
            <details>
                <summary>Can I try the font generator?</summary>
                <p>Yes. Pro members can use the Original Geometric Generator to shape a display font and download TTF and WOFF2 with a non-exclusive resale license.</p>
            </details>
        </div>
        <p class="kpro-landing-help">Need a hand? <a class="kpro-landing-link" href="<?php echo esc_url( home_url( '/blog/contact' ) ); ?>">Contact us</a>.</p>
    </section>

    <div class="kpro-landing-section kpro-landing-checkout">
        <span class="kpro-landing-checkout-snow" aria-hidden="true">❄</span>
        <p><strong>Lifetime access to Kreativ Font Pro</strong><span>€29 one-time payment · €39 after the Christmas offer</span></p>
        <a class="kpro-landing-button" href="<?php echo esc_url( $checkout_url ); ?>">Get Pro for €29 <span aria-hidden="true">→</span></a>
    </div>
</div>

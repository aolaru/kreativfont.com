<?php

$kreativ_includes = array(
    '/inc/setup.php',
    '/inc/assets.php',
    '/inc/cleanup.php',
    '/inc/login.php',
    '/inc/admin.php',
    '/inc/font-generator.php',
    '/inc/pro-workspace.php',
    '/inc/pro-library.php',
    '/inc/shortcodes.php',
    '/inc/template-helpers.php',
    '/inc/tools.php',
    '/inc/font-taxonomy.php',
    '/inc/search.php',
    '/inc/collections.php',
    '/inc/seo.php',
);

foreach ( $kreativ_includes as $kreativ_include ) {
    $kreativ_include_path = get_template_directory() . $kreativ_include;

    if ( file_exists( $kreativ_include_path ) ) {
        require_once $kreativ_include_path;
    }
}

/** Remove the legacy AdSense unit embedded in older post content. */
function kreativ_remove_legacy_ad_unit( $content ) {
    $pattern = '~<div\s+style=["\']margin:\s*48px\s+0;?["\']\s*>\s*'
        . '<script\s+async\s+src=["\']https://pagead2\.googlesyndication\.com/pagead/js/adsbygoogle\.js\?client=ca-pub-4706844277814411["\']\s+crossorigin=["\']anonymous["\']\s*></script>\s*(?:<br\s*/?>\s*)?'
        . '<ins\s+class=["\']adsbygoogle["\']\s+style=["\']display:block["\']\s+data-ad-client=["\']ca-pub-4706844277814411["\']\s+data-ad-slot=["\']7153366474["\']\s+data-ad-format=["\']auto["\']\s+data-full-width-responsive=["\']true["\']\s*></ins>\s*(?:<br\s*/?>\s*)?'
        . '<script>\s*\(adsbygoogle\s*=\s*window\.adsbygoogle\s*\|\|\s*\[\]\)\.push\(\{\}\);\s*</script>\s*</div>~i';
    $cleaned = preg_replace( $pattern, '', $content );
    if ( null === $cleaned ) {
        return $content;
    }
    $cleaned = preg_replace( '~<style>\s*div:has\(>\s*ins\.adsbygoogle\[data-ad-slot=["\']7153366474["\']\]\[data-ad-status=["\']unfilled["\']\]\)\s*\{\s*display:\s*none\s*!important;?\s*\}\s*</style>~i', '', $cleaned );
    return null === $cleaned ? $content : $cleaned;
}
add_filter( 'the_content', 'kreativ_remove_legacy_ad_unit', 1 );

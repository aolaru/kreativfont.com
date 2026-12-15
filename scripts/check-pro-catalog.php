<?php

// Compare the release with the source currently served by the production theme.
// Treat the downloaded PHP as text. Never execute it on the runner.
function pro_catalog_file( string $theme, string $file ): string {
    $path = rtrim( $theme, '/' ) . '/inc/' . $file;
    if ( ! is_readable( $path ) || false === ( $text = file_get_contents( $path ) ) ) {
        throw new RuntimeException( "Cannot read {$path}." );
    }
    return $text;
}

function pro_catalog_font_families( string $theme ): array {
    $catalog = json_decode( pro_catalog_file( $theme, 'original-font-catalog.json' ), true, 512, JSON_THROW_ON_ERROR );
    if ( ! is_array( $catalog ) || ! array_is_list( $catalog ) || ! $catalog ) {
        throw new RuntimeException( 'The original font catalog must be a nonempty list.' );
    }
    $families = array();
    foreach ( $catalog as $family ) {
        $slug = $family['slug'] ?? '';
        $styles = $family['styles'] ?? array();
        if ( ! is_string( $slug ) || ! preg_match( '/^[a-z0-9-]+$/D', $slug ) || isset( $families[ $slug ] ) || ! is_array( $styles ) || ! $styles ) {
            throw new RuntimeException( 'Invalid or duplicate original font family.' );
        }
        $families[ $slug ] = array();
        foreach ( $styles as $style ) {
            $id = $style['id'] ?? '';
            if ( ! is_string( $id ) || ! preg_match( '/^[a-z0-9-]+$/D', $id ) || isset( $families[ $slug ][ $id ] ) ) {
                throw new RuntimeException( "Invalid or duplicate style for {$slug}." );
            }
            $families[ $slug ][ $id ] = true;
        }
    }
    return $families;
}

function pro_catalog_pinned_archive( string $text, string $pattern, string $label ): string {
    if ( 1 !== preg_match_all( $pattern, $text, $matches ) ) {
        throw new RuntimeException( "Cannot identify the private archive for {$label}." );
    }
    return $matches[1][0];
}

function pro_catalog_andrei_archive( string $theme ): string {
    $source = pro_catalog_file( $theme, 'pro-library.php' );
    if ( ! preg_match( '~^function kreativ_pro_library_bytes\(\)\s*\{(.*?)^\}~ms', $source, $archive ) ) {
        throw new RuntimeException( 'Cannot find the Andrei Pro archive loader.' );
    }
    return pro_catalog_pinned_archive(
        $archive[1],
        "~get_option\(\s*'([a-z0-9_]+)'~",
        'Andrei Pro'
    ) . ':' . pro_catalog_pinned_archive(
        $archive[1],
        "~hash_equals\(\s*'([0-9a-f]{64})'~",
        'Andrei Pro checksum'
    );
}

function pro_catalog_design_packs( string $theme ): array {
    $source = pro_catalog_file( $theme, 'pro-workspace.php' );
    if ( ! preg_match( '~^function kreativ_pro_design_packs\(\)\s*\{\s*return array\((.*?)^    \);\s*^\}~ms', $source, $registry ) ) {
        throw new RuntimeException( 'Cannot find the design asset registry.' );
    }

    $packs = array();
    preg_match_all( "~^        '([a-z0-9-]+)'\s*=>\s*array\((.*?)^        \),~ms", $registry[1], $entries, PREG_SET_ORDER );
    foreach ( $entries as $entry ) {
        [ , $slug, $pack ] = $entry;
        if ( isset( $packs[ $slug ] ) ) {
            throw new RuntimeException( "Duplicate design asset pack {$slug}." );
        }
        foreach ( array( 'download', 'preview' ) as $resource ) {
            $packs[ $slug ][ $resource ] = pro_catalog_pinned_archive(
                $pack,
                "~'{$resource}'\s*=>\s*array\(\s*'bytes'\s*=>\s*([1-9][0-9]*\s*,\s*'sha'\s*=>\s*'[0-9a-f]{64}')\s*\)~",
                "{$slug} {$resource}"
            );
            $packs[ $slug ][ $resource ] = preg_replace( '/\s+/', '', $packs[ $slug ][ $resource ] );
        }
    }
    if ( ! $packs || '' !== trim( str_replace( array_column( $entries, 0 ), '', $registry[1] ) ) ) {
        throw new RuntimeException( 'Cannot read every entry in the design asset registry.' );
    }
    return $packs;
}

if ( realpath( $argv[0] ?? '' ) !== __FILE__ ) {
    return;
}

try {
    if ( 3 === $argc && '--inventory' === $argv[1] ) {
        echo json_encode( array(
            'fonts' => pro_catalog_font_families( $argv[2] ),
            'packs' => array_keys( pro_catalog_design_packs( $argv[2] ) ),
        ), JSON_THROW_ON_ERROR ) . "\n";
        exit;
    }
    if ( 3 !== $argc ) {
        throw new RuntimeException( 'Usage: php scripts/check-pro-catalog.php LIVE_THEME_DIRECTORY RELEASE_THEME_DIRECTORY' );
    }
    [ , $live, $release ] = $argv;
    $live_fonts = pro_catalog_font_families( $live );
    $release_fonts = pro_catalog_font_families( $release );
    $live_packs = pro_catalog_design_packs( $live );
    $release_packs = pro_catalog_design_packs( $release );
    $issues = array();
    if ( pro_catalog_andrei_archive( $live ) !== pro_catalog_andrei_archive( $release ) ) {
        $issues[] = 'Andrei Pro points to a different private archive.';
    }
    foreach ( $live_fonts as $slug => $styles ) {
        if ( ! isset( $release_fonts[ $slug ] ) ) {
            $issues[] = "Missing Pro font family: {$slug}.";
        } elseif ( $removed_styles = array_diff_key( $styles, $release_fonts[ $slug ] ) ) {
            $issues[] = "Missing styles for {$slug}: " . implode( ', ', array_keys( $removed_styles ) ) . '.';
        }
    }
    foreach ( $live_packs as $slug => $resources ) {
        if ( ! isset( $release_packs[ $slug ] ) ) {
            $issues[] = "Missing Pro design asset pack: {$slug}.";
        } elseif ( $resources !== $release_packs[ $slug ] ) {
            $issues[] = "Design asset pack points to different private files: {$slug}.";
        }
    }
    if ( $issues ) {
        throw new RuntimeException( implode( "\n", $issues ) );
    }
    printf( "Pro catalog check passed. The release preserves %d font families and %d design asset packs from production.\n", 1 + count( $live_fonts ), count( $live_packs ) );
} catch ( RuntimeException | JsonException $error ) {
    fwrite( STDERR, 'Pro catalog check blocked deployment. ' . $error->getMessage() . "\n" );
    exit( 1 );
}

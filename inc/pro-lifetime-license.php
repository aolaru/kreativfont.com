<?php
/** Add the lifetime license to a private, already-verified release archive. */
function kreativ_pro_lifetime_package( $bytes, $andrei = false, $family_slug = '' ) {
    if ( ! class_exists( 'ZipArchive' ) ) { return false; }
    $root = realpath( isset( $_SERVER['DOCUMENT_ROOT'] ) ? $_SERVER['DOCUMENT_ROOT'] : '' );
    $temp_dir = realpath( sys_get_temp_dir() );
    if ( ! $root || ! $temp_dir || '/' === $root || $root === $temp_dir || 0 === strpos( $temp_dir . '/', rtrim( $root, '/' ) . '/' ) ) { return false; }
    $base = get_template_directory();
    $license = file_get_contents( $base . '/licenses/kreativ-font-pro-lifetime.txt' );
    $pdf = file_get_contents( $base . '/assets/pro-license/license.pdf' );
    $manual = $andrei ? file_get_contents( $base . '/assets/pro-license/andrei-manual.pdf' ) : '';
    if ( false === $license || false === $pdf || ( $andrei && false === $manual ) ) { return false; }
    $path = tempnam( $temp_dir, 'kfl-' );
    if ( ! $path ) { return false; }
    $zip = new ZipArchive();
    $opened = false;
    try {
        if ( false === file_put_contents( $path, $bytes ) || true !== $zip->open( $path ) ) { return false; }
        $opened = true;
        if ( $andrei ) {
            $prefix = 'Andrei-Pro-2.0/';
            $readme = $zip->getFromName( $prefix . 'README.txt' );
            $start = is_string( $readme ) ? strpos( $readme, 'AFTER MEMBERSHIP ENDS' ) : false;
            $end = false !== $start ? strpos( $readme, 'INSTALLATION', $start ) : false;
            if ( false === $start || false === $end ) { return false; }
            $replacement = "LIFETIME PRO ACCESS\nYour one-time Pro purchase includes ongoing access to downloads, re-downloads,\nfuture fonts and products. Keep your purchase record and backups. See LICENSE.txt\nor LICENSE.pdf for the full terms. Earlier licenses continue to cover their original use.\n\n";
            $readme = substr( $readme, 0, $start ) . $replacement . substr( $readme, $end );
            $readme = str_replace( 'Exclusive download for active Kreativ Font Pro members.', 'Exclusive download for Kreativ Font Pro lifetime buyers.', $readme );
            foreach ( array( 'LICENSE.txt' => $license, 'LICENSE.pdf' => $pdf, 'MANUAL.pdf' => $manual, 'README.txt' => $readme ) as $name => $contents ) {
                if ( ! $zip->addFromString( $prefix . $name, $contents ) ) { return false; }
            }
            // Close and reopen so checksums reflect the replaced files, not their old entries.
            if ( ! $zip->close() ) { $opened = false; return false; }
            $opened = false;
            if ( true !== $zip->open( $path ) ) { return false; }
            $opened = true;
            $sums = array();
            for ( $i = 0; $i < $zip->numFiles; $i++ ) {
                $name = $zip->getNameIndex( $i );
                if ( 0 !== strpos( $name, $prefix ) || '/' === substr( $name, -1 ) || $prefix . 'SHA256SUMS.txt' === $name ) { continue; }
                $contents = $zip->getFromIndex( $i );
                if ( false === $contents ) { return false; }
                $sums[ substr( $name, strlen( $prefix ) ) ] = hash( 'sha256', $contents );
            }
            ksort( $sums );
            $manifest = '';
            foreach ( $sums as $name => $hash ) { $manifest .= $hash . '  ' . $name . "\n"; }
            if ( ! $zip->addFromString( $prefix . 'SHA256SUMS.txt', $manifest ) ) { return false; }
        } else {
            $notice = "KREATIV FONT PRO LIFETIME EDITION\nFor fonts obtained through Pro, see KREATIV-FONT-PRO-LICENSE.txt or .pdf. These terms supersede conflicting legacy package notices for this Pro copy; earlier licenses remain valid for earlier downloads.\n\n";
            for ( $i = 0; $i < $zip->numFiles; $i++ ) {
                $name = $zip->getNameIndex( $i );
                if ( 'readme_first.txt' === strtolower( basename( $name ) ) ) {
                    $readme = $zip->getFromIndex( $i );
                    if ( false === $readme || ! $zip->addFromString( $name, $notice . $readme ) ) { return false; }
                }
            }
            if ( 'andrei-lite-2-0' === $family_slug ) {
                $readme = $zip->getFromName( 'README.txt' );
                $old = 'Free commercial static-design use for one user on up to two devices. Upgrade to Pro for the complete family; no live webfont rights are included.';
                if ( ! is_string( $readme ) || false === strpos( $readme, $old ) ) { return false; }
                $readme = str_replace( $old, 'This Pro edition is licensed under the included lifetime Pro license. The Lite package contains desktop fonts only; no webfont files are supplied.', $readme );
                foreach ( array( 'README.txt' => $readme, 'LICENSE.txt' => $license, 'LICENSE.pdf' => $pdf ) as $name => $contents ) {
                    if ( ! $zip->addFromString( $name, $contents ) ) { return false; }
                }
            }
            if ( ! $zip->addFromString( 'KREATIV-FONT-PRO-LICENSE.txt', $license ) || ! $zip->addFromString( 'KREATIV-FONT-PRO-LICENSE.pdf', $pdf ) ) { return false; }
            if ( 'andrei-lite-2-0' === $family_slug ) {
                if ( ! $zip->close() ) { $opened = false; return false; }
                $opened = false;
                if ( true !== $zip->open( $path ) ) { return false; }
                $opened = true;
                $sums = array();
                for ( $i = 0; $i < $zip->numFiles; $i++ ) {
                    $name = $zip->getNameIndex( $i );
                    if ( '/' === substr( $name, -1 ) || 'SHA256SUMS.txt' === $name ) { continue; }
                    $contents = $zip->getFromIndex( $i );
                    if ( false === $contents ) { return false; }
                    $sums[ $name ] = hash( 'sha256', $contents );
                }
                ksort( $sums );
                $manifest = '';
                foreach ( $sums as $name => $hash ) { $manifest .= $hash . '  ' . $name . "\n"; }
                if ( ! $zip->addFromString( 'SHA256SUMS.txt', $manifest ) ) { return false; }
            }
        }
        if ( ! $zip->close() ) { $opened = false; return false; }
        $opened = false;
        return file_get_contents( $path );
    } finally {
        if ( $opened ) { $zip->close(); }
        unlink( $path );
    }
}

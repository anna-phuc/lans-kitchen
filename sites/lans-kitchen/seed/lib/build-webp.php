<?php
/**
 * Build the optimized WebP images of the AFTER state with GD (PLAN T15, spec step C4). Plain PHP CLI, no WordPress.
 *
 *   php seed/lib/build-webp.php <seed dir> <design assets dir>
 *
 * For every row of seed/data/images-after.tsv: source = seed/originals/<name>.jpg (heavy BEFORE original) or,
 * when there is none, design/assets/<name>.jpg. Two files are written to seed/images/:
 *   <name>-1600.webp  long side ≤ 1600 px (never upscaled), ≤ 150 KB
 *   <name>-800.webp   long side ≤ 800 px, ≤ 60 KB
 * The quality is searched from high to low until the file fits its budget. Existing files are kept (idempotent);
 * sources are only read, never changed or deleted.
 *
 * @package lk
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}
if ( ! function_exists( 'imagewebp' ) ) {
	fwrite( STDERR, "GD without WebP support\n" );
	exit( 1 );
}

$lk_seed   = rtrim( (string) ( $argv[1] ?? '' ), '/' );
$lk_assets = rtrim( (string) ( $argv[2] ?? '' ), '/' );
if ( '' === $lk_seed || '' === $lk_assets || ! is_dir( $lk_seed ) || ! is_dir( $lk_assets ) ) {
	fwrite( STDERR, "Usage: php build-webp.php <seed dir> <design assets dir>\n" );
	exit( 1 );
}
$lk_out = $lk_seed . '/images';
if ( ! is_dir( $lk_out ) && ! mkdir( $lk_out, 0755, true ) ) {
	fwrite( STDERR, "Cannot create seed/images\n" );
	exit( 1 );
}

$lk_budget = array(
	1600 => 150 * 1024,
	800  => 60 * 1024,
);

/**
 * Load a JPEG (sources are already upright, no EXIF rotation needed).
 *
 * @param string $file Path.
 * @return GdImage|false
 */
function lk_webp_load( $file ) {
	$img = @imagecreatefromjpeg( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Checked below.
	return $img instanceof GdImage ? $img : false;
}

/**
 * Resize so the long side is at most $max (no upscaling).
 *
 * @param GdImage $src Source.
 * @param int     $max Long side.
 * @return GdImage
 */
function lk_webp_resize( $src, $max ) {
	$w     = imagesx( $src );
	$h     = imagesy( $src );
	$scale = min( 1, $max / max( $w, $h ) );
	$nw    = (int) round( $w * $scale );
	$nh    = (int) round( $h * $scale );
	$dst   = imagecreatetruecolor( $nw, $nh );
	imagecopyresampled( $dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h );
	return $dst;
}

/**
 * Encode to WebP at the highest quality that fits the byte budget.
 *
 * @param GdImage $img    Image.
 * @param int     $budget Max bytes.
 * @return array{data:string,quality:int}
 */
function lk_webp_encode( $img, $budget ) {
	$best = null;
	foreach ( array( 82, 78, 74, 70, 66, 62, 58, 54, 50, 46, 42, 38, 34, 30 ) as $q ) {
		ob_start();
		imagewebp( $img, null, $q );
		$data = (string) ob_get_clean();
		$best = array(
			'data'    => $data,
			'quality' => $q,
		);
		if ( strlen( $data ) <= $budget ) {
			break;
		}
	}
	return $best;
}

$lk_rows  = file( $lk_seed . '/data/images-after.tsv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
$lk_built = 0;
$lk_fail  = 0;
foreach ( $lk_rows as $lk_line ) {
	if ( '#' === $lk_line[0] ) {
		continue;
	}
	$lk_name = explode( "\t", $lk_line )[0];
	$lk_src  = is_readable( "$lk_seed/originals/$lk_name.jpg" ) ? "$lk_seed/originals/$lk_name.jpg" : "$lk_assets/$lk_name.jpg";
	$lk_img  = null;
	foreach ( $lk_budget as $lk_size => $lk_max_bytes ) {
		$lk_file = "$lk_out/$lk_name-$lk_size.webp";
		if ( is_file( $lk_file ) && filesize( $lk_file ) <= $lk_max_bytes ) {
			continue;
		}
		if ( null === $lk_img ) {
			$lk_img = lk_webp_load( $lk_src );
			if ( ! $lk_img ) {
				fwrite( STDERR, "✗ cannot read source of $lk_name\n" );
				++$lk_fail;
				continue 2;
			}
		}
		$lk_small = lk_webp_resize( $lk_img, $lk_size );
		$lk_enc   = lk_webp_encode( $lk_small, $lk_max_bytes );
		file_put_contents( $lk_file, $lk_enc['data'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		printf(
			"• %s-%d.webp %dx%d q%d %d B (from %s, %d B)\n",
			$lk_name,
			$lk_size,
			imagesx( $lk_small ),
			imagesy( $lk_small ),
			$lk_enc['quality'],
			strlen( $lk_enc['data'] ),
			basename( dirname( $lk_src ) ) . '/' . basename( $lk_src ),
			filesize( $lk_src )
		);
		if ( strlen( $lk_enc['data'] ) > $lk_max_bytes ) {
			fwrite( STDERR, "✗ $lk_name-$lk_size.webp is over budget\n" );
			++$lk_fail;
		}
		++$lk_built;
	}
}
printf( "%s WebP build: %d written, %d problems\n", $lk_fail ? '✗' : '✓', $lk_built, $lk_fail );
exit( $lk_fail ? 1 : 0 );

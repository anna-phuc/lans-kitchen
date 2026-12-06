<?php
/**
 * Build a heavy "camera original" JPEG (3–4 MiB) for the BEFORE state of Lan's Kitchen.
 *
 * Plain PHP CLI script (GD), not loaded by WordPress.
 * Usage:
 *   php gen-heavy-image.php <out.jpg> [--from=<source.jpg>] [--long=5000] [--min=<bytes>] [--max=<bytes>] [--seed=<int>]
 *
 * With --from the source photo is upscaled so its long side is --long pixels (an unoptimised upload straight
 * from a camera or phone). Without --from a warm gradient is drawn instead. A fine grain layer is blended in and
 * the JPEG quality is searched so the file size lands between --min and --max. Defaults keep the size inside
 * `find -size +3M -size -5M` (find rounds up to whole MiB, so the effective window is 3 MiB < size <= 4 MiB).
 *
 * @package lk
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$args = array(
	'out'  => '',
	'from' => '',
	'long' => 5000,
	'min'  => 3300000,
	'max'  => 4150000,
	'seed' => 7,
);
foreach ( array_slice( $argv, 1 ) as $arg ) {
	if ( preg_match( '/^--([a-z]+)=(.*)$/', $arg, $m ) && array_key_exists( $m[1], $args ) ) {
		$args[ $m[1] ] = $m[2];
	} elseif ( '' === $args['out'] ) {
		$args['out'] = $arg;
	}
}
if ( '' === $args['out'] ) {
	fwrite( STDERR, "Usage: php gen-heavy-image.php <out.jpg> [--from=src.jpg] [--long=5000]\n" );
	exit( 1 );
}
$long_side = max( 1000, (int) $args['long'] );
$min_bytes = (int) $args['min'];
$max_bytes = (int) $args['max'];
mt_srand( (int) $args['seed'] );

/**
 * Base picture: upscaled source photo or a warm gradient.
 *
 * @param string $from      Source JPEG path or empty string.
 * @param int    $long_side Long side in pixels.
 * @return GdImage
 */
function lk_heavy_base( $from, $long_side ) {
	if ( '' !== $from && is_readable( $from ) ) {
		$src = imagecreatefromjpeg( $from );
		$sw  = imagesx( $src );
		$sh  = imagesy( $src );
		$k   = $long_side / max( $sw, $sh );
		$w   = (int) round( $sw * $k );
		$h   = (int) round( $sh * $k );
		$img = imagecreatetruecolor( $w, $h );
		imagecopyresampled( $img, $src, 0, 0, 0, 0, $w, $h, $sw, $sh );
		imagedestroy( $src );
		return $img;
	}
	$w   = $long_side;
	$h   = (int) round( $long_side * 2 / 3 );
	$img = imagecreatetruecolor( $w, $h );
	for ( $y = 0; $y < $h; $y++ ) {
		$t = $y / $h;
		$c = imagecolorallocate( $img, (int) ( 192 - 80 * $t ), (int) ( 96 - 40 * $t ), (int) ( 40 + 20 * $t ) );
		imageline( $img, 0, $y, $w, $y, $c );
	}
	return $img;
}

/**
 * Blend a random grain tile over the whole picture (like sensor noise on an unedited photo).
 *
 * @param GdImage $img     Picture.
 * @param int     $percent Blend strength 0–100.
 */
function lk_heavy_grain( $img, $percent ) {
	$tile_size = 384;
	$tile      = imagecreatetruecolor( $tile_size, $tile_size );
	for ( $y = 0; $y < $tile_size; $y++ ) {
		for ( $x = 0; $x < $tile_size; $x++ ) {
			$v = mt_rand( 0, 255 );
			imagesetpixel( $tile, $x, $y, ( $v << 16 ) | ( mt_rand( 0, 255 ) << 8 ) | mt_rand( 0, 255 ) );
		}
	}
	$w = imagesx( $img );
	$h = imagesy( $img );
	for ( $y = 0; $y < $h; $y += $tile_size ) {
		for ( $x = 0; $x < $w; $x += $tile_size ) {
			imagecopymerge( $img, $tile, $x, $y, 0, 0, $tile_size, $tile_size, $percent );
		}
	}
	imagedestroy( $tile );
}

/**
 * Encode to JPEG in memory.
 *
 * @param GdImage $img     Picture.
 * @param int     $quality JPEG quality.
 * @return string
 */
function lk_heavy_encode( $img, $quality ) {
	ob_start();
	imagejpeg( $img, null, $quality );
	return (string) ob_get_clean();
}

$found = '';
for ( $grain = 4; $grain <= 40 && '' === $found; $grain += 6 ) {
	$img = lk_heavy_base( $args['from'], $long_side );
	lk_heavy_grain( $img, $grain );
	$too_small = false;
	for ( $q = 100; $q >= 60; $q -= 3 ) {
		$jpg  = lk_heavy_encode( $img, $q );
		$size = strlen( $jpg );
		if ( $size >= $min_bytes && $size <= $max_bytes ) {
			$found = $jpg;
			printf( "%s: %dx%d, grain %d%%, quality %d, %.2f MiB\n", basename( $args['out'] ), imagesx( $img ), imagesy( $img ), $grain, $q, $size / 1048576 );
			break;
		}
		if ( $size < $min_bytes ) {
			$too_small = true;
			break;
		}
	}
	imagedestroy( $img );
	if ( ! $too_small && '' === $found ) {
		break;
	}
}

if ( '' === $found ) {
	fwrite( STDERR, 'Could not reach the target size for ' . $args['out'] . "\n" );
	exit( 2 );
}
file_put_contents( $args['out'], $found );

<?php
/**
 * Static acceptance checks for the Fashion Store custom trees.
 *
 * This does not boot WordPress, place an order, or build a release zip.
 * Run from the repository root: php tools/qa/static-gate.php
 *
 * @package FashionStoreQA
 */

if ( 'cli' !== php_sapi_name() ) {
	exit;
}

$root = dirname( __DIR__, 2 );
$failures = 0;

/**
 * @param bool   $ok      Result.
 * @param string $message Label.
 * @return void
 */
function qa_check( $ok, $message ) {
	global $failures;
	if ( $ok ) {
		echo "OK  {$message}\n";
		return;
	}
	$failures++;
	fwrite( STDERR, "FAIL {$message}\n" );
}

/**
 * @param string $hex #rgb or #rrggbb.
 * @return array{0:float,1:float,2:float}|null
 */
function qa_hex_rgb( $hex ) {
	$hex = strtolower( trim( $hex ) );
	if ( ! preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $hex, $match ) ) {
		return null;
	}
	$digits = $match[1];
	if ( 3 === strlen( $digits ) ) {
		$digits = $digits[0] . $digits[0] . $digits[1] . $digits[1] . $digits[2] . $digits[2];
	}
	return array(
		hexdec( substr( $digits, 0, 2 ) ) / 255,
		hexdec( substr( $digits, 2, 2 ) ) / 255,
		hexdec( substr( $digits, 4, 2 ) ) / 255,
	);
}

/**
 * @param float $channel sRGB channel.
 * @return float
 */
function qa_linearize( $channel ) {
	if ( $channel <= 0.04045 ) {
		return $channel / 12.92;
	}
	return pow( ( $channel + 0.055 ) / 1.055, 2.4 );
}

/**
 * @param string $hex Colour.
 * @return float|null
 */
function qa_luminance( $hex ) {
	$rgb = qa_hex_rgb( $hex );
	if ( null === $rgb ) {
		return null;
	}
	return ( 0.2126 * qa_linearize( $rgb[0] ) ) + ( 0.7152 * qa_linearize( $rgb[1] ) ) + ( 0.0722 * qa_linearize( $rgb[2] ) );
}

/**
 * WCAG contrast ratio.
 *
 * @param string $foreground Foreground hex.
 * @param string $background Background hex.
 * @return float|null
 */
function qa_contrast( $foreground, $background ) {
	$front = qa_luminance( $foreground );
	$back  = qa_luminance( $background );
	if ( null === $front || null === $back ) {
		return null;
	}
	$lighter = max( $front, $back );
	$darker  = min( $front, $back );
	return ( $lighter + 0.05 ) / ( $darker + 0.05 );
}

/**
 * @param string $dir Absolute directory.
 * @return array<int, SplFileInfo>
 */
function qa_files( $dir ) {
	if ( ! is_dir( $dir ) ) {
		return array();
	}
	$files = array();
	$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $iterator as $file ) {
		if ( $file->isFile() ) {
			$files[] = $file;
		}
	}
	return $files;
}

echo 'PHP ' . PHP_VERSION . PHP_EOL;
echo 'Root ' . $root . PHP_EOL;

$deploy = array(
	$root . '/wp-content/themes/astra-child',
	$root . '/wp-content/plugins/fs-checkout',
	$root . '/wp-content/plugins/fashion-store-catalogue',
	$root . '/wp-content/plugins/fs-operations',
);

$banned = array(
	'exec(',
	'shell_exec(',
	'passthru(',
	'proc_open(',
	'system(',
	'set_time_limit(',
	'sleep(',
	'create_function(',
	'each(',
	'utf8_encode(',
	'utf8_decode(',
	'eval(',
);
$secret_needles = array(
	'BEGIN PRIVATE KEY',
	'BEGIN RSA PRIVATE KEY',
	'AWS_SECRET',
	'AKIA',
);
$removed_php = array( 'create_function(', 'each(', 'utf8_encode(', 'utf8_decode(', 'mysql_query(' );

foreach ( $deploy as $dir ) {
	qa_check( is_dir( $dir ), 'deploy tree exists ' . $dir );
	foreach ( qa_files( $dir ) as $file ) {
		$relative = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) + 1 ) );
		$size     = $file->getSize();
		$ext      = strtolower( $file->getExtension() );
		if ( in_array( $ext, array( 'php', 'html', 'htm', 'js' ), true ) ) {
			qa_check( $size < 1048576, $relative . ' under 1 MB (' . $size . ' bytes)' );
		} elseif ( '.htaccess' === $file->getFilename() ) {
			qa_check( $size < 10240, $relative . ' under 10 KB' );
		} else {
			qa_check( $size < 10485760, $relative . ' under 10 MB (' . $size . ' bytes)' );
		}

		if ( 'php' !== $ext ) {
			continue;
		}
		$source = file_get_contents( $file->getPathname() );
		if ( ! is_string( $source ) ) {
			qa_check( false, 'readable ' . $relative );
			continue;
		}
		$head  = substr( $source, 0, 2500 );
		$guard = false !== strpos( $head, 'ABSPATH' ) || false !== strpos( $head, 'WP_UNINSTALL_PLUGIN' );
		if ( ! $guard && preg_match( '/Silence is golden/', $source ) && $file->getSize() < 200 ) {
			$guard = true;
		}
		qa_check( $guard, 'ABSPATH or uninstall guard in ' . $relative );
		$lists_forbidden_calls = false !== strpos( $relative, '/tools/' );
		if ( ! $lists_forbidden_calls ) {
			foreach ( $banned as $needle ) {
				$pattern = '/(?<![A-Za-z0-9_])' . preg_quote( rtrim( $needle, '(' ), '/' ) . '\s*\(/';
				if ( preg_match( $pattern, $source ) ) {
					qa_check( false, $relative . ' contains ' . $needle );
				}
			}
		}
		qa_check( false === strpos( $source, '$wpdb' ), $relative . ' has no direct $wpdb use' );
	}
}

$repo_files = qa_files( $root );
$php_count  = 0;
foreach ( $repo_files as $file ) {
	$relative = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) + 1 ) );
	if ( 0 === strpos( $relative, '.git/' ) ) {
		continue;
	}
	$name = $file->getFilename();
	qa_check( 'wp-config.php' !== $name, 'no wp-config.php at ' . $relative );
	qa_check( '.env' !== $name, 'no .env at ' . $relative );
	$ext = strtolower( $file->getExtension() );
	if ( ! in_array( $ext, array( 'php', 'js', 'css', 'md', 'csv', 'txt', 'json', 'ps1' ), true ) ) {
		continue;
	}
	$source = file_get_contents( $file->getPathname() );
	if ( ! is_string( $source ) ) {
		continue;
	}
	$lists_forbidden_calls = 'php' === $ext && ( false !== strpos( $relative, '/tools/' ) || 'tools/qa/static-gate.php' === $relative || 'tools/check-theme.php' === $relative );
	if ( 'php' === $ext ) {
		$php_count++;
		if ( $lists_forbidden_calls ) {
			continue;
		}
		foreach ( $removed_php as $needle ) {
			$pattern = '/(?<![A-Za-z0-9_])' . preg_quote( rtrim( $needle, '(' ), '/' ) . '\s*\(/';
			if ( preg_match( $pattern, $source ) ) {
				qa_check( false, $relative . ' uses removed or retired call ' . $needle );
			}
		}
	}
	foreach ( $secret_needles as $needle ) {
		if ( false !== strpos( $source, $needle ) ) {
			qa_check( false, $relative . ' matched secret needle ' . $needle );
		}
	}
}
echo 'INFO php files walked ' . $php_count . PHP_EOL;

$config = file_get_contents( $root . '/wp-content/themes/astra-child/inc/config.php' );
qa_check( is_string( $config ) && false !== strpos( $config, "'number'          => ''" ), 'theme whatsapp.number is empty' );
qa_check( is_string( $config ) && false !== strpos( $config, "'email'      => ''" ), 'theme business email is empty' );
qa_check( is_string( $config ) && false !== strpos( $config, "'currency'        => 'PKR'" ), 'theme currency record is PKR' );
qa_check( is_string( $config ) && false !== strpos( $config, "'payment_gateway' => 'cod'" ), 'theme payment record is cod' );

$colors = array(
	'primary'         => '#1c1917',
	'accent'          => '#8c6a3d',
	'accent_contrast' => '#ffffff',
	'background'      => '#f6f3ee',
	'surface'         => '#ffffff',
	'text'            => '#292524',
	'muted'           => '#6e6863',
);
$pairs = array(
	array( 'text on background', $colors['text'], $colors['background'], 4.5 ),
	array( 'text on surface', $colors['text'], $colors['surface'], 4.5 ),
	array( 'muted lede on background', $colors['muted'], $colors['background'], 4.5 ),
	array( 'muted lede on surface', $colors['muted'], $colors['surface'], 4.5 ),
	array( 'ivory on primary', $colors['background'], $colors['primary'], 4.5 ),
	array( 'white on accent', $colors['accent_contrast'], $colors['accent'], 4.5 ),
	array( 'accent focus on background', $colors['accent'], $colors['background'], 3.0 ),
	array( 'accent focus on primary', $colors['accent'], $colors['primary'], 3.0 ),
);
foreach ( $pairs as $pair ) {
	$ratio = qa_contrast( $pair[1], $pair[2] );
	$label = $pair[0] . ' ' . $pair[1] . ' on ' . $pair[2] . ' ratio ' . ( null === $ratio ? 'n/a' : number_format( $ratio, 2 ) ) . ' minimum ' . number_format( $pair[3], 1 );
	qa_check( null !== $ratio && $ratio >= $pair[3], $label );
}

$assets = array(
	$root . '/wp-content/themes/astra-child/style.css',
	$root . '/wp-content/themes/astra-child/modules/storefront/assets/style.css',
	$root . '/wp-content/themes/astra-child/modules/storefront/assets/navigation.js',
	$root . '/wp-content/plugins/fs-checkout/assets/js/checkout.js',
	$root . '/wp-content/plugins/fs-checkout/assets/js/whatsapp.js',
	$root . '/wp-content/plugins/fs-checkout/assets/css/checkout.css',
);
$asset_bytes = 0;
foreach ( $assets as $asset ) {
	if ( is_file( $asset ) ) {
		$asset_bytes += filesize( $asset );
	}
}
echo 'INFO custom asset bytes measured ' . $asset_bytes . PHP_EOL;
echo 'INFO contrast figures are token arithmetic, not a browser render' . PHP_EOL;
echo 'INFO this run did not measure LCP, CLS, or INP' . PHP_EOL;

$dist = $root . '/dist';
$zips = is_dir( $dist ) ? glob( $dist . '/*.zip' ) : array();
echo 'INFO deploy zips present ' . ( is_array( $zips ) ? count( $zips ) : 0 ) . PHP_EOL;

if ( $failures > 0 ) {
	fwrite( STDERR, $failures . " static checks failed\n" );
	exit( 1 );
}

echo "All static checks passed\n";
exit( 0 );

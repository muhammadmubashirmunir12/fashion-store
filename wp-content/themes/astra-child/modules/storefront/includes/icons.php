<?php
/**
 * Small inline icons. No icon font and no remote asset.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print one interface icon.
 *
 * @param string $name Icon name.
 */
function gj_storefront_icon( $name ) {
	$paths = array(
		'menu'    => '<path fill="none" stroke="currentColor" stroke-width="1.5" d="M4 7h16M4 12h16M4 17h16"/>',
		'close'   => '<path fill="none" stroke="currentColor" stroke-width="1.5" d="M6 6l12 12M18 6L6 18"/>',
		'search'  => '<circle cx="11" cy="11" r="6" fill="none" stroke="currentColor" stroke-width="1.5"/><path fill="none" stroke="currentColor" stroke-width="1.5" d="M16 16l4 4"/>',
		'account' => '<circle cx="12" cy="8" r="3" fill="none" stroke="currentColor" stroke-width="1.5"/><path fill="none" stroke="currentColor" stroke-width="1.5" d="M5 19c1.2-3 3.2-4.5 7-4.5S17.8 16 19 19"/>',
		'heart'   => '<path fill="none" stroke="currentColor" stroke-width="1.5" d="M12 19s-7-4.4-7-8.2C5 8.2 6.8 6.5 9 6.5c1.3 0 2.4.6 3 1.6.6-1 1.7-1.6 3-1.6 2.2 0 4 1.7 4 4.3C19 14.6 12 19 12 19z"/>',
		'bag'     => '<path fill="none" stroke="currentColor" stroke-width="1.5" d="M6 7h12l-1 13H7L6 7z"/><path fill="none" stroke="currentColor" stroke-width="1.5" d="M9 7V6a3 3 0 0 1 6 0v1"/>',
	);

	if ( ! isset( $paths[ $name ] ) ) {
		return;
	}

	echo '<svg class="gj-storefront-icon" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false">';
	echo $paths[ $name ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG paths from this file.
	echo '</svg>';
}

<?php
/**
 * Front page.
 *
 * Owner: storefront
 * Markup is rendered by the storefront module.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="site-main">
<?php
if ( function_exists( 'gj_storefront_render_home' ) ) {
	gj_storefront_render_home();
}
?>
</main>
<?php
get_footer();

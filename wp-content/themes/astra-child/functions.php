<?php
/**
 * Theme bootstrap.
 *
 * Constants, shared includes, and module startup live here.
 * Feature behaviour lives in modules/{slug}/module.php.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

define( 'GJ_THEME_VERSION', '1.0.0' );
define( 'GJ_THEME_DIR', get_stylesheet_directory() );
define( 'GJ_THEME_URI', get_stylesheet_directory_uri() );
define( 'GJ_TEXT_DOMAIN', 'garments-jewellery' );

require_once GJ_THEME_DIR . '/inc/helpers.php';
require_once GJ_THEME_DIR . '/inc/setup.php';
require_once GJ_THEME_DIR . '/inc/assets.php';
require_once GJ_THEME_DIR . '/inc/template-router.php';
require_once GJ_THEME_DIR . '/inc/module-loader.php';

gj_register_setup();
gj_register_assets();
gj_register_template_router();
gj_register_module_loader();

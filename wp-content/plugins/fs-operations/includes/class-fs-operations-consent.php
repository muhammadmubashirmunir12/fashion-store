<?php
/**
 * Consent banner and optional marketing tags.
 *
 * Tags stay unloaded until the owner approves them and the visitor allows them.
 *
 * @package FashionStoreOperations
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FS_Operations_Consent {

	/**
	 * @return void
	 */
	public static function init() {
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_head', array( __CLASS__, 'tags' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'banner' ), 20 );
	}

	/**
	 * Leave room for the fixed banner so it does not cover the last control.
	 *
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( ! is_array( $classes ) ) {
			$classes = array();
		}
		if ( ! is_admin() && gj_operations_marketing_configured( FS_Operations_Plugin::settings() ) ) {
			$classes[] = 'gj-operations-consent-on';
		}

		return $classes;
	}

	/**
	 * @return string
	 */
	public static function consent() {
		$raw = '';
		if ( isset( $_COOKIE['gj_operations_consent'] ) ) {
			$raw = sanitize_text_field( wp_unslash( $_COOKIE['gj_operations_consent'] ) );
		}

		return gj_operations_consent_value( $raw );
	}

	/**
	 * @return void
	 */
	public static function assets() {
		if ( is_admin() || ! gj_operations_marketing_configured( FS_Operations_Plugin::settings() ) ) {
			return;
		}

		$style = FS_OPERATIONS_DIR . 'assets/consent.css';
		if ( is_readable( $style ) ) {
			wp_enqueue_style( 'gj-operations', FS_OPERATIONS_URL . 'assets/consent.css', array(), FS_OPERATIONS_VERSION );
		}

		$script = FS_OPERATIONS_DIR . 'assets/consent.js';
		if ( is_readable( $script ) ) {
			wp_enqueue_script( 'gj-operations-consent', FS_OPERATIONS_URL . 'assets/consent.js', array(), FS_OPERATIONS_VERSION, true );
		}
	}

	/**
	 * @return void
	 */
	public static function tags() {
		if ( is_admin() || is_feed() || is_embed() ) {
			return;
		}

		$tags = gj_operations_marketing_tags( FS_Operations_Plugin::settings(), self::consent() );
		foreach ( $tags as $tag ) {
			if ( 'google-analytics' === $tag['provider'] ) {
				self::google_analytics( $tag['id'] );
			} elseif ( 'facebook-pixel' === $tag['provider'] ) {
				self::facebook_pixel( $tag['id'] );
			}
		}
	}

	/**
	 * @param string $id Measurement ID.
	 * @return void
	 */
	private static function google_analytics( $id ) {
		$id = gj_operations_ga_id( $id );
		if ( '' === $id ) {
			return;
		}

		echo '<script async src="' . esc_url( 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( $id ) ) . '"></script>' . "\n";
		echo '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag("js",new Date());gtag("config",' . wp_json_encode( $id ) . ');</script>' . "\n";
	}

	/**
	 * @param string $id Pixel ID.
	 * @return void
	 */
	private static function facebook_pixel( $id ) {
		$id = gj_operations_pixel_id( $id );
		if ( '' === $id ) {
			return;
		}

		$src = wp_json_encode( 'https://connect.facebook.net/en_US/fbevents.js' );
		echo '<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version="2.0";n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,"script",' . $src . ');fbq("init",' . wp_json_encode( $id ) . ');fbq("track","PageView");</script>' . "\n";
	}

	/**
	 * @return void
	 */
	public static function banner() {
		if ( is_admin() || ! gj_operations_marketing_configured( FS_Operations_Plugin::settings() ) ) {
			return;
		}

		$settings = FS_Operations_Plugin::settings();
		$consent  = self::consent();
		$text     = isset( $settings['marketing']['consent_text'] ) ? (string) $settings['marketing']['consent_text'] : '';
		$privacy  = self::privacy_url();

		echo '<aside class="gj-operations gj-operations-consent" data-gj-operations-consent>';
		echo '<div class="gj-operations-consent-inner">';
		if ( '' === $consent ) {
			echo '<p>' . esc_html( $text ) . '</p>';
			if ( '' !== $privacy ) {
				echo '<a href="' . esc_url( $privacy ) . '">' . esc_html__( 'Privacy', 'fs-operations' ) . '</a>';
			}
			echo '<div class="gj-operations-consent-actions">';
			echo '<button type="button" data-gj-consent="granted">' . esc_html__( 'Allow marketing tags', 'fs-operations' ) . '</button>';
			echo '<button type="button" data-gj-consent="denied">' . esc_html__( 'Reject marketing tags', 'fs-operations' ) . '</button>';
			echo '</div>';
		} else {
			echo '<button type="button" data-gj-consent="reset">' . esc_html__( 'Cookie choices', 'fs-operations' ) . '</button>';
		}
		echo '</div></aside>';
	}

	/**
	 * Published privacy page, when the content module has created one.
	 *
	 * @return string
	 */
	private static function privacy_url() {
		$page = get_page_by_path( 'privacy' );
		if ( ! $page instanceof WP_Post || 'publish' !== $page->post_status ) {
			return '';
		}
		$url = get_permalink( $page );

		return is_string( $url ) ? $url : '';
	}
}

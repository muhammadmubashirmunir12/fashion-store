<?php
/**
 * Search metadata that WordPress and WooCommerce do not already print.
 *
 * Product structured data stays in WooCommerce. This class prints Organization
 * and WebSite schema on the front page, plus social tags when no SEO plugin is active.
 *
 * @package FashionStoreOperations
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FS_Operations_Seo {

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'head' ), 5 );
	}

	/**
	 * @return bool
	 */
	public static function seo_plugin_active() {
		return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
	}

	/**
	 * @return void
	 */
	public static function head() {
		if ( is_admin() || is_feed() || is_embed() ) {
			return;
		}

		$settings = FS_Operations_Plugin::settings();
		$token    = isset( $settings['seo']['gsc_token'] ) ? (string) $settings['seo']['gsc_token'] : '';
		if ( '' !== $token && ! self::seo_plugin_active() ) {
			echo '<meta name="google-site-verification" content="' . esc_attr( $token ) . '" />' . "\n";
		}

		$skipped = (bool) apply_filters( 'gj_operations_skip_social_meta', false );
		if ( ! gj_operations_should_print_site_meta( self::seo_plugin_active(), $skipped ) ) {
			return;
		}

		$context                = self::context( $settings );
		$context['description'] = '';
		$tags                   = gj_operations_social_tags( $context );
		$description            = self::description( $settings );
		foreach ( gj_operations_description_meta( $description, false ) as $tag ) {
			$tags[] = $tag;
		}
		foreach ( gj_operations_single_description_meta( $tags ) as $tag ) {
			echo '<meta ' . esc_attr( $tag['attribute'] ) . '="' . esc_attr( $tag['name'] ) . '" content="' . esc_attr( $tag['content'] ) . '" />' . "\n";
		}

		if ( ! is_front_page() ) {
			return;
		}

		$facts = gj_operations_schema_facts( self::config(), home_url( '/' ), get_bloginfo( 'name' ) );
		$json  = gj_operations_json_ld_script( gj_operations_schema_graph( true, $facts ) );
		if ( '' === $json ) {
			return;
		}

		echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
	}

	/**
	 * Effective theme configuration when the theme is active.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function config() {
		if ( ! function_exists( 'gj_config' ) ) {
			return null;
		}
		$config = gj_config();
		return is_array( $config ) ? $config : null;
	}

	/**
	 * Owner meta description, then the theme feature value when the owner left it blank.
	 *
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @return string
	 */
	private static function description( $settings ) {
		$saved  = ( isset( $settings['seo']['description'] ) ) ? $settings['seo']['description'] : '';
		$config = '';
		$theme  = self::config();
		if ( is_array( $theme ) ) {
			$config = gj_operations_config_value( $theme, 'features.seo_description' );
		}

		return gj_operations_resolve_seo_description( $saved, $config );
	}

	/**
	 * Social context from the current public view.
	 *
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @return array<string, string>
	 */
	private static function context( $settings ) {
		$title       = wp_get_document_title();
		$url         = home_url( '/' );
		$description = '';
		$image       = '';
		$type        = 'website';

		if ( function_exists( 'is_product' ) && is_product() && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( is_object( $product ) && method_exists( $product, 'get_name' ) ) {
				$type        = 'product';
				$title       = $product->get_name();
				$description = $product->get_short_description();
				if ( '' === trim( wp_strip_all_tags( (string) $description ) ) ) {
					$description = $product->get_description();
				}
				$permalink = get_permalink( $product->get_id() );
				if ( is_string( $permalink ) ) {
					$url = $permalink;
				}
				$image_id = (int) $product->get_image_id();
				if ( $image_id > 0 ) {
					$image_url = wp_get_attachment_image_url( $image_id, 'large' );
					if ( is_string( $image_url ) ) {
						$image = $image_url;
					}
				}
			}
		} elseif ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post ) {
				$type        = ( 'post' === $post->post_type ) ? 'article' : 'website';
				$title       = get_the_title( $post );
				$description = has_excerpt( $post ) ? get_the_excerpt( $post ) : $post->post_content;
				$permalink   = get_permalink( $post );
				if ( is_string( $permalink ) ) {
					$url = $permalink;
				}
				if ( has_post_thumbnail( $post ) ) {
					$image_url = get_the_post_thumbnail_url( $post, 'large' );
					if ( is_string( $image_url ) ) {
						$image = $image_url;
					}
				}
			}
		}

		if ( '' === $image ) {
			$image_id = isset( $settings['seo']['share_image_id'] ) ? (int) $settings['seo']['share_image_id'] : 0;
			if ( $image_id > 0 && wp_attachment_is_image( $image_id ) ) {
				$image_url = wp_get_attachment_image_url( $image_id, 'large' );
				if ( is_string( $image_url ) ) {
					$image = $image_url;
				}
			}
		}

		return array(
			'title'       => $title,
			'description' => $description,
			'url'         => $url,
			'image'       => $image,
			'type'        => $type,
		);
	}
}

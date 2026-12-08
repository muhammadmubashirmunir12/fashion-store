<?php
/**
 * Printable order details for shop staff.
 *
 * @package FashionStoreOperations
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FS_Operations_Print {

	/**
	 * @return void
	 */
	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_render' ) );
	}

	/**
	 * Hidden admin screen. The order page links to it.
	 *
	 * @return void
	 */
	public static function menu() {
		add_submenu_page(
			null,
			__( 'Print order', 'fs-operations' ),
			__( 'Print order', 'fs-operations' ),
			gj_operations_required_capability( 'print' ),
			'gj-operations-print',
			'__return_null'
		);
	}

	/**
	 * Print before WordPress sends the admin header.
	 *
	 * @return void
	 */
	public static function maybe_render() {
		$page_raw = isset( $_GET['page'] ) ? wp_unslash( $_GET['page'] ) : '';
		$page     = is_string( $page_raw ) ? sanitize_key( $page_raw ) : '';
		if ( 'gj-operations-print' !== $page ) {
			return;
		}

		self::render();
	}

	/**
	 * Signed print URL for an order the current user can edit.
	 *
	 * @param int $order_id Order ID.
	 * @return string
	 */
	public static function url( $order_id ) {
		$order_id = absint( $order_id );
		if ( $order_id < 1 || ! current_user_can( 'edit_shop_order', $order_id ) ) {
			return '';
		}

		return wp_nonce_url(
			admin_url( 'admin.php?page=gj-operations-print&order_id=' . $order_id ),
			'gj_operations_print_' . $order_id
		);
	}

	/**
	 * @return void
	 */
	public static function render() {
		$order_raw = isset( $_GET['order_id'] ) ? wp_unslash( $_GET['order_id'] ) : 0;
		$order_id  = is_scalar( $order_raw ) ? absint( $order_raw ) : 0;
		$nonce    = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( $order_id < 1 || ! wp_verify_nonce( $nonce, 'gj_operations_print_' . $order_id ) ) {
			wp_die( esc_html__( 'This order cannot be printed.', 'fs-operations' ), '', array( 'response' => 403 ) );
		}
		if ( ! current_user_can( gj_operations_required_capability( 'print' ) ) || ! current_user_can( 'edit_shop_order', $order_id ) ) {
			wp_die( esc_html__( 'This order cannot be printed.', 'fs-operations' ), '', array( 'response' => 403 ) );
		}
		if ( ! function_exists( 'wc_get_order' ) ) {
			wp_die( esc_html__( 'This order cannot be printed.', 'fs-operations' ), '', array( 'response' => 404 ) );
		}

		$order = wc_get_order( $order_id );
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_order_number' ) ) {
			wp_die( esc_html__( 'This order cannot be printed.', 'fs-operations' ), '', array( 'response' => 404 ) );
		}

		nocache_headers();
		self::document( $order );
		exit;
	}

	/**
	 * Bare printable document. The admin chrome is left off on purpose.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	private static function document( $order ) {
		$settings = FS_Operations_Plugin::settings();
		$couriers = isset( $settings['couriers'] ) && is_array( $settings['couriers'] ) ? $settings['couriers'] : array();
		$courier  = (string) $order->get_meta( FS_Operations_Tracking::COURIER );
		$number   = (string) $order->get_meta( FS_Operations_Tracking::NUMBER );
		$url      = FS_Operations_Tracking::link_for( $courier, $number, $couriers );
		$status   = function_exists( 'wc_get_order_status_name' ) ? wc_get_order_status_name( $order->get_status() ) : $order->get_status();
		$title    = sprintf(
			/* translators: %s: order number. */
			__( 'Order %s', 'fs-operations' ),
			$order->get_order_number()
		);
		$style = FS_OPERATIONS_URL . 'assets/print.css?ver=' . rawurlencode( FS_OPERATIONS_VERSION );
		$script = FS_OPERATIONS_URL . 'assets/print.js?ver=' . rawurlencode( FS_OPERATIONS_VERSION );

		echo '<!DOCTYPE html><html ';
		language_attributes();
		echo '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '" />';
		echo '<meta name="viewport" content="width=device-width, initial-scale=1" />';
		echo '<meta name="robots" content="noindex, nofollow" />';
		echo '<title>' . esc_html( $title ) . '</title>';
		echo '<link rel="stylesheet" href="' . esc_url( $style ) . '" />';
		echo '</head><body class="gj-operations-print">';
		echo '<p class="gj-operations-print-actions"><button type="button" id="gj-operations-print">' . esc_html__( 'Print', 'fs-operations' ) . '</button></p>';
		echo '<h1>' . esc_html( $title ) . '</h1>';
		echo '<p>' . esc_html( $status ) . '</p>';
		$created = $order->get_date_created();
		if ( is_object( $created ) && method_exists( $created, 'date_i18n' ) ) {
			echo '<p>' . esc_html( $created->date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ) . '</p>';
		}

		echo '<h2>' . esc_html__( 'Customer', 'fs-operations' ) . '</h2>';
		echo '<p>' . esc_html( trim( $order->get_formatted_billing_full_name() ) ) . '</p>';
		$phone = $order->get_billing_phone();
		if ( '' !== $phone ) {
			echo '<p>' . esc_html( $phone ) . '</p>';
		}
		echo '<p>' . wp_kses_post( $order->get_formatted_billing_address() ) . '</p>';
		if ( '' !== $order->get_customer_note() ) {
			echo '<h2>' . esc_html__( 'Customer note', 'fs-operations' ) . '</h2>';
			echo '<p>' . esc_html( $order->get_customer_note() ) . '</p>';
		}

		echo '<h2>' . esc_html__( 'Items', 'fs-operations' ) . '</h2>';
		echo '<table><thead><tr><th>' . esc_html__( 'Item', 'fs-operations' ) . '</th><th>' . esc_html__( 'Quantity', 'fs-operations' ) . '</th><th>' . esc_html__( 'Total', 'fs-operations' ) . '</th></tr></thead><tbody>';
		foreach ( $order->get_items() as $item ) {
			if ( ! is_object( $item ) || ! method_exists( $item, 'get_name' ) ) {
				continue;
			}
			echo '<tr><td>' . esc_html( $item->get_name() );
			if ( method_exists( $item, 'get_formatted_meta_data' ) ) {
				foreach ( $item->get_formatted_meta_data( '_', true ) as $meta ) {
					if ( ! is_object( $meta ) ) {
						continue;
					}
					$key   = isset( $meta->display_key ) ? wp_strip_all_tags( (string) $meta->display_key ) : '';
					$value = isset( $meta->display_value ) ? wp_strip_all_tags( (string) $meta->display_value ) : '';
					if ( '' !== $key && '' !== $value ) {
						echo '<br />' . esc_html( $key . ': ' . $value );
					}
				}
			}
			echo '</td><td>' . esc_html( (string) $item->get_quantity() ) . '</td><td>';
			if ( function_exists( 'wc_price' ) ) {
				echo wp_kses_post( wc_price( $order->get_line_total( $item, true ), array( 'currency' => $order->get_currency() ) ) );
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Payment and delivery', 'fs-operations' ) . '</h2>';
		echo '<p>' . esc_html( $order->get_payment_method_title() ) . '</p>';
		$shipping = $order->get_shipping_method();
		if ( '' !== $shipping ) {
			echo '<p>' . esc_html( $shipping ) . '</p>';
		}
		if ( function_exists( 'wc_price' ) ) {
			echo '<p>' . esc_html__( 'Order total', 'fs-operations' ) . ' ' . wp_kses_post( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ) . '</p>';
		}

		if ( '' !== gj_operations_tracking_number( $number ) ) {
			echo '<h2>' . esc_html__( 'Shipment', 'fs-operations' ) . '</h2>';
			$name = gj_operations_courier_name( $courier );
			if ( '' !== $name ) {
				echo '<p>' . esc_html( $name ) . '</p>';
			}
			if ( '' !== $url ) {
				echo '<p><a href="' . esc_url( $url ) . '">' . esc_html( gj_operations_tracking_number( $number ) ) . '</a></p>';
			} else {
				echo '<p>' . esc_html( gj_operations_tracking_number( $number ) ) . '</p>';
			}
		}

		echo '<script src="' . esc_url( $script ) . '"></script>';
		echo '</body></html>';
	}
}

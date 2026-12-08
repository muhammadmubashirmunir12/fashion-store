<?php
/**
 * Courier name and tracking number on WooCommerce orders.
 *
 * @package FashionStoreOperations
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FS_Operations_Tracking {

	const COURIER = '_gj_operations_courier';
	const NUMBER  = '_gj_operations_tracking';

	/**
	 * @return void
	 */
	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( __CLASS__, 'fields' ) );
		add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'save' ), 45, 1 );
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'customer_view' ), 15, 1 );
		add_action( 'woocommerce_email_after_order_table', array( __CLASS__, 'email_view' ), 15, 4 );
	}

	/**
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function fields( $order ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_id' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_shop_order', $order->get_id() ) ) {
			return;
		}

		$settings = FS_Operations_Plugin::settings();
		$couriers = isset( $settings['couriers'] ) && is_array( $settings['couriers'] ) ? $settings['couriers'] : array();
		$current  = (string) $order->get_meta( self::COURIER );
		$number   = (string) $order->get_meta( self::NUMBER );
		$notice   = get_transient( self::notice_key( $order->get_id() ) );
		if ( is_array( $notice ) ) {
			delete_transient( self::notice_key( $order->get_id() ) );
		}

		echo '<div class="gj-operations-tracking">';
		echo '<h3>' . esc_html__( 'Courier tracking', 'fs-operations' ) . '</h3>';
		if ( is_array( $notice ) && array() !== $notice ) {
			echo '<p>' . esc_html__( 'Part of the tracking was not saved because it was not valid.', 'fs-operations' ) . '</p>';
		}
		wp_nonce_field( 'gj_operations_tracking_' . $order->get_id(), 'gj_operations_tracking_nonce' );
		echo '<p><label for="gj_operations_courier">' . esc_html__( 'Courier', 'fs-operations' ) . '</label><br />';
		echo '<select id="gj_operations_courier" name="gj_operations_courier">';
		echo '<option value="">' . esc_html__( 'No courier', 'fs-operations' ) . '</option>';
		foreach ( $couriers as $courier ) {
			if ( ! is_array( $courier ) || empty( $courier['name'] ) ) {
				continue;
			}
			echo '<option value="' . esc_attr( $courier['name'] ) . '" ' . selected( $current, $courier['name'], false ) . '>' . esc_html( $courier['name'] ) . '</option>';
		}
		echo '</select></p>';
		if ( array() === $couriers ) {
			echo '<p>' . esc_html__( 'Add a courier under WooCommerce → Store operations before a tracking link can be saved.', 'fs-operations' ) . '</p>';
		}
		echo '<p><label for="gj_operations_tracking">' . esc_html__( 'Tracking number', 'fs-operations' ) . '</label><br />';
		echo '<input type="text" class="regular-text" id="gj_operations_tracking" name="gj_operations_tracking" value="' . esc_attr( $number ) . '" maxlength="40" autocomplete="off" /></p>';
		$link = self::link_for( $current, $number, $couriers );
		if ( '' !== $link ) {
			echo '<p><a href="' . esc_url( $link ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open tracking link', 'fs-operations' ) . '</a></p>';
		}
		$print = FS_Operations_Print::url( $order->get_id() );
		if ( '' !== $print ) {
			echo '<p><a href="' . esc_url( $print ) . '">' . esc_html__( 'Print order details', 'fs-operations' ) . '</a></p>';
		}
		echo '</div>';
	}

	/**
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public static function save( $order_id ) {
		if ( ! isset( $_POST['gj_operations_tracking_nonce'] ) ) {
			return;
		}

		$order_id = absint( $order_id );
		if ( ! current_user_can( gj_operations_required_capability( 'tracking' ) ) || ! current_user_can( 'edit_shop_order', $order_id ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['gj_operations_tracking_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'gj_operations_tracking_' . $order_id ) ) {
			return;
		}
		if ( ! function_exists( 'wc_get_order' ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! is_object( $order ) || ! method_exists( $order, 'update_meta_data' ) ) {
			return;
		}

		$courier_raw = isset( $_POST['gj_operations_courier'] ) ? wp_unslash( $_POST['gj_operations_courier'] ) : '';
		$number_raw  = isset( $_POST['gj_operations_tracking'] ) ? wp_unslash( $_POST['gj_operations_tracking'] ) : '';
		if ( ! is_string( $courier_raw ) ) {
			$courier_raw = '';
		}
		if ( ! is_string( $number_raw ) ) {
			$number_raw = '';
		}

		$settings = FS_Operations_Plugin::settings();
		$couriers = isset( $settings['couriers'] ) && is_array( $settings['couriers'] ) ? $settings['couriers'] : array();
		$prepared = gj_operations_prepare_order_tracking( $courier_raw, $number_raw, $couriers );
		$order->update_meta_data( self::COURIER, $prepared['courier'] );
		$order->update_meta_data( self::NUMBER, $prepared['tracking'] );
		$order->save();

		if ( ! empty( $prepared['rejected'] ) ) {
			set_transient( self::notice_key( $order_id ), $prepared['rejected'], 60 );
		}
	}

	/**
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function customer_view( $order ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
			return;
		}

		$settings = FS_Operations_Plugin::settings();
		$couriers = isset( $settings['couriers'] ) && is_array( $settings['couriers'] ) ? $settings['couriers'] : array();
		$courier  = (string) $order->get_meta( self::COURIER );
		$number   = (string) $order->get_meta( self::NUMBER );
		if ( '' === gj_operations_tracking_number( $number ) ) {
			return;
		}

		echo '<section class="gj-operations-shipment">';
		echo '<h2>' . esc_html__( 'Shipment', 'fs-operations' ) . '</h2>';
		self::render_public( $courier, $number, $couriers, false );
		echo '</section>';
	}

	/**
	 * @param WC_Order $order         Order.
	 * @param bool     $sent_to_admin Sent to an administrator.
	 * @param bool     $plain_text    Plain-text email.
	 * @param object   $email         Email object.
	 * @return void
	 */
	public static function email_view( $order, $sent_to_admin, $plain_text, $email ) {
		unset( $sent_to_admin, $email );
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
			return;
		}

		$settings = FS_Operations_Plugin::settings();
		$couriers = isset( $settings['couriers'] ) && is_array( $settings['couriers'] ) ? $settings['couriers'] : array();
		$courier  = (string) $order->get_meta( self::COURIER );
		$number   = (string) $order->get_meta( self::NUMBER );
		if ( '' === gj_operations_tracking_number( $number ) ) {
			return;
		}

		self::render_public( $courier, $number, $couriers, (bool) $plain_text );
	}

	/**
	 * @param string            $courier  Stored courier.
	 * @param string            $number   Stored number.
	 * @param array<int, mixed> $couriers Saved couriers.
	 * @param bool              $plain    Plain text.
	 * @return void
	 */
	private static function render_public( $courier, $number, $couriers, $plain ) {
		$number = gj_operations_tracking_number( $number );
		$name   = gj_operations_courier_name( $courier );
		$url    = self::link_for( $name, $number, $couriers );
		if ( $plain ) {
			echo "\n" . __( 'Shipment', 'fs-operations' ) . "\n";
			if ( '' !== $name ) {
				echo str_replace( array( "\r", "\n" ), '', $name ) . "\n";
			}
			echo str_replace( array( "\r", "\n" ), '', $number ) . "\n";
			if ( '' !== $url ) {
				echo str_replace( array( "\r", "\n" ), '', $url ) . "\n";
			}
			return;
		}

		if ( '' !== $name ) {
			echo '<p>' . esc_html( $name ) . '</p>';
		}
		if ( '' !== $url ) {
			echo '<p><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $number ) . '</a></p>';
			return;
		}
		echo '<p>' . esc_html( $number ) . '</p>';
	}

	/**
	 * @param string            $courier  Courier name.
	 * @param string            $number   Tracking number.
	 * @param array<int, mixed> $couriers Saved couriers.
	 * @return string
	 */
	public static function link_for( $courier, $number, $couriers ) {
		$prepared = gj_operations_prepare_order_tracking( $courier, $number, $couriers );

		return isset( $prepared['url'] ) ? (string) $prepared['url'] : '';
	}

	/**
	 * @param int $order_id Order ID.
	 * @return string
	 */
	private static function notice_key( $order_id ) {
		return 'gj_operations_tracking_' . absint( $order_id ) . '_' . get_current_user_id();
	}
}

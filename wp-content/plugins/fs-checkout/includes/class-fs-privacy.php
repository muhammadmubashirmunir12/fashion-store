<?php
/**
 * Customer-facing privacy copy. Orders remain in WooCommerce.
 *
 * @package FashionStoreCheckout
 */

if (! defined('ABSPATH')) {
    exit;
}

class FS_Privacy {

    /**
     * @return void
     */
    public static function init() {
        add_action('admin_init', array(__CLASS__, 'policy'));
        add_action('woocommerce_review_order_before_submit', array(__CLASS__, 'checkout_note'));
    }

    /**
     * @return void
     */
    public static function policy() {
        if (! function_exists('wp_add_privacy_policy_content')) {
            return;
        }
        wp_add_privacy_policy_content(
            'Fashion Store Checkout',
            wp_kses_post(
                '<p>Orders store the customer name, mobile number, email, delivery address, and city in WooCommerce so the store can deliver and contact the customer. The WhatsApp button uses a normal wa.me link and includes the product name, selected variation, quantity, and price. It does not include the customer name, phone, email, or address. Checkout spam protection stores a short-lived hash of the connection, not the mobile number. Uninstalling the plugin does not delete orders.</p>'
            )
        );
    }

    /**
     * @return void
     */
    public static function checkout_note() {
        echo '<p class="fs-privacy-note">' . esc_html__('Your name, mobile number, and address are used to deliver this order. They are not placed in the WhatsApp link.', 'fs-checkout') . '</p>';
    }
}

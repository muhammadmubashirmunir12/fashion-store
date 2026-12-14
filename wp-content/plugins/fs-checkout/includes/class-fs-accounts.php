<?php
/**
 * Native WooCommerce accounts: registration, saved address, order history, and reorder.
 *
 * Password recovery stays on the WooCommerce lost-password form, which sends mail
 * through WordPress. This class does not send mail and does not store a second address book.
 *
 * @package FashionStoreCheckout
 */

if (! defined('ABSPATH')) {
    exit;
}

class FS_Accounts {

    /**
     * @return void
     */
    public static function init() {
        add_filter('woocommerce_valid_order_statuses_for_order_again', array(__CLASS__, 'reorder_statuses'));
        add_action('woocommerce_checkout_update_customer', array(__CLASS__, 'save_delivery_address'), 20, 2);
    }

    /**
     * Customers can reorder a delivered, in-progress, or on-hold order from My Account.
     *
     * @param array<int, string> $statuses Status slugs.
     * @return array<int, string>
     */
    public static function reorder_statuses($statuses) {
        if (! is_array($statuses)) {
            $statuses = array();
        }
        $settings = FS_Checkout_Plugin::settings();
        if ('yes' !== $settings['accounts_enabled']) {
            return $statuses;
        }
        foreach (array('processing', 'completed', 'on-hold') as $status) {
            if (! in_array($status, $statuses, true)) {
                $statuses[] = $status;
            }
        }
        return $statuses;
    }

    /**
     * The checkout form collects one delivery address. Copy it to the saved shipping address.
     *
     * @param WC_Customer|mixed    $customer Customer being saved by WooCommerce.
     * @param array<string, mixed> $data     Posted checkout data.
     * @return void
     */
    public static function save_delivery_address($customer, $data) {
        unset($data);
        if (! is_a($customer, 'WC_Customer') || ! is_callable(array($customer, 'get_billing_address_1'))) {
            return;
        }
        $customer->set_shipping_first_name($customer->get_billing_first_name());
        $customer->set_shipping_last_name($customer->get_billing_last_name());
        $customer->set_shipping_address_1($customer->get_billing_address_1());
        $customer->set_shipping_city($customer->get_billing_city());
        $customer->set_shipping_state($customer->get_billing_state());
        $customer->set_shipping_country('PK');
        $customer->set_shipping_postcode('');
        if (is_callable(array($customer, 'get_billing_phone'))) {
            $phone = fs_normalize_pk_phone($customer->get_billing_phone());
            if ('' !== $phone) {
                if (is_callable(array($customer, 'set_billing_phone'))) {
                    $customer->set_billing_phone($phone);
                }
                if (is_callable(array($customer, 'set_shipping_phone'))) {
                    $customer->set_shipping_phone($phone);
                }
            }
        }
    }
}

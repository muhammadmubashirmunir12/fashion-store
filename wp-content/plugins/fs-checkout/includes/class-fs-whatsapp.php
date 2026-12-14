<?php
/**
 * wa.me links. Messages contain product, variation, quantity, and price only.
 *
 * @package FashionStoreCheckout
 */

if (! defined('ABSPATH')) {
    exit;
}

class FS_WhatsApp {

    /**
     * @return void
     */
    public static function init() {
        add_action('woocommerce_after_add_to_cart_form', array(__CLASS__, 'product_button'));
        add_action('woocommerce_cart_totals_after_order_total', array(__CLASS__, 'cart_button'));
        add_action('woocommerce_widget_shopping_cart_after_buttons', array(__CLASS__, 'mini_cart_button'));
        add_action('woocommerce_thankyou', array(__CLASS__, 'thankyou_button'), 20);
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue'));
    }

    /**
     * @return void
     */
    public static function enqueue() {
        $settings = FS_Checkout_Plugin::settings();
        $ready    = 'yes' === $settings['whatsapp_enabled'] && '' !== fs_checkout_whatsapp_number($settings);
        $product  = $ready && 'yes' === $settings['whatsapp_product'] && function_exists('is_product') && is_product();
        $cart     = $ready && 'yes' === $settings['whatsapp_cart'] && function_exists('is_cart') && is_cart();
        $mini     = $ready && 'yes' === $settings['whatsapp_cart'];
        $thanks   = $ready && 'yes' === $settings['whatsapp_thankyou'] && function_exists('is_order_received_page') && is_order_received_page();
        if (! $product && ! $cart && ! $mini && ! $thanks) {
            return;
        }
        wp_enqueue_style('fs-checkout', FS_CHECKOUT_URL . 'assets/css/checkout.css', array(), FS_CHECKOUT_VERSION);
        if ($product) {
            wp_enqueue_script('fs-whatsapp', FS_CHECKOUT_URL . 'assets/js/whatsapp.js', array('jquery'), FS_CHECKOUT_VERSION, true);
        }
    }

    /**
     * @return void
     */
    public static function product_button() {
        $settings = FS_Checkout_Plugin::settings();
        if (! self::enabled_for('whatsapp_product', $settings) || ! function_exists('wc_get_product')) {
            return;
        }
        global $product;
        if (! is_a($product, 'WC_Product')) {
            return;
        }

        $variation = '';
        $price     = self::plain_price($product->get_price());
        if ($product->is_type('variable')) {
            $min   = $product->get_variation_price('min', true);
            $price = '' === (string) $min ? '' : 'from ' . self::plain_price($min);
        }

        $message = fs_build_order_message(
            $settings['whatsapp_intro'],
            array(
                array(
                    'name'      => $product->get_name(),
                    'variation' => $variation,
                    'quantity'  => 1,
                    'price'     => $price,
                ),
            )
        );
        self::render_link($settings, $message, $product->get_name(), $price, $product->is_type('variable'));
    }

    /**
     * @return void
     */
    public static function cart_button() {
        $settings = FS_Checkout_Plugin::settings();
        if (! self::enabled_for('whatsapp_cart', $settings) || ! function_exists('WC') || ! WC()->cart || WC()->cart->is_empty()) {
            return;
        }

        $message = self::cart_message($settings);
        if ('' === $message) {
            return;
        }
        echo '<tr class="fs-wa-row"><td colspan="2">';
        self::render_link($settings, $message, '', '', false);
        echo '</td></tr>';
    }

    /**
     * WhatsApp control inside the native WooCommerce mini-cart.
     *
     * @return void
     */
    public static function mini_cart_button() {
        $settings = FS_Checkout_Plugin::settings();
        if (! self::enabled_for('whatsapp_cart', $settings) || ! function_exists('WC') || ! WC()->cart || WC()->cart->is_empty()) {
            return;
        }
        $message = self::cart_message($settings);
        if ('' === $message) {
            return;
        }
        echo '<p class="fs-wa-mini">';
        self::render_link($settings, $message, '', '', false);
        echo '</p>';
    }

    /**
     * @param array<string, mixed> $settings Settings.
     * @return string
     */
    private static function cart_message(array $settings) {
        $lines = array();
        foreach (WC()->cart->get_cart() as $item) {
            $built = self::line_from_cart_item($item);
            if ($built) {
                $lines[] = $built;
            }
        }
        if (! $lines) {
            return '';
        }
        $delivery = '';
        $shipping = WC()->cart->get_shipping_total();
        if ('' !== (string) $shipping && (float) $shipping > 0) {
            $delivery = self::plain_price($shipping);
        }
        return fs_build_order_message($settings['whatsapp_intro'], $lines, self::plain_price(WC()->cart->get_total('edit')), $delivery);
    }

    /**
     * @param int $order_id Order ID.
     * @return void
     */
    public static function thankyou_button($order_id) {
        $settings = FS_Checkout_Plugin::settings();
        if (! self::enabled_for('whatsapp_thankyou', $settings)) {
            return;
        }
        $order = wc_get_order($order_id);
        if (! is_a($order, 'WC_Order')) {
            return;
        }

        $lines = array();
        foreach ($order->get_items() as $item) {
            if (! is_a($item, 'WC_Order_Item_Product')) {
                continue;
            }
            $built = self::line_from_order_item($item);
            if ($built) {
                $lines[] = $built;
            }
        }
        if (! $lines) {
            return;
        }

        $shipping_amount = (float) $order->get_shipping_total() + (float) $order->get_shipping_tax();
        $delivery        = $shipping_amount > 0 ? self::plain_price($shipping_amount) : '';
        $message  = fs_build_order_message($settings['whatsapp_intro'], $lines, self::plain_html($order->get_formatted_order_total()), $delivery);
        echo '<div class="fs-wa-wrap">';
        self::render_link($settings, $message, '', '', false);
        echo '</div>';
    }

    /**
     * @param string               $flag     Settings flag.
     * @param array<string, mixed> $settings Settings.
     * @return bool
     */
    private static function enabled_for($flag, array $settings) {
        return 'yes' === $settings['whatsapp_enabled'] && 'yes' === $settings[ $flag ] && '' !== fs_checkout_whatsapp_number($settings);
    }

    /**
     * @param array<string, mixed> $item Cart item.
     * @return array<string, mixed>|null
     */
    private static function line_from_cart_item(array $item) {
        if (empty($item['data']) || ! is_a($item['data'], 'WC_Product')) {
            return null;
        }
        $product   = $item['data'];
        $name      = $product->get_name();
        $variation = '';
        if ($product->is_type('variation')) {
            $parent = wc_get_product($product->get_parent_id());
            $name   = $parent ? $parent->get_name() : $name;
            $variation = function_exists('wc_get_formatted_variation') ? wc_get_formatted_variation($product, true, true, true) : '';
        }
        $quantity = isset($item['quantity']) ? (int) $item['quantity'] : 1;
        $line     = (float) (isset($item['line_total']) ? $item['line_total'] : 0) + (float) (isset($item['line_tax']) ? $item['line_tax'] : 0);
        return array(
            'name'      => self::plain_html($name),
            'variation' => self::plain_html($variation),
            'quantity'  => $quantity,
            'price'     => self::plain_price($line),
        );
    }

    /**
     * @param WC_Order_Item_Product $item Order item.
     * @return array<string, mixed>|null
     */
    private static function line_from_order_item($item) {
        $product   = $item->get_product();
        $name      = $item->get_name();
        $variation = '';
        if ($product && $product->is_type('variation')) {
            $parent = wc_get_product($product->get_parent_id());
            $name   = $parent ? $parent->get_name() : $name;
            $variation = function_exists('wc_get_formatted_variation') ? wc_get_formatted_variation($product, true, true, true) : '';
        }
        $amount = (float) $item->get_total() + (float) $item->get_total_tax();
        return array(
            'name'      => self::plain_html($name),
            'variation' => self::plain_html($variation),
            'quantity'  => (int) $item->get_quantity(),
            'price'     => self::plain_price($amount),
        );
    }

    /**
     * @param array<string, mixed> $settings  Settings.
     * @param string               $message   Message.
     * @param string               $name      Product name for the script.
     * @param string               $price     Visible price.
     * @param bool                 $variable  Variable product.
     * @return void
     */
    private static function render_link(array $settings, $message, $name, $price, $variable) {
        $number = fs_checkout_whatsapp_number($settings);
        $url    = fs_whatsapp_url($number, $message);
        if ('' === $url) {
            return;
        }
        echo '<a class="button fs-wa" target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer"';
        echo ' href="' . esc_url($url) . '"';
        echo ' data-number="' . esc_attr($number) . '"';
        echo ' data-intro="' . esc_attr($settings['whatsapp_intro']) . '"';
        echo ' data-name="' . esc_attr($name) . '"';
        echo ' data-variation=""';
        echo ' data-qty="1"';
        echo ' data-price="' . esc_attr($price) . '"';
        echo ' data-base-price="' . esc_attr($price) . '"';
        echo ' data-variable="' . esc_attr($variable ? '1' : '0') . '">';
        echo esc_html($settings['whatsapp_label']);
        echo '</a>';
        if ($variable) {
            echo '<p class="fs-wa-note" hidden>' . esc_html__('Select the available options first.', 'fs-checkout') . '</p>';
        }
    }

    /**
     * @param mixed $amount Amount.
     * @return string
     */
    private static function plain_price($amount) {
        if ('' === (string) $amount || ! function_exists('wc_price')) {
            return '';
        }
        return self::plain_html(wc_price($amount));
    }

    /**
     * @param mixed $html HTML or text.
     * @return string
     */
    private static function plain_html($html) {
        return html_entity_decode(wp_strip_all_tags((string) $html), ENT_QUOTES, 'UTF-8');
    }
}

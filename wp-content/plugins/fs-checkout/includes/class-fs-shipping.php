<?php
/**
 * Registers the Pakistan delivery method and ensures a Pakistan shipping zone exists.
 *
 * @package FashionStoreCheckout
 */

if (! defined('ABSPATH')) {
    exit;
}

class FS_Shipping {

    /**
     * @return void
     */
    public static function init() {
        add_action('woocommerce_shipping_init', array(__CLASS__, 'load_method'), 0);
        add_filter('woocommerce_shipping_methods', array(__CLASS__, 'register_method'));
        add_action('woocommerce_init', array(__CLASS__, 'setup_if_needed'));
    }

    /**
     * @return void
     */
    public static function load_method() {
        require_once FS_CHECKOUT_DIR . 'includes/class-fs-shipping-method.php';
    }

    /**
     * @param array<string, string> $methods Shipping methods.
     * @return array<string, string>
     */
    public static function register_method($methods) {
        $methods['fs_pk_delivery'] = 'FS_Shipping_Pakistan';
        return $methods;
    }

    /**
     * @return void
     */
    public static function setup_if_needed() {
        if ('yes' !== get_option('fs_checkout_needs_setup')) {
            return;
        }
        if (! class_exists('WC_Shipping_Zone')) {
            return;
        }
        self::ensure_zone();
        if ((int) get_option('fs_checkout_pk_zone_id') <= 0) {
            return;
        }
        self::maybe_switch_classic_checkout();
        if (class_exists('FS_Tracking')) {
            FS_Tracking::ensure_page();
        }
        update_option('fs_checkout_needs_setup', 'no');
    }

    /**
     * Reuse a Pakistan country zone when one exists, then attach our method.
     *
     * @return void
     */
    public static function ensure_zone() {
        if (! class_exists('WC_Shipping_Zone') || ! class_exists('WC_Shipping_Zones')) {
            return;
        }

        $zone    = null;
        $zone_id = (int) get_option('fs_checkout_pk_zone_id');
        if ($zone_id > 0) {
            $candidate = new WC_Shipping_Zone($zone_id);
            if ($candidate->get_id()) {
                $zone = $candidate;
            }
        }

        if (! $zone) {
            foreach (WC_Shipping_Zones::get_zones() as $existing) {
                if (empty($existing['zone_locations']) || ! is_array($existing['zone_locations'])) {
                    continue;
                }
                foreach ($existing['zone_locations'] as $location) {
                    if (self::location_is_pakistan($location)) {
                        $zone = new WC_Shipping_Zone((int) $existing['id']);
                        break 2;
                    }
                }
            }
        }

        if (! $zone) {
            $zone = new WC_Shipping_Zone();
            $zone->set_zone_name('Pakistan');
            $zone->save();
            $zone->add_location('PK', 'country');
        }

        update_option('fs_checkout_pk_zone_id', $zone->get_id());

        $has_method = false;
        foreach ($zone->get_shipping_methods(false) as $method) {
            if (is_object($method) && isset($method->id) && 'fs_pk_delivery' === $method->id) {
                $has_method = true;
                break;
            }
        }
        if (! $has_method) {
            $zone->add_shipping_method('fs_pk_delivery');
        }
    }

    /**
     * Classic checkout is where the honeypot can sit in the form.
     * A customized block checkout page is left unchanged.
     *
     * @return void
     */
    public static function maybe_switch_classic_checkout() {
        if (! function_exists('wc_get_page_id')) {
            return;
        }
        $page_id = (int) wc_get_page_id('checkout');
        if ($page_id <= 0) {
            return;
        }
        $content = (string) get_post_field('post_content', $page_id);
        if (false !== strpos($content, '[woocommerce_checkout]')) {
            update_option('fs_checkout_classic_checkout', 'yes');
            return;
        }
        if ('' === trim($content)) {
            wp_update_post(
                array(
                    'ID'           => $page_id,
                    'post_content' => "<!-- wp:shortcode -->\n[woocommerce_checkout]\n<!-- /wp:shortcode -->",
                )
            );
            update_option('fs_checkout_classic_checkout', 'yes');
            return;
        }
        if (false === strpos($content, 'wp:woocommerce/checkout')) {
            update_option('fs_checkout_classic_checkout', 'skipped');
            return;
        }
        $without_comments = preg_replace('/<!--.*?-->/s', '', $content);
        $text             = trim(wp_strip_all_tags(is_string($without_comments) ? $without_comments : ''));
        if ('' !== $text) {
            update_option('fs_checkout_classic_checkout', 'skipped');
            return;
        }
        wp_update_post(
            array(
                'ID'           => $page_id,
                'post_content' => "<!-- wp:shortcode -->\n[woocommerce_checkout]\n<!-- /wp:shortcode -->",
            )
        );
        update_option('fs_checkout_classic_checkout', 'yes');
    }

    /**
     * @param mixed $location Zone location.
     * @return bool
     */
    private static function location_is_pakistan($location) {
        $type = '';
        $code = '';
        if (is_object($location)) {
            $type = isset($location->type) ? (string) $location->type : '';
            $code = isset($location->code) ? (string) $location->code : '';
        } elseif (is_array($location)) {
            $type = isset($location['type']) ? (string) $location['type'] : '';
            $code = isset($location['code']) ? (string) $location['code'] : '';
        }
        return 'country' === $type && 'PK' === $code;
    }
}

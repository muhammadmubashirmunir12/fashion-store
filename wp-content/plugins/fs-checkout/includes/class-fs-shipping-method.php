<?php
/**
 * Native WooCommerce shipping method. Rates come from plugin settings.
 *
 * @package FashionStoreCheckout
 */

if (! defined('ABSPATH')) {
    exit;
}

class FS_Shipping_Pakistan extends WC_Shipping_Method {

    /**
     * One rate per package even if the method is added twice.
     *
     * @var array<string, bool>
     */
    private static $applied = array();

    /**
     * @param int $instance_id Zone instance.
     */
    public function __construct($instance_id = 0) {
        $this->id                 = 'fs_pk_delivery';
        $this->instance_id        = absint($instance_id);
        $this->method_title       = __('Pakistan delivery', 'fs-checkout');
        $this->method_description = __('Uses the city, province, and fallback charges from Checkout and WhatsApp settings.', 'fs-checkout');
        $this->supports           = array('shipping-zones', 'instance-settings', 'instance-settings-modal');
        $this->tax_status         = 'none';
        $this->init();
    }

    /**
     * @return void
     */
    public function init() {
        $this->instance_form_fields = array(
            'title' => array(
                'title'       => __('Fallback title', 'fs-checkout'),
                'type'        => 'text',
                'description' => __('Shown only when the matching zone has no label. Charges are not edited here.', 'fs-checkout'),
                'default'     => __('Delivery', 'fs-checkout'),
                'desc_tip'    => true,
            ),
        );
        $this->init_settings();
        $this->init_instance_settings();
        $this->title  = $this->get_option('title', __('Delivery', 'fs-checkout'));
        $this->enabled = 'yes';
    }

    /**
     * @param array<string, mixed> $package Shipping package.
     * @return bool
     */
    public function is_available($package) {
        $destination = $this->destination($package);
        $country     = isset($destination['country']) ? (string) $destination['country'] : '';
        if ('' !== $country && 'PK' !== $country) {
            return false;
        }
        return parent::is_available($package);
    }

    /**
     * @param array<string, mixed> $package Shipping package.
     * @return void
     */
    public function calculate_shipping($package = array()) {
        $destination = $this->destination($package);
        $country     = isset($destination['country']) ? (string) $destination['country'] : '';
        if ('' !== $country && 'PK' !== $country) {
            return;
        }

        $settings = FS_Checkout_Plugin::settings();
        $match    = fs_match_delivery_zone(
            isset($settings['zones']) && is_array($settings['zones']) ? $settings['zones'] : array(),
            isset($destination['city']) ? $destination['city'] : '',
            isset($destination['state']) ? $destination['state'] : ''
        );
        if (! $match) {
            return;
        }

        $subtotal  = fs_package_merchandise_total($package);
        $threshold = fs_free_shipping_threshold(isset($settings['free_shipping_threshold']) ? $settings['free_shipping_threshold'] : '');
        $cost      = fs_delivery_cost_for_subtotal($match['cost'], $subtotal, $threshold);
        $contents  = isset($package['contents']) && is_array($package['contents']) ? array_keys($package['contents']) : array();
        $hash      = md5((string) wp_json_encode(array($destination, $contents, $subtotal, $threshold)));
        if (isset(self::$applied[ $hash ])) {
            return;
        }
        self::$applied[ $hash ] = true;

        $label = $match['label'];
        if ('' === $label) {
            $label = $this->title ? $this->title : __('Delivery', 'fs-checkout');
        }

        $this->add_rate(
            array(
                'id'         => $this->get_rate_id(),
                'label'      => $label,
                'cost'       => $cost,
                'tax_status' => 'none',
                'package'    => $package,
            )
        );
    }

    /**
     * @param array<string, mixed> $package Shipping package.
     * @return array<string, mixed>
     */
    private function destination($package) {
        if (isset($package['destination']) && is_array($package['destination'])) {
            return $package['destination'];
        }
        return array();
    }
}

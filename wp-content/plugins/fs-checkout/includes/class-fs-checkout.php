<?php
/**
 * Classic and Store API checkout: fields, validation, and confirmation.
 *
 * @package FashionStoreCheckout
 */

if (! defined('ABSPATH')) {
    exit;
}

class FS_Checkout {

    /**
     * Prevents the gateway lookup from calling this filter again.
     *
     * @var bool
     */
    private static $resolving_cod = false;

    /**
     * @return void
     */
    public static function init() {
        add_filter('pre_option_woocommerce_enable_guest_checkout', array(__CLASS__, 'filter_guest_checkout'));
        add_filter('woocommerce_checkout_registration_required', array(__CLASS__, 'guest_can_place_order'));
        add_filter('option_woocommerce_cod_settings', array(__CLASS__, 'filter_cod_settings'));
        add_filter('woocommerce_available_payment_gateways', array(__CLASS__, 'payment_gateways'));
        add_filter('woocommerce_checkout_fields', array(__CLASS__, 'checkout_fields'));
        add_filter('woocommerce_checkout_coupon_message', array(__CLASS__, 'coupon_link_name'));
        add_filter('woocommerce_get_country_locale', array(__CLASS__, 'pakistan_locale'));
        add_filter('default_checkout_billing_country', array(__CLASS__, 'default_country'));
        add_filter('default_checkout_shipping_country', array(__CLASS__, 'default_country'));
        add_filter('woocommerce_customer_default_location', array(__CLASS__, 'default_country'));
        add_filter('woocommerce_countries_allowed_countries', array(__CLASS__, 'pakistan_only'));
        add_filter('woocommerce_countries_shipping_countries', array(__CLASS__, 'pakistan_only'));
        add_filter('woocommerce_checkout_posted_data', array(__CLASS__, 'posted_data'));
        add_action('woocommerce_after_checkout_billing_form', array(__CLASS__, 'honeypot_field'));
        add_action('woocommerce_after_checkout_validation', array(__CLASS__, 'validate_classic'), 10, 2);
        add_action('woocommerce_checkout_create_order', array(__CLASS__, 'prepare_order'), 20, 2);
        add_action('woocommerce_store_api_checkout_update_order_from_request', array(__CLASS__, 'validate_store_api'), 10, 2);
        add_filter('woocommerce_no_shipping_available_html', array(__CLASS__, 'no_shipping_message'));
        add_filter('woocommerce_cart_no_shipping_available_html', array(__CLASS__, 'no_shipping_message'));
        add_action('woocommerce_before_cart', array(__CLASS__, 'shipping_information'));
        add_action('woocommerce_before_checkout_form', array(__CLASS__, 'shipping_information'));
        add_action('woocommerce_before_checkout_billing_form', array(__CLASS__, 'saved_address_note'));
        add_action('woocommerce_before_thankyou', array(__CLASS__, 'confirmation_banner'));
        add_filter('woocommerce_thankyou_order_received_text', array(__CLASS__, 'confirmation_text'), 10, 2);
        add_filter('woocommerce_add_to_cart_fragments', array(__CLASS__, 'cart_fragments'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue'));
        add_filter('body_class', array(__CLASS__, 'body_class'));
        add_action('send_headers', array(__CLASS__, 'confirmation_headers'));
        add_filter('wp_robots', array(__CLASS__, 'confirmation_robots'));
    }

    /**
     * Let the visible coupon link text provide its accessible name.
     *
     * @param string $message WooCommerce coupon notice.
     * @return string
     */
    public static function coupon_link_name($message) {
        $html = new WP_HTML_Tag_Processor($message);
        if ($html->next_tag(array('tag_name' => 'A', 'class_name' => 'showcoupon'))) {
            $html->remove_attribute('aria-label');
        }
        return $html->get_updated_html();
    }

    /**
     * @return string|null
     */
    public static function filter_guest_checkout($pre) {
        $settings = FS_Checkout_Plugin::settings();
        if ('yes' === $settings['guest_checkout']) {
            return 'yes';
        }
        return $pre;
    }

    /**
     * @param bool $required Whether WooCommerce would require an account.
     * @return bool
     */
    public static function guest_can_place_order($required) {
        $settings = FS_Checkout_Plugin::settings();
        if ('yes' === $settings['guest_checkout']) {
            return false;
        }
        return $required;
    }

    /**
     * @param array<string, WC_Payment_Gateway>|mixed $gateways Gateways.
     * @return array<string, WC_Payment_Gateway>
     */
    public static function payment_gateways($gateways) {
        if (! is_array($gateways)) {
            $gateways = array();
        }
        $settings = FS_Checkout_Plugin::settings();
        if (! fs_bacs_is_configured($settings)) {
            unset($gateways['bacs']);
        }
        if ('yes' !== $settings['cod_enabled'] || isset($gateways['cod']) || self::$resolving_cod) {
            return $gateways;
        }
        if (! function_exists('WC') || ! is_callable(array(WC(), 'payment_gateways'))) {
            return $gateways;
        }
        self::$resolving_cod = true;
        $registry            = WC()->payment_gateways();
        $all                 = (is_object($registry) && is_callable(array($registry, 'payment_gateways'))) ? $registry->payment_gateways() : array();
        self::$resolving_cod = false;
        if (isset($all['cod']) && is_object($all['cod'])) {
            $all['cod']->enabled = 'yes';
            $gateways['cod']     = $all['cod'];
        }
        return $gateways;
    }

    /**
     * @param mixed $value COD settings.
     * @return mixed
     */
    public static function filter_cod_settings($value) {
        $settings = FS_Checkout_Plugin::settings();
        if ('yes' !== $settings['cod_enabled']) {
            return $value;
        }
        if (! is_array($value)) {
            $value = array();
        }
        $value['enabled']            = 'yes';
        $value['enable_for_methods'] = array();
        if (empty($value['title'])) {
            $value['title'] = 'Cash on Delivery';
        }
        return $value;
    }

    /**
     * @return string
     */
    public static function default_country() {
        return 'PK';
    }

    /**
     * @param array<string, string> $countries Countries.
     * @return array<string, string>
     */
    public static function pakistan_only($countries) {
        if (isset($countries['PK'])) {
            return array('PK' => $countries['PK']);
        }
        return array('PK' => 'Pakistan');
    }

    /**
     * @param array<string, array<string, array<string, mixed>>> $locale Country locale.
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function pakistan_locale($locale) {
        $locale['PK']['postcode']['required'] = false;
        $locale['PK']['postcode']['hidden']   = true;
        $locale['PK']['state']['required']    = false;
        $locale['PK']['state']['label']       = __('Province', 'fs-checkout');
        $locale['PK']['city']['required']     = true;
        $locale['PK']['phone']['required']    = true;
        $locale['PK']['phone']['label']       = __('Mobile number', 'fs-checkout');
        return $locale;
    }

    /**
     * @param array<string, array<string, array<string, mixed>>> $fields Checkout fields.
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function checkout_fields($fields) {
        unset($fields['billing']['billing_company'], $fields['billing']['billing_address_2'], $fields['billing']['billing_postcode']);
        unset($fields['shipping']['shipping_company'], $fields['shipping']['shipping_address_2'], $fields['shipping']['shipping_postcode']);

        $billing = array(
            'billing_first_name' => array(
                'label'        => __('First name', 'fs-checkout'),
                'priority'     => 10,
                'autocomplete' => 'given-name',
                'required'     => true,
            ),
            'billing_last_name'  => array(
                'label'        => __('Last name', 'fs-checkout'),
                'priority'     => 20,
                'autocomplete' => 'family-name',
                'required'     => true,
            ),
            'billing_phone'      => array(
                'label'        => __('Mobile number', 'fs-checkout'),
                'placeholder'  => '03XXXXXXXXX',
                'type'         => 'tel',
                'priority'     => 30,
                'autocomplete' => 'tel',
                'required'     => true,
                'class'        => array('form-row-wide'),
            ),
            'billing_email'      => array(
                'label'        => __('Email', 'fs-checkout'),
                'description'  => __('Used for the order receipt. It is not added to WhatsApp links.', 'fs-checkout'),
                'priority'     => 40,
                'autocomplete' => 'email',
                'required'     => true,
                'class'        => array('form-row-wide'),
            ),
            'billing_address_1'  => array(
                'label'        => __('Delivery address', 'fs-checkout'),
                'placeholder'  => __('House, street, and area', 'fs-checkout'),
                'priority'     => 50,
                'autocomplete' => 'street-address',
                'required'     => true,
                'class'        => array('form-row-wide'),
            ),
            'billing_city'       => array(
                'label'        => __('City', 'fs-checkout'),
                'priority'     => 60,
                'autocomplete' => 'address-level2',
                'required'     => true,
                'class'        => array('form-row-first'),
            ),
            'billing_state'      => array(
                'label'    => __('Province', 'fs-checkout'),
                'priority' => 70,
                'required' => false,
                'class'    => array('form-row-last'),
            ),
            'billing_country'    => array(
                'type'     => 'country',
                'label'    => __('Country', 'fs-checkout'),
                'priority' => 80,
                'required' => true,
                'class'    => array('fs-country-locked'),
                'default'  => 'PK',
            ),
        );

        foreach ($billing as $key => $changes) {
            if (! isset($fields['billing'][ $key ]) || ! is_array($fields['billing'][ $key ])) {
                $fields['billing'][ $key ] = array();
            }
            $fields['billing'][ $key ] = array_merge($fields['billing'][ $key ], $changes);
        }

        if (isset($fields['shipping']['shipping_state'])) {
            $fields['shipping']['shipping_state']['label']    = __('Province', 'fs-checkout');
            $fields['shipping']['shipping_state']['required'] = false;
        }
        if (isset($fields['shipping']['shipping_city'])) {
            $fields['shipping']['shipping_city']['required'] = true;
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $data Posted checkout data.
     * @return array<string, mixed>
     */
    public static function posted_data($data) {
        $data['billing_country']          = 'PK';
        $data['shipping_country']         = 'PK';
        $data['ship_to_different_address'] = 0;
        if (! empty($data['billing_phone'])) {
            $phone = fs_normalize_pk_phone($data['billing_phone']);
            if ('' !== $phone) {
                $data['billing_phone'] = $phone;
            }
        }
        unset($data['fs_leave_blank'], $data['fs_started']);
        return $data;
    }

    /**
     * @param WP_Checkout|mixed $checkout Checkout object.
     * @return void
     */
    public static function honeypot_field($checkout) {
        unset($checkout);
        $settings = FS_Checkout_Plugin::settings();
        echo '<p class="fs-hp-wrap" aria-hidden="true">';
        echo '<label for="fs_leave_blank">Leave this field blank</label>';
        echo '<input type="text" name="fs_leave_blank" id="fs_leave_blank" value="" tabindex="-1" autocomplete="off" />';
        echo '</p>';
        if ((int) $settings['min_seconds'] > 0) {
            echo '<input type="hidden" name="fs_started" value="" />';
        }
    }

    /**
     * @param array<string, mixed> $data   Posted data.
     * @param WP_Error             $errors Validation errors.
     * @return void
     */
    public static function validate_classic($data, $errors) {
        if (! is_a($errors, 'WP_Error')) {
            return;
        }
        $settings = FS_Checkout_Plugin::settings();
        if ('yes' === $settings['honeypot'] && fs_honeypot_tripped(self::post_value('fs_leave_blank'))) {
            $errors->add('fs_spam', __('We could not process this order. Please try again.', 'fs-checkout'));
            return;
        }
        if (fs_submission_is_too_fast(self::post_value('fs_started'), time(), (int) $settings['min_seconds'])) {
            $errors->add('fs_spam', __('Please check the form and place the order again.', 'fs-checkout'));
            return;
        }
        if (self::rate_limited($settings)) {
            $errors->add('fs_rate', __('Too many attempts. Please wait a few minutes and try again.', 'fs-checkout'));
            return;
        }
        self::add_field_errors($errors, self::fields_from_data($data));
        if (isset($data['billing_country']) && 'PK' !== $data['billing_country']) {
            $errors->add('billing_country', __('This store delivers within Pakistan.', 'fs-checkout'));
        }
    }

    /**
     * @param WC_Order|mixed            $order   Order.
     * @param WP_REST_Request|mixed     $request Store API request.
     * @return void
     */
    public static function validate_store_api($order, $request = null) {
        if (! is_a($order, 'WC_Order')) {
            return;
        }
        if ($request instanceof WP_REST_Request) {
            $route = (string) $request->get_route();
            if (false === strpos($route, '/checkout')) {
                return;
            }
        }
        if (! class_exists('Automattic\\WooCommerce\\StoreApi\\Exceptions\\RouteException')) {
            return;
        }

        $settings = FS_Checkout_Plugin::settings();
        if (self::rate_limited($settings)) {
            throw new Automattic\WooCommerce\StoreApi\Exceptions\RouteException('fs_checkout_rate_limit', __('Too many attempts. Please wait a few minutes and try again.', 'fs-checkout'), 400);
        }

        $errors = fs_validate_customer_fields(self::fields_from_order($order));
        if ($errors) {
            throw new Automattic\WooCommerce\StoreApi\Exceptions\RouteException('fs_checkout_invalid', $errors[0], 400);
        }
        if ('PK' !== $order->get_billing_country()) {
            throw new Automattic\WooCommerce\StoreApi\Exceptions\RouteException('fs_checkout_country', __('This store delivers within Pakistan.', 'fs-checkout'), 400);
        }
        self::apply_phone($order);
    }

    /**
     * @param WC_Order             $order Order.
     * @param array<string, mixed> $data  Posted data.
     * @return void
     */
    public static function prepare_order($order, $data) {
        unset($data);
        if (! is_a($order, 'WC_Order')) {
            return;
        }
        if (! $order->get_billing_country()) {
            $order->set_billing_country('PK');
        }
        if (! $order->get_shipping_country()) {
            $order->set_shipping_country('PK');
        }
        self::apply_phone($order);
    }

    /**
     * @param WC_Order $order Order.
     * @return void
     */
    private static function apply_phone($order) {
        $phone = fs_normalize_pk_phone($order->get_billing_phone());
        if ('' === $phone) {
            return;
        }
        $order->set_billing_phone($phone);
        if (is_callable(array($order, 'get_shipping_phone')) && is_callable(array($order, 'set_shipping_phone'))) {
            $shipping = fs_normalize_pk_phone($order->get_shipping_phone());
            $order->set_shipping_phone('' === $shipping ? $phone : $shipping);
        }
    }

    /**
     * @param WP_Error             $errors Error bag.
     * @param array<string, mixed> $fields Customer fields.
     * @return void
     */
    private static function add_field_errors($errors, array $fields) {
        foreach (fs_validate_customer_fields($fields) as $message) {
            $errors->add('fs_customer', $message);
        }
    }

    /**
     * @param array<string, mixed> $data Posted checkout data.
     * @return array<string, mixed>
     */
    private static function fields_from_data($data) {
        return array(
            'first_name' => isset($data['billing_first_name']) ? $data['billing_first_name'] : '',
            'last_name'  => isset($data['billing_last_name']) ? $data['billing_last_name'] : '',
            'phone'      => isset($data['billing_phone']) ? $data['billing_phone'] : '',
            'email'      => isset($data['billing_email']) ? $data['billing_email'] : '',
            'address'    => isset($data['billing_address_1']) ? $data['billing_address_1'] : '',
            'city'       => isset($data['billing_city']) ? $data['billing_city'] : '',
        );
    }

    /**
     * @param WC_Order $order Order.
     * @return array<string, mixed>
     */
    private static function fields_from_order($order) {
        return array(
            'first_name' => $order->get_billing_first_name(),
            'last_name'  => $order->get_billing_last_name(),
            'phone'      => $order->get_billing_phone(),
            'email'      => $order->get_billing_email(),
            'address'    => $order->get_billing_address_1(),
            'city'       => $order->get_billing_city(),
        );
    }

    /**
     * Counts attempts against a short-lived hash. The raw IP is not stored.
     *
     * @param array<string, mixed> $settings Plugin settings.
     * @return bool
     */
    private static function rate_limited(array $settings) {
        $limit  = (int) $settings['rate_limit'];
        $window = (int) $settings['rate_window'];
        $ip     = self::client_ip();
        $key    = 'fs_co_' . substr(hash_hmac('sha256', $ip, wp_salt('auth')), 0, 32);
        $now    = time();
        $data   = get_transient($key);
        if (! is_array($data) || empty($data['start']) || ($now - (int) $data['start']) > $window) {
            $data = array(
                'start' => $now,
                'count' => 0,
            );
        }
        $data['count'] = (int) $data['count'] + 1;
        $ttl           = max(1, $window - ($now - (int) $data['start']));
        set_transient($key, $data, $ttl);
        return (int) $data['count'] > $limit;
    }

    /**
     * @return string
     */
    private static function client_ip() {
        if (class_exists('WC_Geolocation')) {
            return (string) WC_Geolocation::get_ip_address();
        }
        return isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    }

    /**
     * @param string $key POST key.
     * @return string
     */
    private static function post_value($key) {
        if (! isset($_POST[ $key ])) {
            return '';
        }
        return sanitize_text_field(wp_unslash($_POST[ $key ]));
    }

    /**
     * @return string
     */
    public static function no_shipping_message() {
        return esc_html__('No delivery rate is set for this city yet. Check the city and province, or ask the store to add a charge for it.', 'fs-checkout');
    }

    /**
     * @param int $order_id Order ID.
     * @return void
     */
    public static function confirmation_banner($order_id) {
        $order = wc_get_order($order_id);
        if (! is_a($order, 'WC_Order')) {
            return;
        }
        $status   = function_exists('wc_get_order_status_name') ? wc_get_order_status_name($order->get_status()) : $order->get_status();
        $shipping = wp_strip_all_tags($order->get_shipping_to_display());
        echo '<section class="fs-order-confirmed">';
        echo '<h2>' . esc_html__('Order confirmed', 'fs-checkout') . '</h2>';
        echo '<p>';
        echo esc_html(
            sprintf(
                /* translators: 1: order number, 2: status name, 3: payment method title, 4: delivery charge */
                __('Order %1$s is %2$s. Payment: %3$s. Delivery: %4$s.', 'fs-checkout'),
                $order->get_order_number(),
                $status,
                $order->get_payment_method_title(),
                '' !== $shipping ? $shipping : __('not charged', 'fs-checkout')
            )
        );
        echo '</p>';
        self::confirmation_links($order);
        echo '</section>';
    }

    /**
     * Account history for the owner, or the secret key a guest needs for later tracking.
     *
     * @param WC_Order $order Order already shown on the confirmation page.
     * @return void
     */
    private static function confirmation_links($order) {
        $owner = (int) $order->get_user_id();
        if ($owner > 0 && (int) get_current_user_id() === $owner && function_exists('wc_get_account_endpoint_url')) {
            $history = wc_get_account_endpoint_url('orders');
            $view    = function_exists('wc_get_endpoint_url') ? wc_get_endpoint_url('view-order', $order->get_id(), wc_get_page_permalink('myaccount')) : $history;
            echo '<p><a href="' . esc_url($view) . '">' . esc_html__('View this order', 'fs-checkout') . '</a> ';
            echo '<a href="' . esc_url($history) . '">' . esc_html__('Order history', 'fs-checkout') . '</a></p>';
            echo '<p>' . esc_html__('You can order these items again from the order page.', 'fs-checkout') . '</p>';
            return;
        }

        $tracking = FS_Tracking::public_url();
        echo '<p>' . esc_html__('Save the order number, the email on this order, and the order key below. All three are required to check the status later, and they do not open anyone else\'s order.', 'fs-checkout') . '</p>';
        echo '<p><strong>' . esc_html__('Order key', 'fs-checkout') . '</strong> <code>' . esc_html($order->get_order_key()) . '</code></p>';
        if ('' !== $tracking) {
            echo '<p><a class="button fs-track-order" href="' . esc_url($tracking) . '" rel="nofollow noreferrer" referrerpolicy="no-referrer">' . esc_html__('Track this order', 'fs-checkout') . '</a></p>';
        }
    }

    /**
     * @return void
     */
    public static function shipping_information() {
        $settings  = FS_Checkout_Plugin::settings();
        $note      = isset($settings['shipping_info']) ? trim((string) $settings['shipping_info']) : '';
        $threshold = fs_free_shipping_threshold(isset($settings['free_shipping_threshold']) ? $settings['free_shipping_threshold'] : '');
        if ('' === $note && null === $threshold) {
            return;
        }
        echo '<section class="fs-shipping-info">';
        if ('' !== $note) {
            echo '<p>' . nl2br(esc_html($note)) . '</p>';
        }
        if (null !== $threshold && function_exists('wc_price')) {
            echo '<p>' . esc_html(
                sprintf(
                    /* translators: %s: order amount that qualifies for free delivery */
                    __('Free delivery applies when the merchandise total reaches %s.', 'fs-checkout'),
                    wp_strip_all_tags(wc_price($threshold))
                )
            ) . '</p>';
        }
        echo '</section>';
    }

    /**
     * @return void
     */
    public static function saved_address_note() {
        if (! is_user_logged_in()) {
            return;
        }
        echo '<p class="fs-saved-address">' . esc_html__('You are checking out with your account. This delivery address is saved for next time.', 'fs-checkout') . '</p>';
    }

    /**
     * Refresh the storefront cart link after an add-to-cart request.
     *
     * @param array<string, string> $fragments Cart fragments.
     * @return array<string, string>
     */
    public static function cart_fragments($fragments) {
        if (! is_array($fragments) || ! function_exists('gj_storefront_cart')) {
            return is_array($fragments) ? $fragments : array();
        }
        ob_start();
        gj_storefront_cart();
        $html = ob_get_clean();
        if (is_string($html) && false !== strpos($html, 'gj-storefront-cart')) {
            $fragments['a.gj-storefront-cart'] = $html;
        }
        return $fragments;
    }

    /**
     * @param string        $text  Default text.
     * @param WC_Order|null $order Order.
     * @return string
     */
    public static function confirmation_text($text, $order) {
        unset($text);
        if (is_a($order, 'WC_Order') && 'bacs' === $order->get_payment_method()) {
            return __('Thank you. Your order has been received. Complete the bank transfer using the instructions below. A receipt email is sent only if this site\'s mail is working.', 'fs-checkout');
        }
        return __('Thank you. Your order has been received and is ready for the store to review. Cash is collected when the order arrives. A receipt email is sent only if this site\'s mail is working.', 'fs-checkout');
    }

    /**
     * @return void
     */
    public static function enqueue() {
        $checkout = function_exists('is_checkout') && is_checkout();
        $account  = function_exists('is_account_page') && is_account_page();
        $cart     = function_exists('is_cart') && is_cart();
        $tracking = false;
        if (function_exists('is_page')) {
            $page_id  = (int) get_option('fs_checkout_tracking_page_id');
            $tracking = $page_id > 0 && is_page($page_id);
        }
        if (! $checkout && ! $account && ! $cart && ! $tracking) {
            return;
        }
        wp_enqueue_style('fs-checkout', FS_CHECKOUT_URL . 'assets/css/checkout.css', array(), FS_CHECKOUT_VERSION);
        if ($checkout) {
            wp_enqueue_script('fs-checkout', FS_CHECKOUT_URL . 'assets/js/checkout.js', array('jquery'), FS_CHECKOUT_VERSION, true);
        }
    }

    /**
     * @param array<int, string> $classes Body classes.
     * @return array<int, string>
     */
    public static function body_class($classes) {
        if (function_exists('is_checkout') && is_checkout()) {
            $classes[] = 'fs-checkout';
        }
        return $classes;
    }

    /**
     * Stop the order-key URL leaking through the Referer header.
     *
     * @return void
     */
    public static function confirmation_headers() {
        if (! function_exists('is_order_received_page') || ! is_order_received_page()) {
            return;
        }
        FS_Tracking::send_private_headers();
    }

    /**
     * @param array<string, bool|string> $robots Robots directives.
     * @return array<string, bool|string>
     */
    public static function confirmation_robots($robots) {
        if (function_exists('is_order_received_page') && is_order_received_page()) {
            $robots['noindex']  = true;
            $robots['nofollow'] = true;
        }
        return $robots;
    }
}

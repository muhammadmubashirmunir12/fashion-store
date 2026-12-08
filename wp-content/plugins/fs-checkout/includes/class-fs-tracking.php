<?php
/**
 * Guest order tracking. A match requires the order number, billing email, and order key.
 *
 * The response lists status, items, and total. It does not print the email, phone, or address.
 *
 * @package FashionStoreCheckout
 */

if (! defined('ABSPATH')) {
    exit;
}

class FS_Tracking {

    /**
     * @return void
     */
    public static function init() {
        add_shortcode('fs_order_tracking', array(__CLASS__, 'shortcode'));
        add_action('admin_init', array(__CLASS__, 'ensure_page'));
        add_filter('wp_robots', array(__CLASS__, 'robots'));
        add_action('send_headers', array(__CLASS__, 'headers'));
    }

    /**
     * Create the tracking page once. An existing page with this slug is left as it is.
     *
     * @return void
     */
    public static function ensure_page() {
        if (! function_exists('wp_insert_post')) {
            return;
        }
        $page_id = (int) get_option('fs_checkout_tracking_page_id');
        if ($page_id > 0 && 'trash' !== get_post_status($page_id)) {
            return;
        }
        $existing = get_page_by_path('order-tracking');
        if ($existing instanceof WP_Post) {
            update_option('fs_checkout_tracking_page_id', (int) $existing->ID);
            return;
        }
        $created = wp_insert_post(
            array(
                'post_title'   => 'Track your order',
                'post_name'    => 'order-tracking',
                'post_status'  => 'publish',
                'post_type'    => 'page',
                'post_content' => '[fs_order_tracking]',
            ),
            true
        );
        if (! is_wp_error($created) && (int) $created > 0) {
            update_option('fs_checkout_tracking_page_id', (int) $created);
        }
    }

    /**
     * @param array<string, bool|string> $robots Robots directives.
     * @return array<string, bool|string>
     */
    public static function robots($robots) {
        if (self::is_tracking_page()) {
            $robots['noindex']  = true;
            $robots['nofollow'] = true;
        }
        return $robots;
    }

    /**
     * @return void
     */
    public static function headers() {
        if (! self::is_tracking_page()) {
            return;
        }
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store, private, max-age=0');
    }

    /**
     * @return string
     */
    public static function shortcode() {
        if (! function_exists('wc_get_order')) {
            return '';
        }
        $result = self::lookup_from_post();
        ob_start();
        echo '<section class="fs-tracking">';
        echo '<h2>' . esc_html__('Track your order', 'fs-checkout') . '</h2>';
        echo '<p>' . esc_html__('Enter the order number, the email used at checkout, and the order key from your confirmation page. A mismatch returns the same message whether or not an order exists.', 'fs-checkout') . '</p>';
        if ('' !== $result['error']) {
            echo '<p class="fs-tracking-error" role="alert">' . esc_html($result['error']) . '</p>';
        }
        if (is_array($result['summary'])) {
            self::render_summary($result['summary']);
        }
        self::render_form();
        echo '</section>';
        return (string) ob_get_clean();
    }

    /**
     * Decide whether the supplied secrets match this order. Used by the form and by tests.
     *
     * @param WC_Order $order        Order.
     * @param string   $given_email  Typed email.
     * @param string   $given_key    Typed order key.
     * @param string   $given_number Typed order number.
     * @return bool
     */
    public static function authorize($order, $given_email, $given_key, $given_number) {
        if (! is_a($order, 'WC_Order')) {
            return false;
        }
        return fs_guest_can_track(
            $order->get_billing_email(),
            $given_email,
            $order->get_order_key(),
            $given_key,
            $order->get_order_number(),
            $given_number
        );
    }

    /**
     * @return array{error: string, summary: array<string, mixed>|null}
     */
    private static function lookup_from_post() {
        $empty = array(
            'error'   => '',
            'summary' => null,
        );
        if (! isset($_POST['fs_order_tracking_nonce'])) {
            return $empty;
        }
        $nonce = sanitize_text_field(wp_unslash($_POST['fs_order_tracking_nonce']));
        if (! wp_verify_nonce($nonce, 'fs_order_tracking')) {
            $empty['error'] = __('The form expired. Reload the page and try again.', 'fs-checkout');
            return $empty;
        }
        if (fs_honeypot_tripped(isset($_POST['fs_company_website']) ? wp_unslash($_POST['fs_company_website']) : '')) {
            $empty['error'] = __('Those details do not match an order.', 'fs-checkout');
            return $empty;
        }
        $settings = FS_Checkout_Plugin::settings();
        if (self::rate_limited($settings)) {
            $empty['error'] = __('Too many attempts. Please wait a few minutes and try again.', 'fs-checkout');
            return $empty;
        }

        $number = isset($_POST['fs_order_number']) ? sanitize_text_field(wp_unslash($_POST['fs_order_number'])) : '';
        $email  = isset($_POST['fs_order_email']) ? sanitize_email(wp_unslash($_POST['fs_order_email'])) : '';
        $key    = isset($_POST['fs_order_key']) ? sanitize_text_field(wp_unslash($_POST['fs_order_key'])) : '';
        $order  = self::find_order($number);
        if (! $order || ! self::authorize($order, $email, $key, $number)) {
            $empty['error'] = __('Those details do not match an order.', 'fs-checkout');
            return $empty;
        }

        $empty['summary'] = self::summary_for($order);
        return $empty;
    }

    /**
     * @param WC_Order $order Authorized order.
     * @return array<string, mixed>
     */
    private static function summary_for($order) {
        $items = array();
        foreach ($order->get_items() as $item) {
            if (! is_a($item, 'WC_Order_Item_Product')) {
                continue;
            }
            $items[] = array(
                'name'     => $item->get_name(),
                'quantity' => (int) $item->get_quantity(),
            );
        }
        $status = function_exists('wc_get_order_status_name') ? wc_get_order_status_name($order->get_status()) : $order->get_status();
        $date   = $order->get_date_created();
        return fs_tracking_public_summary(
            array(
                'number'  => $order->get_order_number(),
                'status'  => $status,
                'date'    => $date ? wc_format_datetime($date) : '',
                'total'   => wp_strip_all_tags($order->get_formatted_order_total()),
                'payment' => $order->get_payment_method_title(),
                'email'   => $order->get_billing_email(),
                'phone'   => $order->get_billing_phone(),
                'address' => $order->get_billing_address_1(),
                'items'   => $items,
            )
        );
    }

    /**
     * @param array<string, mixed> $summary Public summary.
     * @return void
     */
    private static function render_summary(array $summary) {
        echo '<dl class="fs-tracking-result">';
        echo '<dt>' . esc_html__('Order', 'fs-checkout') . '</dt><dd>' . esc_html((string) $summary['number']) . '</dd>';
        echo '<dt>' . esc_html__('Status', 'fs-checkout') . '</dt><dd>' . esc_html((string) $summary['status']) . '</dd>';
        echo '<dt>' . esc_html__('Date', 'fs-checkout') . '</dt><dd>' . esc_html((string) $summary['date']) . '</dd>';
        echo '<dt>' . esc_html__('Payment', 'fs-checkout') . '</dt><dd>' . esc_html((string) $summary['payment']) . '</dd>';
        echo '<dt>' . esc_html__('Total', 'fs-checkout') . '</dt><dd>' . esc_html((string) $summary['total']) . '</dd>';
        echo '</dl>';
        if (! empty($summary['items']) && is_array($summary['items'])) {
            echo '<ul class="fs-tracking-items">';
            foreach ($summary['items'] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                echo '<li>' . esc_html((string) $item['name']) . ' × ' . esc_html((string) $item['quantity']) . '</li>';
            }
            echo '</ul>';
        }
    }

    /**
     * @return void
     */
    private static function render_form() {
        echo '<form class="fs-tracking-form" method="post" action="">';
        wp_nonce_field('fs_order_tracking', 'fs_order_tracking_nonce');
        echo '<p class="fs-hp-wrap" aria-hidden="true"><label for="fs_company_website">Company website</label>';
        echo '<input type="text" name="fs_company_website" id="fs_company_website" value="" tabindex="-1" autocomplete="off" /></p>';
        echo '<p><label for="fs_order_number">' . esc_html__('Order number', 'fs-checkout') . '</label>';
        echo '<input class="input-text" type="text" name="fs_order_number" id="fs_order_number" inputmode="numeric" autocomplete="off" required maxlength="32" /></p>';
        echo '<p><label for="fs_order_email">' . esc_html__('Email', 'fs-checkout') . '</label>';
        echo '<input class="input-text" type="email" name="fs_order_email" id="fs_order_email" autocomplete="email" required maxlength="190" /></p>';
        echo '<p><label for="fs_order_key">' . esc_html__('Order key', 'fs-checkout') . '</label>';
        echo '<input class="input-text" type="text" name="fs_order_key" id="fs_order_key" autocomplete="off" required maxlength="190" /></p>';
        echo '<p><button type="submit" class="button">' . esc_html__('Check status', 'fs-checkout') . '</button></p>';
        echo '</form>';
    }

    /**
     * @param string $number Order number.
     * @return WC_Order|null
     */
    private static function find_order($number) {
        $number = fs_single_line($number);
        if (! preg_match('/^[A-Za-z0-9-]{1,32}$/', $number)) {
            return null;
        }
        $order_id = absint($number);
        if ($order_id <= 0) {
            return null;
        }
        $order = wc_get_order($order_id);
        if (! is_a($order, 'WC_Order')) {
            return null;
        }
        if (! fs_strings_match(fs_single_line($order->get_order_number()), $number)) {
            return null;
        }
        return $order;
    }

    /**
     * @param array<string, mixed> $settings Plugin settings.
     * @return bool
     */
    private static function rate_limited(array $settings) {
        $limit  = (int) $settings['rate_limit'];
        $window = (int) $settings['rate_window'];
        $ip     = class_exists('WC_Geolocation') ? (string) WC_Geolocation::get_ip_address() : '';
        if ('' === $ip && isset($_SERVER['REMOTE_ADDR'])) {
            $ip = (string) $_SERVER['REMOTE_ADDR'];
        }
        $key  = 'fs_tr_' . substr(hash_hmac('sha256', $ip, wp_salt('auth')), 0, 32);
        $now  = time();
        $data = get_transient($key);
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
     * @return bool
     */
    private static function is_tracking_page() {
        if (! function_exists('is_page')) {
            return false;
        }
        $page_id = (int) get_option('fs_checkout_tracking_page_id');
        return $page_id > 0 && is_page($page_id);
    }
}

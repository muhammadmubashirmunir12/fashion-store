<?php
/**
 * WooCommerce store checks for checkout, shipping, coupons, stock, and order access.
 *
 * Run only against a local throwaway database:
 * wp eval-file wp-content/plugins/fs-checkout/tests/run-store-tests.php
 *
 * Set FS_CHECKOUT_STORE_TESTS=1. The file refuses a public site URL.
 *
 * @package FashionStoreCheckout
 */

if (! defined('ABSPATH')) {
    if ('cli' === php_sapi_name()) {
        fwrite(STDERR, "Run this file with wp eval-file inside a local WordPress site.\n");
        exit(2);
    }
    exit;
}

if ('1' !== getenv('FS_CHECKOUT_STORE_TESTS')) {
    fwrite(STDERR, "Set FS_CHECKOUT_STORE_TESTS=1 to run the local store checks.\n");
    exit(2);
}

$host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
$local_host = in_array($host, array('localhost', '127.0.0.1'), true) || false !== strpos($host, '.local');
if (! $local_host) {
    fwrite(STDERR, "Refusing store checks on {$host}.\n");
    exit(2);
}

if (! class_exists('WooCommerce') || ! class_exists('FS_Checkout_Plugin')) {
    fwrite(STDERR, "WooCommerce and Fashion Store Checkout must both be active.\n");
    exit(1);
}

$GLOBALS['fs_store_failed'] = 0;
$GLOBALS['fs_store_mail_attempts'] = 0;

/**
 * @param bool   $condition Result.
 * @param string $message   Label.
 * @return void
 */
function fs_store_assert($condition, $message) {
    if ($condition) {
        echo "OK  {$message}\n";
        return;
    }
    $GLOBALS['fs_store_failed']++;
    fwrite(STDERR, "FAIL {$message}\n");
}

add_filter(
    'pre_wp_mail',
    static function ( $short_circuit, $atts ) {
        $GLOBALS['fs_store_mail_attempts']++;
        $GLOBALS['fs_store_mail_subject'] = isset($atts['subject']) ? (string) $atts['subject'] : '';
        return false;
    },
    10,
    2
);
add_filter('woocommerce_email_enabled_new_order', '__return_false');
add_filter('woocommerce_email_enabled_cancelled_order', '__return_false');
add_filter('woocommerce_email_enabled_customer_processing_order', '__return_false');
add_filter('woocommerce_email_enabled_customer_cancelled_order', '__return_false');
add_filter('woocommerce_email_enabled_customer_on_hold_order', '__return_false');
add_filter('woocommerce_email_enabled_customer_reset_password', '__return_false');

$created_products = array();
$created_users    = array();
$created_orders   = array();
$created_coupons  = array();
$previous_settings = get_option('fs_checkout_settings', array());
$previous_bacs     = get_option('woocommerce_bacs_settings', array());
$previous_accounts = get_option('woocommerce_bacs_accounts', array());

/**
 * @return void
 */
function fs_store_boot_cart() {
    if (null === WC()->session || ! is_a(WC()->session, 'WC_Session')) {
        WC()->session = new WC_Session_Handler();
        WC()->session->init();
    }
    if (null === WC()->customer || ! is_a(WC()->customer, 'WC_Customer')) {
        WC()->customer = new WC_Customer(get_current_user_id(), true);
    }
    WC()->cart = new WC_Cart();
    WC()->cart->get_cart();
    WC()->cart->empty_cart();
}

/**
 * @param string $city  City.
 * @param string $state State code.
 * @return void
 */
function fs_store_destination($city, $state) {
    WC()->customer->set_billing_country('PK');
    WC()->customer->set_shipping_country('PK');
    WC()->customer->set_billing_city($city);
    WC()->customer->set_shipping_city($city);
    WC()->customer->set_billing_state($state);
    WC()->customer->set_shipping_state($state);
    WC()->customer->set_billing_address_1('House 12 Street 4 Gulshan');
    WC()->customer->set_shipping_address_1('House 12 Street 4 Gulshan');
    WC()->customer->set_billing_postcode('');
    WC()->customer->set_shipping_postcode('');
    WC()->customer->save();
}

/**
 * @return array<int, string>
 */
function fs_store_gateway_ids() {
    $registry = WC()->payment_gateways();
    if (is_callable(array($registry, 'init'))) {
        $registry->init();
    }
    $available = $registry->get_available_payment_gateways();
    return array_map('strval', array_keys(is_array($available) ? $available : array()));
}

update_option('woocommerce_currency', 'PKR');
update_option('woocommerce_default_country', 'PK');
update_option('woocommerce_calc_taxes', 'no');

$settings = FS_Checkout_Plugin::settings();
foreach ($settings['zones'] as $index => $zone) {
    $settings['zones'][ $index ]['cost'] = (isset($zone['label']) && 'Karachi' === $zone['label']) ? '250' : '';
}
$settings['free_shipping_threshold'] = '';
$settings['shipping_info']           = 'Test delivery note for served cities only.';
$settings['cod_enabled']             = 'yes';
$settings['guest_checkout']          = 'yes';
$settings['accounts_enabled']        = 'yes';
$settings['coupons_enabled']         = 'yes';
$settings['bacs_enabled']            = 'no';
$settings['bacs_verified']           = 'no';
$settings['bacs_bank_name']          = '';
$settings['bacs_account_name']       = '';
$settings['bacs_account_number']     = '';
$settings['bacs_instructions']       = '';
$settings['whatsapp_number']         = '';
update_option('fs_checkout_settings', fs_checkout_sanitize_settings($settings));
FS_Checkout_Plugin::sync_core_payment_settings(FS_Checkout_Plugin::settings());
FS_Shipping::ensure_zone();
FS_Tracking::ensure_page();
if (class_exists('WC_Cache_Helper')) {
    WC_Cache_Helper::get_transient_version('shipping', true);
}

$cod_option = get_option('woocommerce_cod_settings', array());
$bacs_option = get_option('woocommerce_bacs_settings', array());
fs_store_assert(is_array($cod_option) && 'yes' === $cod_option['enabled'], 'cash on delivery stays enabled');
fs_store_assert(is_array($bacs_option) && 'no' === $bacs_option['enabled'], 'bank transfer stays disabled without a verified account');
fs_store_assert('yes' === get_option('woocommerce_enable_guest_checkout'), 'guest checkout is enabled');
fs_store_assert('yes' === get_option('woocommerce_enable_myaccount_registration'), 'account registration is enabled');
fs_store_assert('yes' === get_option('woocommerce_enable_coupons'), 'coupons are enabled');

$gateway_ids = fs_store_gateway_ids();
fs_store_assert(in_array('cod', $gateway_ids, true), 'cash on delivery is offered');
fs_store_assert(! in_array('bacs', $gateway_ids, true), 'bank transfer is not offered');

$product = new WC_Product_Simple();
$product->set_name('DEMONSTRATION lawn suit');
$product->set_status('publish');
$product->set_catalog_visibility('hidden');
$product->set_regular_price('800');
$product->set_virtual(false);
$product->set_manage_stock(true);
$product->set_stock_quantity(5);
$product->set_stock_status('instock');
$product->save();
$created_products[] = $product->get_id();

$sold_out = new WC_Product_Simple();
$sold_out->set_name('DEMONSTRATION sold out');
$sold_out->set_status('publish');
$sold_out->set_catalog_visibility('hidden');
$sold_out->set_regular_price('100');
$sold_out->set_manage_stock(true);
$sold_out->set_stock_quantity(0);
$sold_out->set_stock_status('outofstock');
$sold_out->save();
$created_products[] = $sold_out->get_id();

fs_store_boot_cart();
$blocked = WC()->cart->add_to_cart($sold_out->get_id(), 1);
fs_store_assert(false === $blocked && WC()->cart->is_empty(), 'unavailable stock is not added to the cart');

fs_store_destination('Karachi', 'SD');
$added = WC()->cart->add_to_cart($product->get_id(), 1);
WC()->cart->calculate_totals();
fs_store_assert(false !== $added, 'in-stock demonstration product can be added');
fs_store_assert(250.0 === (float) WC()->cart->get_shipping_total(), 'Karachi delivery charge is the configured 250');

$settings = FS_Checkout_Plugin::settings();
$settings['free_shipping_threshold'] = '500';
update_option('fs_checkout_settings', fs_checkout_sanitize_settings($settings));
if (class_exists('WC_Cache_Helper')) {
    WC_Cache_Helper::get_transient_version('shipping', true);
}
WC()->cart->calculate_totals();
fs_store_assert(0.0 === (float) WC()->cart->get_shipping_total(), 'free delivery applies once the merchandise total reaches the threshold');

$settings['free_shipping_threshold'] = '5000';
update_option('fs_checkout_settings', fs_checkout_sanitize_settings($settings));
if (class_exists('WC_Cache_Helper')) {
    WC_Cache_Helper::get_transient_version('shipping', true);
}
WC()->cart->calculate_totals();
fs_store_assert(250.0 === (float) WC()->cart->get_shipping_total(), 'zone charge returns when the order is under the threshold');

fs_store_destination('Quetta', 'BA');
if (class_exists('WC_Cache_Helper')) {
    WC_Cache_Helper::get_transient_version('shipping', true);
}
WC()->cart->calculate_totals();
$packages = WC()->shipping()->get_packages();
$rate_count = 0;
if (is_array($packages)) {
    foreach ($packages as $package) {
        if (isset($package['rates']) && is_array($package['rates'])) {
            $rate_count += count($package['rates']);
        }
    }
}
fs_store_assert(0 === $rate_count, 'an unsupported delivery area has no rate');

fs_store_destination('Karachi', 'SD');
if (class_exists('WC_Cache_Helper')) {
    WC_Cache_Helper::get_transient_version('shipping', true);
}
wc_clear_notices();
$invalid_coupon = WC()->cart->apply_coupon('fstest-missing');
fs_store_assert(false === $invalid_coupon, 'an unknown coupon is rejected');

$coupon = new WC_Coupon();
$coupon->set_code('fstest10');
$coupon->set_discount_type('percent');
$coupon->set_amount(10);
$coupon->save();
$created_coupons[] = $coupon->get_id();
wc_clear_notices();
$valid_coupon = WC()->cart->apply_coupon('fstest10');
WC()->cart->calculate_totals();
fs_store_assert(true === $valid_coupon && (float) WC()->cart->get_discount_total() > 0, 'a real coupon reduces the merchandise total');

$_POST['fs_leave_blank'] = 'bot';
$_POST['fs_started']     = '';
$spam = new WP_Error();
FS_Checkout::validate_classic(
    array(
        'billing_first_name' => 'Ayesha',
        'billing_last_name'  => 'Malik',
        'billing_phone'      => '03001234567',
        'billing_email'      => 'ayesha.fstest@example.com',
        'billing_address_1'  => 'House 12 Street 4 Gulshan',
        'billing_city'       => 'Karachi',
        'billing_country'    => 'PK',
    ),
    $spam
);
fs_store_assert($spam->get_error_message('fs_spam') !== '', 'a filled honeypot blocks the order');

$_POST['fs_leave_blank'] = '';
$invalid = new WP_Error();
FS_Checkout::validate_classic(
    array(
        'billing_first_name' => 'A',
        'billing_last_name'  => 'Malik',
        'billing_phone'      => '123',
        'billing_email'      => 'not-an-email',
        'billing_address_1'  => 'short',
        'billing_city'       => '',
        'billing_country'    => 'PK',
    ),
    $invalid
);
fs_store_assert($invalid->has_errors(), 'invalid customer details block the order');

$_POST['fs_leave_blank'] = '';
$valid = new WP_Error();
FS_Checkout::validate_classic(
    array(
        'billing_first_name' => 'Ayesha',
        'billing_last_name'  => 'Malik',
        'billing_phone'      => '03001234567',
        'billing_email'      => 'ayesha.fstest@example.com',
        'billing_address_1'  => 'House 12 Street 4 Gulshan',
        'billing_city'       => 'Karachi',
        'billing_country'    => 'PK',
    ),
    $valid
);
fs_store_assert(! $valid->has_errors(), 'valid guest details pass checkout validation');

$user_a = wp_insert_user(
    array(
        'user_login' => 'fstest_ayesha',
        'user_pass'  => wp_generate_password(24),
        'user_email' => 'ayesha.fstest@example.com',
        'role'       => 'customer',
    )
);
$user_b = wp_insert_user(
    array(
        'user_login' => 'fstest_other',
        'user_pass'  => wp_generate_password(24),
        'user_email' => 'other.fstest@example.com',
        'role'       => 'customer',
    )
);
fs_store_assert(! is_wp_error($user_a) && ! is_wp_error($user_b), 'two test customers were created');
if (! is_wp_error($user_a)) {
    $created_users[] = (int) $user_a;
}
if (! is_wp_error($user_b)) {
    $created_users[] = (int) $user_b;
}

if (! is_wp_error($user_a)) {
    $customer = new WC_Customer((int) $user_a);
    $customer->set_billing_first_name('Ayesha');
    $customer->set_billing_last_name('Malik');
    $customer->set_billing_address_1('House 12 Street 4 Gulshan');
    $customer->set_billing_city('Karachi');
    $customer->set_billing_state('SD');
    $customer->set_billing_country('PK');
    $customer->set_billing_phone('+92 300 1234567');
    $customer->set_billing_email('ayesha.fstest@example.com');
    FS_Accounts::save_delivery_address($customer, array());
    $customer->save();
    $saved = new WC_Customer((int) $user_a);
    fs_store_assert('Karachi' === $saved->get_shipping_city() && 'House 12 Street 4 Gulshan' === $saved->get_shipping_address_1(), 'the delivery address is saved on the customer');
    fs_store_assert('03001234567' === $saved->get_billing_phone() && '03001234567' === $saved->get_shipping_phone(), 'the account stores the mobile as 03XXXXXXXXX');
}

$order = wc_create_order(array('customer_id' => is_wp_error($user_a) ? 0 : (int) $user_a));
if ($order instanceof WC_Order) {
    $order->add_product(wc_get_product($product->get_id()), 1);
    $order->set_address(
        array(
            'first_name' => 'Ayesha',
            'last_name'  => 'Malik',
            'email'      => 'ayesha.fstest@example.com',
            'phone'      => '+92 300 1234567',
            'address_1'  => 'House 12 Street 4 Gulshan',
            'city'       => 'Karachi',
            'state'      => 'SD',
            'country'    => 'PK',
        ),
        'billing'
    );
    FS_Checkout::prepare_order($order, array());
    $order->set_payment_method('cod');
    $order->set_payment_method_title('Cash on Delivery');
    $order->set_currency('PKR');
    $order->calculate_totals();
    $order->update_status('processing', 'Local store test', true);
    $created_orders[] = $order->get_id();
    fs_store_assert('cod' === $order->get_payment_method() && 'processing' === $order->get_status(), 'a cash on delivery order is stored');
    fs_store_assert('03001234567' === $order->get_billing_phone(), 'the registered order stores the mobile as 03XXXXXXXXX');
    fs_store_assert((float) $order->get_total() > 0, 'the stored order has a total');

    if (! is_wp_error($user_b)) {
        wp_set_current_user((int) $user_b);
        fs_store_assert(! current_user_can('view_order', $order->get_id()), 'another customer cannot view the order');
    }
    if (! is_wp_error($user_a)) {
        wp_set_current_user((int) $user_a);
        fs_store_assert(current_user_can('view_order', $order->get_id()), 'the owning customer can view the order');
    }
    wp_set_current_user(0);

    fs_store_assert(! FS_Tracking::authorize($order, 'other.fstest@example.com', $order->get_order_key(), $order->get_order_number()), 'guest tracking rejects another email');
    fs_store_assert(! FS_Tracking::authorize($order, 'ayesha.fstest@example.com', 'wc_order_wrongkey1', $order->get_order_number()), 'guest tracking rejects a wrong key');
    fs_store_assert(FS_Tracking::authorize($order, 'ayesha.fstest@example.com', $order->get_order_key(), $order->get_order_number()), 'guest tracking accepts the order email and key');
    $summary = fs_tracking_public_summary(
        array(
            'number'  => $order->get_order_number(),
            'status'  => wc_get_order_status_name($order->get_status()),
            'date'    => 'test',
            'total'   => wp_strip_all_tags($order->get_formatted_order_total()),
            'payment' => $order->get_payment_method_title(),
            'email'   => $order->get_billing_email(),
            'phone'   => $order->get_billing_phone(),
            'address' => $order->get_billing_address_1(),
            'items'   => array(
                array(
                    'name'     => 'DEMONSTRATION lawn suit',
                    'quantity' => 1,
                ),
            ),
        )
    );
    fs_store_assert(! isset($summary['email']) && ! isset($summary['phone']) && ! isset($summary['address']), 'the tracking summary does not include personal data');

    $note_text = '';
    if (function_exists('wc_get_order_notes')) {
        foreach (wc_get_order_notes(array('order_id' => $order->get_id())) as $note) {
            $note_text .= is_object($note) && isset($note->content) ? (string) $note->content : '';
        }
    }
    fs_store_assert(false === strpos($note_text, $order->get_order_key()), 'order notes do not copy the order key');

    wp_set_current_user(is_wp_error($user_a) ? 0 : (int) $user_a);
    ob_start();
    FS_Checkout::confirmation_banner($order->get_id());
    $owner_html = (string) ob_get_clean();
    fs_store_assert(false !== strpos($owner_html, 'View this order'), 'the account owner gets the account order link');
    fs_store_assert(false === strpos($owner_html, 'Track this order'), 'the account owner does not get the guest tracking link');
    wp_set_current_user(0);
}

$stock_before = (int) wc_get_product($product->get_id())->get_stock_quantity();
$guest        = wc_create_order(array('customer_id' => 0));
if ($guest instanceof WC_Order) {
    $guest->add_product(wc_get_product($product->get_id()), 1);
    $guest->set_address(
        array(
            'first_name' => 'Ayesha',
            'last_name'  => 'Malik',
            'email'      => 'guest.fstest@example.com',
            'phone'      => '+92 0300 1234567',
            'address_1'  => 'House 12 Street 4 Gulshan',
            'city'       => 'Karachi',
            'state'      => 'SD',
            'country'    => 'PK',
        ),
        'billing'
    );
    $guest->set_payment_method('cod');
    $guest->set_payment_method_title('Cash on Delivery');
    $guest->set_currency('PKR');
    FS_Checkout::prepare_order($guest, array());
    $guest->calculate_totals();
    $guest->update_status('processing', 'Local store test', true);
    $created_orders[] = $guest->get_id();
    $guest            = wc_get_order($guest->get_id());
    fs_store_assert($guest instanceof WC_Order && 0 === (int) $guest->get_user_id(), 'a guest cash on delivery order has no account');
    fs_store_assert($guest instanceof WC_Order && 'cod' === $guest->get_payment_method(), 'the guest order uses cash on delivery');
    fs_store_assert($guest instanceof WC_Order && '03001234567' === $guest->get_billing_phone() && '03001234567' === $guest->get_shipping_phone(), 'the guest mobile is stored as 03XXXXXXXXX');
    $stock_held = (int) wc_get_product($product->get_id())->get_stock_quantity();
    fs_store_assert($stock_held === ($stock_before - 1), 'a processing order reduces stock');

    ob_start();
    FS_Checkout::confirmation_banner($guest->get_id());
    $guest_html = (string) ob_get_clean();
    fs_store_assert(false !== strpos($guest_html, 'Track this order'), 'the guest thank-you page links to tracking');
    preg_match_all('/href="([^"]*)"/', $guest_html, $hrefs);
    $hrefs = isset($hrefs[1]) && is_array($hrefs[1]) ? $hrefs[1] : array();
    $leaky = false;
    foreach ($hrefs as $href) {
        if (false !== strpos((string) $href, $guest->get_order_key()) || false !== strpos((string) $href, 'key=')) {
            $leaky = true;
        }
    }
    fs_store_assert(! $leaky, 'the tracking link does not carry the order key');

    $token   = FS_Tracking::issue_grant($guest->get_id());
    $payload = FS_Tracking::peek_grant($token);
    fs_store_assert(isset($payload['order_id']) && (int) $payload['order_id'] === (int) $guest->get_id() && ! isset($payload['order_key']) && ! isset($payload['email']), 'the tracking grant stores the order id only');
    fs_store_assert((int) $guest->get_id() === FS_Tracking::redeem_grant($token), 'the grant opens that guest order once');
    fs_store_assert(0 === FS_Tracking::redeem_grant($token), 'the grant cannot be used twice');

    $_GET['key']           = $guest->get_order_key();
    $_GET['fs_order_key']  = $guest->get_order_key();
    $_GET['fs_order_email'] = $guest->get_billing_email();
    unset($_POST['fs_order_tracking_nonce'], $_COOKIE['fs_track_grant']);
    $query_html = FS_Tracking::shortcode();
    fs_store_assert(false === strpos($query_html, 'fs-tracking-result') && false === strpos($query_html, $guest->get_order_key()), 'a query string cannot authorize tracking');
    unset($_GET['key'], $_GET['fs_order_key'], $_GET['fs_order_email']);

    $_POST['fs_order_tracking_nonce'] = wp_create_nonce('fs_order_tracking');
    $_POST['fs_company_website']      = '';
    $_POST['fs_order_number']         = $guest->get_order_number();
    $_POST['fs_order_email']          = 'other.fstest@example.com';
    $_POST['fs_order_key']            = $guest->get_order_key();
    $wrong_html = FS_Tracking::shortcode();
    fs_store_assert(false !== strpos($wrong_html, 'Those details do not match an order.'), 'the wrong email is rejected');
    $_POST['fs_order_email'] = $guest->get_billing_email();
    $_POST['fs_order_key']   = $guest->get_order_key();
    $match_html = FS_Tracking::shortcode();
    fs_store_assert(false !== strpos($match_html, 'fs-tracking-result') && false === strpos($match_html, $guest->get_billing_email()) && false === strpos($match_html, $guest->get_billing_phone()), 'the matching secrets show status without the email or mobile');

    ob_start();
    FS_WhatsApp::thankyou_button($guest->get_id());
    $hidden_wa = (string) ob_get_clean();
    fs_store_assert(false === strpos($hidden_wa, 'wa.me'), 'an empty business number hides the WhatsApp button');

    $wa_settings = FS_Checkout_Plugin::settings();
    $wa_settings['whatsapp_enabled']  = 'yes';
    $wa_settings['whatsapp_thankyou'] = 'yes';
    $wa_settings['whatsapp_number']   = '923211234567';
    update_option('fs_checkout_settings', fs_checkout_sanitize_settings($wa_settings));
    ob_start();
    FS_WhatsApp::thankyou_button($guest->get_id());
    $wa_html = (string) ob_get_clean();
    fs_store_assert(false !== strpos($wa_html, 'https://wa.me/923211234567'), 'WhatsApp uses fs_checkout_settings.whatsapp_number');
    fs_store_assert(false === strpos($wa_html, $guest->get_order_key()) && false === strpos($wa_html, $guest->get_billing_email()) && false === strpos($wa_html, '03001234567'), 'the WhatsApp link does not include the order key, email, or mobile');
    $wa_settings['whatsapp_number'] = '';
    update_option('fs_checkout_settings', fs_checkout_sanitize_settings($wa_settings));

    $guest->update_status('cancelled');
    $guest = wc_get_order($guest->get_id());
    $stock_after = (int) wc_get_product($product->get_id())->get_stock_quantity();
    fs_store_assert($guest instanceof WC_Order && 'cancelled' === $guest->get_status(), 'the guest order can be cancelled');
    fs_store_assert($stock_after === $stock_before, 'cancellation restores the stock');
    $cancelled = fs_tracking_public_summary(
        array(
            'number'  => $guest->get_order_number(),
            'status'  => wc_get_order_status_name($guest->get_status()),
            'date'    => 'test',
            'total'   => 'Rs 1',
            'payment' => 'Cash on Delivery',
            'email'   => $guest->get_billing_email(),
            'items'   => array(),
        )
    );
    fs_store_assert(false !== stripos((string) $cancelled['status'], 'cancel'), 'tracking can show a cancelled order');
}

$statuses = FS_Accounts::reorder_statuses(array('completed'));
fs_store_assert(in_array('processing', $statuses, true) && in_array('completed', $statuses, true), 'processing and completed orders can be ordered again');

$lost = function_exists('wc_get_account_endpoint_url') ? wc_get_account_endpoint_url('lost-password') : '';
fs_store_assert(is_string($lost) && false !== strpos($lost, 'lost-password'), 'password recovery uses the WooCommerce lost-password endpoint');
fs_store_assert(function_exists('retrieve_password'), 'password recovery can use WordPress retrieve_password');
$mailer = WC()->mailer();
$emails = $mailer->get_emails();
fs_store_assert(isset($emails['WC_Email_Customer_Processing_Order']) && isset($emails['WC_Email_Customer_Reset_Password']), 'order and password emails are registered');
fs_store_assert(0 === (int) $GLOBALS['fs_store_mail_attempts'], 'store checks did not send mail' . (isset($GLOBALS['fs_store_mail_subject']) ? ' (' . $GLOBALS['fs_store_mail_subject'] . ')' : ''));

$settings = FS_Checkout_Plugin::settings();
$settings['bacs_enabled']        = 'yes';
$settings['bacs_verified']       = 'yes';
$settings['bacs_bank_name']      = 'Habib Bank';
$settings['bacs_account_name']   = 'Garments Jewellery';
$settings['bacs_account_number'] = 'PK12HABB000011223344';
$settings['bacs_instructions']   = 'Use the order number as the payment reference.';
update_option('fs_checkout_settings', fs_checkout_sanitize_settings($settings));
FS_Checkout_Plugin::sync_core_payment_settings(FS_Checkout_Plugin::settings());
$enabled_bacs = get_option('woocommerce_bacs_settings', array());
$enabled_rows = get_option('woocommerce_bacs_accounts', array());
fs_store_assert(is_array($enabled_bacs) && 'yes' === $enabled_bacs['enabled'], 'a verified test account can enable native bank transfer in this database');
fs_store_assert(is_array($enabled_rows) && isset($enabled_rows[0]['account_number']) && 'PK12HABB000011223344' === $enabled_rows[0]['account_number'], 'the enabled account is the one supplied to the test');
$gateway_ids = fs_store_gateway_ids();
fs_store_assert(in_array('bacs', $gateway_ids, true) && in_array('cod', $gateway_ids, true), 'verified bank transfer is offered beside cash on delivery');

$settings['bacs_enabled']        = 'no';
$settings['bacs_verified']       = 'no';
$settings['bacs_account_number'] = '';
update_option('fs_checkout_settings', fs_checkout_sanitize_settings($settings));
FS_Checkout_Plugin::sync_core_payment_settings(FS_Checkout_Plugin::settings());
$disabled_bacs = get_option('woocommerce_bacs_settings', array());
fs_store_assert(is_array($disabled_bacs) && 'no' === $disabled_bacs['enabled'], 'clearing the account disables bank transfer again');
$gateway_ids = fs_store_gateway_ids();
fs_store_assert(! in_array('bacs', $gateway_ids, true) && in_array('cod', $gateway_ids, true), 'cash on delivery remains after bank transfer is turned off');

$tracking_id = (int) get_option('fs_checkout_tracking_page_id');
fs_store_assert($tracking_id > 0 && false !== strpos((string) get_post_field('post_content', $tracking_id), '[fs_order_tracking]'), 'guest tracking page exists');

$fixture_settings = FS_Checkout_Plugin::settings();
$fixture_settings['whatsapp_number'] = '923001112233';
update_option('fs_checkout_settings', fs_checkout_sanitize_settings($fixture_settings));
$cleared = FS_Checkout_Plugin::settings();
$raw_cleared = get_option('fs_checkout_settings', array());
fs_store_assert('' === $cleared['whatsapp_number'], 'reading settings drops the known WhatsApp test fixture');
fs_store_assert(is_array($raw_cleared) && isset($raw_cleared['whatsapp_number']) && '' === $raw_cleared['whatsapp_number'], 'the known WhatsApp test fixture is removed from storage');
$kept_settings = FS_Checkout_Plugin::settings();
$kept_settings['whatsapp_number'] = '923009876543';
update_option('fs_checkout_settings', fs_checkout_sanitize_settings($kept_settings));
$kept = FS_Checkout_Plugin::settings();
fs_store_assert('923009876543' === $kept['whatsapp_number'], 'a business number that is not the test fixture is kept');
$kept['whatsapp_number'] = '';
update_option('fs_checkout_settings', fs_checkout_sanitize_settings($kept));

$_POST['fs_order_tracking_nonce'] = wp_create_nonce('fs_order_tracking');
$_POST['fs_company_website']      = '';
$_POST['fs_order_number']         = '999999';
$_POST['fs_order_email']          = 'rate.fstest@example.com';
$_POST['fs_order_key']            = 'wc_order_ratekey1';
$limit_settings = FS_Checkout_Plugin::settings();
$limit_settings['rate_limit'] = 3;
update_option('fs_checkout_settings', fs_checkout_sanitize_settings($limit_settings));
$limited = false;
for ($attempt = 0; $attempt < 4; $attempt++) {
    $attempt_html = FS_Tracking::shortcode();
    if (false !== strpos($attempt_html, 'Too many attempts')) {
        $limited = true;
    }
}
fs_store_assert($limited, 'tracking attempts are rate limited');

foreach ($created_orders as $order_id) {
    $stored = wc_get_order($order_id);
    if ($stored instanceof WC_Order) {
        $stored->delete(true);
    }
}
foreach ($created_coupons as $coupon_id) {
    wp_delete_post($coupon_id, true);
}
foreach ($created_products as $product_id) {
    wp_delete_post($product_id, true);
}
foreach ($created_users as $user_id) {
    wp_delete_user($user_id);
}
if (is_array($previous_settings) && isset($previous_settings['whatsapp_number']) && fs_is_demo_whatsapp_number($previous_settings['whatsapp_number'])) {
    $previous_settings['whatsapp_number'] = '';
}
update_option('fs_checkout_settings', $previous_settings);
update_option('woocommerce_bacs_settings', $previous_bacs);
update_option('woocommerce_bacs_accounts', $previous_accounts);

if ((int) $GLOBALS['fs_store_failed'] > 0) {
    fwrite(STDERR, (int) $GLOBALS['fs_store_failed'] . " store checks failed\n");
    exit(1);
}

echo "All store checks passed\n";
exit(0);

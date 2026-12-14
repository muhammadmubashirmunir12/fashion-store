<?php
/**
 * CLI checks for validation, delivery matching, and WhatsApp privacy.
 */

if ( ! defined( 'ABSPATH' ) && 'cli' !== php_sapi_name() ) {
    exit;
}

require dirname(__DIR__) . '/includes/functions-pure.php';

$failed = 0;

/**
 * @param bool   $condition Result.
 * @param string $message   Label.
 * @return void
 */
function fs_assert($condition, $message) {
    global $failed;
    if ($condition) {
        echo "OK  {$message}\n";
        return;
    }
    $failed++;
    fwrite(STDERR, "FAIL {$message}\n");
}

fs_assert('03001234567' === fs_normalize_pk_phone('0300-1234567'), 'local mobile normalizes');
fs_assert('03001234567' === fs_normalize_pk_phone('(0300) 123 4567'), 'spaced local mobile normalizes');
fs_assert('03001234567' === fs_normalize_pk_phone('3001234567'), 'mobile without trunk zero normalizes');
fs_assert('03001234567' === fs_normalize_pk_phone('+92 300 1234567'), 'international mobile normalizes');
fs_assert('03001234567' === fs_normalize_pk_phone('+92 0300 1234567'), 'international mobile with trunk zero normalizes');
fs_assert('03001234567' === fs_normalize_pk_phone('00923001234567'), '00 prefix normalizes');
fs_assert('03001234567' === fs_normalize_pk_phone('0923001234567'), 'trunk zero before country code normalizes');
fs_assert('03001234567' === fs_normalize_pk_phone('923001234567'), 'country code without plus normalizes');
fs_assert('' === fs_normalize_pk_phone('02134567890'), 'landline rejected');
fs_assert('' === fs_normalize_pk_phone('030012345'), 'short mobile rejected');
fs_assert('' === fs_normalize_pk_phone('030012345678'), 'oversized local mobile rejected');
fs_assert('' === fs_normalize_pk_phone('+1 300 123 4567'), 'foreign mobile rejected');
fs_assert('' === fs_normalize_pk_phone('03000000000'), 'repeated digits rejected');
fs_assert('' === fs_normalize_pk_phone(''), 'empty phone rejected');

fs_assert(fs_is_valid_person_name('Fatima Khan'), 'english name accepted');
fs_assert(fs_is_valid_person_name('علی احمد'), 'urdu name accepted');
fs_assert(! fs_is_valid_person_name('Buy now http://spam.test'), 'link in name rejected');
fs_assert(fs_is_valid_address('House 12, Street 4, Gulshan'), 'address accepted');
fs_assert(! fs_is_valid_address('http://spam.test/offer'), 'link in address rejected');
fs_assert(fs_is_valid_city('Dera Ghazi Khan'), 'city accepted');
fs_assert(! fs_is_valid_city('Karachi 2'), 'digits in city rejected');

$valid = fs_validate_customer_fields(
    array(
        'first_name' => 'Ayesha',
        'last_name'  => 'Malik',
        'phone'      => '03001234567',
        'email'      => 'ayesha@example.com',
        'address'    => 'House 12, Street 4, Gulshan',
        'city'       => 'Karachi',
    )
);
fs_assert(array() === $valid, 'complete customer passes validation');
$invalid = fs_validate_customer_fields(
    array(
        'first_name' => 'A',
        'last_name'  => 'Malik',
        'phone'      => '123',
        'email'      => 'not-an-email',
        'address'    => 'short',
        'city'       => '',
    )
);
fs_assert(5 === count($invalid), 'incomplete customer returns five errors');

fs_assert(fs_honeypot_tripped('http://spam.test'), 'filled honeypot trips');
fs_assert(! fs_honeypot_tripped('  '), 'blank honeypot does not trip');
fs_assert(fs_submission_is_too_fast('1000000000', 1000000001, 3), 'fast submit rejected');
fs_assert(! fs_submission_is_too_fast('', 1000000100, 3), 'missing timestamp allowed');
fs_assert(fs_submission_is_too_fast('abc', 1000000100, 3), 'bad timestamp rejected');

$zones = array(
    array('label' => 'Karachi', 'cities' => 'Karachi', 'states' => '', 'cost' => '250', 'fallback' => 'no'),
    array('label' => 'Sindh (other cities)', 'cities' => '', 'states' => 'Sindh', 'cost' => '400', 'fallback' => 'no'),
    array('label' => 'Rest of Pakistan', 'cities' => '', 'states' => '', 'cost' => '500', 'fallback' => 'yes'),
);
$karachi = fs_match_delivery_zone($zones, ' karachi ', 'SD');
fs_assert(is_array($karachi) && 'Karachi' === $karachi['label'] && 250.0 === $karachi['cost'], 'city rate beats province rate');
$sukkur = fs_match_delivery_zone($zones, 'Sukkur', 'SD');
fs_assert(is_array($sukkur) && 'Sindh (other cities)' === $sukkur['label'] && 400.0 === $sukkur['cost'], 'province rate matches other cities');
$blank = fs_match_delivery_zone(
    array(
        array('label' => 'Karachi', 'cities' => 'Karachi', 'states' => '', 'cost' => '', 'fallback' => 'no'),
        array('label' => 'Rest of Pakistan', 'cities' => '', 'states' => '', 'cost' => '', 'fallback' => 'yes'),
    ),
    'Karachi',
    'SD'
);
fs_assert(null === $blank, 'blank costs are not hardcoded rates');
$free = fs_match_delivery_zone(
    array(
        array('label' => 'Rest of Pakistan', 'cities' => '', 'states' => '', 'cost' => '0', 'fallback' => 'yes'),
    ),
    'Quetta',
    'BA'
);
fs_assert(is_array($free) && 0.0 === $free['cost'], 'explicit zero is free delivery');
$negative = fs_match_delivery_zone(
    array(
        array('label' => 'Karachi', 'cities' => 'Karachi', 'states' => '', 'cost' => '-20', 'fallback' => 'no'),
    ),
    'Karachi',
    'SD'
);
fs_assert(null === $negative, 'negative cost ignored');

$defaults = fs_checkout_default_settings();
fs_assert('' === $defaults['whatsapp_number'], 'default business number is empty');
$costs = array();
foreach ($defaults['zones'] as $zone) {
    $costs[] = $zone['cost'];
}
fs_assert(array('') === array_values(array_unique($costs)), 'default delivery charges are empty');

$clean = fs_checkout_sanitize_settings(
    array(
        'whatsapp_number' => '+92 321 1234567',
        'number'          => '923001112233',
        'whatsapp_label'  => '<script>alert(1)</script> Order',
        'zones'           => array(
            array('label' => 'Lahore', 'cities' => 'Lahore', 'states' => 'Punjab', 'cost' => '180.50', 'fallback' => 'no'),
        ),
    )
);
fs_assert('923211234567' === $clean['whatsapp_number'], 'business number gains country code');
fs_assert(! isset($clean['number']), 'a stray number key is not a second WhatsApp setting');
$fixture = fs_checkout_settings_from_storage(array('whatsapp_number' => '923001112233', 'guest_checkout' => 'yes'));
fs_assert('' === $fixture['whatsapp_number'], 'known test fixture is not the business number');
$owner_number = fs_checkout_settings_from_storage(array('whatsapp_number' => '923211234567'));
fs_assert('923211234567' === $owner_number['whatsapp_number'], 'a different business number is kept');
fs_assert('' === fs_checkout_whatsapp_number(array('whatsapp_number' => '', 'number' => '923001112233')), 'only whatsapp_number is authoritative');
fs_assert(false === strpos($clean['whatsapp_label'], '<'), 'button label strips tags');
fs_assert('180.5' === $clean['zones'][0]['cost'], 'zone cost is stored from settings');
fs_assert('PB' === $clean['zones'][0]['states'], 'province name maps to WooCommerce code');

$message = fs_build_order_message(
    'Assalam o Alaikum, I would like to order:',
    array(
        array(
            'name'       => 'Lawn suit',
            'variation'  => 'Colour: Red, Size: M',
            'quantity'   => 2,
            'price'      => 'Rs 4,500',
        ),
    ),
    'Rs 9,000',
    'Rs 250'
);
fs_assert(false !== strpos($message, 'Lawn suit'), 'message has product name');
fs_assert(false !== strpos($message, 'Colour: Red, Size: M'), 'message has variation');
fs_assert(false !== strpos($message, 'x 2'), 'message has quantity');
fs_assert(false !== strpos($message, 'Rs 4,500'), 'message has price');
fs_assert(false === strpos($message, 'Street'), 'message builder has no address field');
fs_assert(false === strpos($message, '03001234567'), 'message builder has no customer phone');
fs_assert(false === strpos($message, 'wc_order_'), 'message builder has no order key');

$url = fs_whatsapp_url('923001112233', $message);
fs_assert('' !== $url && 0 === strpos($url, 'https://wa.me/923001112233?text='), 'wa.me link uses configured number');
$query = (string) parse_url($url, PHP_URL_QUERY);
parse_str($query, $params);
$text = isset($params['text']) ? $params['text'] : '';
fs_assert(false === strpos($text, 'House 12'), 'public url text has no address');
fs_assert(false !== strpos($text, 'Lawn suit'), 'public url text keeps the product');
fs_assert(false === strpos($url, "\n"), 'newline is encoded in the url');
fs_assert('' === fs_whatsapp_url('', $message), 'missing business number hides the link');
fs_assert('' === fs_whatsapp_url('923001112233', ''), 'empty message hides the link');

fs_assert(null === fs_free_shipping_threshold(''), 'blank free-delivery threshold stays off');
fs_assert(null === fs_free_shipping_threshold('0'), 'zero threshold does not make every order free');
fs_assert(null === fs_free_shipping_threshold('-5'), 'negative threshold is ignored');
fs_assert(1000.0 === fs_free_shipping_threshold('1000'), 'positive threshold is kept');
fs_assert(250.0 === fs_delivery_cost_for_subtotal(250, 999, 1000), 'below the threshold keeps the zone charge');
fs_assert(0.0 === fs_delivery_cost_for_subtotal(250, 1000, 1000), 'reaching the threshold zeroes the matched charge');
fs_assert(250.0 === fs_delivery_cost_for_subtotal(250, 5000, null), 'no threshold leaves the zone charge');
fs_assert(800.0 === fs_package_merchandise_total(array('contents' => array(array('line_total' => 500), array('line_total' => 300)))), 'merchandise total adds line totals');

$defaults = fs_checkout_default_settings();
fs_assert('no' === $defaults['bacs_enabled'] && '' === $defaults['bacs_account_number'], 'bank transfer defaults off with no account');
fs_assert(! fs_bacs_is_configured($defaults), 'default settings cannot enable bank transfer');
$held = fs_checkout_sanitize_settings(
    array(
        'bacs_enabled'        => 'yes',
        'bacs_verified'       => 'yes',
        'bacs_bank_name'      => 'Example Bank',
        'bacs_account_name'   => 'Shop Account',
        'bacs_account_number' => '00000000',
    )
);
fs_assert(! fs_bacs_is_configured($held), 'placeholder account stays disabled');
$verified = fs_checkout_sanitize_settings(
    array(
        'bacs_enabled'        => 'yes',
        'bacs_verified'       => 'no',
        'bacs_bank_name'      => 'Habib Bank',
        'bacs_account_name'   => 'Garments Jewellery',
        'bacs_account_number' => 'PK12HABB000011223344',
    )
);
fs_assert(! fs_bacs_is_configured($verified), 'unconfirmed account stays disabled');
$ready = fs_checkout_sanitize_settings(
    array(
        'bacs_enabled'        => 'yes',
        'bacs_verified'       => 'yes',
        'bacs_bank_name'      => 'Habib Bank',
        'bacs_account_name'   => 'Garments Jewellery',
        'bacs_account_number' => 'PK12 HABB 000011223344',
        'bacs_instructions'   => 'Use the order number.',
    )
);
fs_assert(fs_bacs_is_configured($ready), 'confirmed merchant account can be enabled');
fs_assert('PK12HABB000011223344' === $ready['bacs_account_number'], 'account number keeps only the characters the merchant entered');
$preserved = fs_prepare_bacs_storage(
    $defaults,
    array(
        'enabled'      => 'yes',
        'title'        => 'Direct bank transfer',
        'instructions' => 'Keep the existing note',
    ),
    array(
        array(
            'account_name'   => 'Existing',
            'account_number' => 'PK99KEEP9999',
            'bank_name'      => 'Keep Bank',
        ),
    )
);
fs_assert('no' === $preserved['settings']['enabled'], 'unverified bank transfer is forced off');
fs_assert('Direct bank transfer' === $preserved['settings']['title'], 'existing bank title is preserved');
fs_assert('Keep the existing note' === $preserved['settings']['instructions'], 'existing instructions stay until a verified account is saved');
fs_assert('PK99KEEP9999' === $preserved['accounts'][0]['account_number'], 'disabling bank transfer does not invent or replace an account');
$enabled = fs_prepare_bacs_storage($ready, array('enabled' => 'no', 'title' => ''), array());
fs_assert('yes' === $enabled['settings']['enabled'], 'verified account enables the native gateway setting');
fs_assert(1 === count($enabled['accounts']), 'only the verified account is written');
fs_assert('Use the order number.' === $enabled['settings']['instructions'], 'merchant instructions are stored');
$guest_off = fs_checkout_sanitize_settings(array('guest_checkout' => 'no', 'accounts_enabled' => 'no'));
fs_assert('yes' === $guest_off['accounts_enabled'], 'closing guest checkout keeps account registration available');

fs_assert(! fs_guest_can_track('a@example.com', 'b@example.com', 'wc_order_abcdefghij', 'wc_order_abcdefghij', '15', '15'), 'another email cannot track an order');
fs_assert(! fs_guest_can_track('a@example.com', 'a@example.com', 'wc_order_abcdefghij', 'wc_order_zzzzzzzzzz', '15', '15'), 'a wrong order key cannot track an order');
fs_assert(! fs_guest_can_track('a@example.com', 'a@example.com', 'wc_order_abcdefghij', 'wc_order_abcdefghij', '15', '16'), 'a wrong order number cannot track an order');
fs_assert(fs_guest_can_track('A@Example.com', 'a@example.com', 'wc_order_abcdefghij', 'wc_order_abcdefghij', '15', '15'), 'matching email, key, and number can track');
fs_assert(fs_tracking_inputs_are_shaped('15', 'a@example.com', 'wc_order_abcdefghij'), 'tracking input shape accepts the three secrets');
fs_assert(! fs_tracking_inputs_are_shaped('15', 'a@example.com', 'short'), 'a short order key is rejected before lookup');
fs_assert(! fs_tracking_inputs_are_shaped('../15', 'a@example.com', 'wc_order_abcdefghij'), 'an unsafe order number is rejected');
fs_assert(fs_is_tracking_grant(str_repeat('ab', 32)), 'a 64 character grant is recognized');
fs_assert(! fs_is_tracking_grant('wc_order_abcdefghij'), 'an order key is not a tracking grant');
$clean_url = fs_url_without_secrets('https://shop.test/order-tracking/?key=wc_order_abcdefghij&fs_order_email=a%40example.com&page=2');
fs_assert('https://shop.test/order-tracking/?page=2' === $clean_url, 'tracking secrets are removed from the public url');
fs_assert(false === strpos($clean_url, 'wc_order_'), 'the public tracking url has no order key');
fs_assert(! fs_account_can_view_order(4, 9), 'another customer cannot open the account order');
fs_assert(fs_account_can_view_order(9, 9), 'the customer can open their own order');
fs_assert(! fs_account_can_view_order(0, 9), 'a guest session is not an account view');
$view = fs_tracking_public_summary(
    array(
        'number'  => '15',
        'status'  => 'Processing',
        'date'    => '8 Dec 2026',
        'total'   => 'Rs 1,000',
        'payment' => 'Cash on Delivery',
        'email'   => 'secret@example.com',
        'phone'   => '03001234567',
        'address' => 'House 12, Street 4',
        'items'   => array(
            array(
                'name'     => 'Lawn suit',
                'quantity' => 1,
                'sku'      => 'HIDE-ME',
            ),
        ),
    )
);
fs_assert(! isset($view['email']) && ! isset($view['phone']) && ! isset($view['address']), 'tracking view omits personal data');
fs_assert('Lawn suit' === $view['items'][0]['name'] && 1 === $view['items'][0]['quantity'] && ! isset($view['items'][0]['sku']), 'tracking items keep name and quantity only');
fs_assert(! fs_strings_match('short', 'much-longer-value'), 'different secret lengths do not match');

if ($failed > 0) {
    fwrite(STDERR, "{$failed} failed\n");
    exit(1);
}

echo "All pure checks passed\n";

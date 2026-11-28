<?php
/**
 * CLI checks for validation, delivery matching, and WhatsApp privacy.
 */

if ('cli' !== php_sapi_name()) {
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
fs_assert('03001234567' === fs_normalize_pk_phone('+92 300 1234567'), 'international mobile normalizes');
fs_assert('03001234567' === fs_normalize_pk_phone('00923001234567'), '00 prefix normalizes');
fs_assert('' === fs_normalize_pk_phone('02134567890'), 'landline rejected');
fs_assert('' === fs_normalize_pk_phone('030012345'), 'short mobile rejected');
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
        'whatsapp_number' => '+92 300 1112233',
        'whatsapp_label'  => '<script>alert(1)</script> Order',
        'zones'           => array(
            array('label' => 'Lahore', 'cities' => 'Lahore', 'states' => 'Punjab', 'cost' => '180.50', 'fallback' => 'no'),
        ),
    )
);
fs_assert('923001112233' === $clean['whatsapp_number'], 'business number gains country code');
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

if ($failed > 0) {
    fwrite(STDERR, "{$failed} failed\n");
    exit(1);
}

echo "All pure checks passed\n";

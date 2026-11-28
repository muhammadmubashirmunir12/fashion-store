<?php
/**
 * Pure helpers for checkout validation, delivery matching, and WhatsApp links.
 *
 * This file does not read customer records and does not call WordPress.
 * Shipping charges and the business number are arguments, never constants.
 *
 * @package FashionStoreCheckout
 */

if (! defined('ABSPATH') && php_sapi_name() !== 'cli') {
    exit;
}

/**
 * Default options. Zone costs and the WhatsApp number are intentionally blank.
 *
 * @return array<string, mixed>
 */
function fs_checkout_default_settings() {
    return array(
        'guest_checkout'    => 'yes',
        'cod_enabled'       => 'yes',
        'whatsapp_enabled'  => 'yes',
        'whatsapp_number'   => '',
        'whatsapp_label'    => 'Order on WhatsApp',
        'whatsapp_intro'    => 'Assalam o Alaikum, I would like to order:',
        'whatsapp_product'  => 'yes',
        'whatsapp_cart'     => 'yes',
        'whatsapp_thankyou' => 'yes',
        'honeypot'          => 'yes',
        'rate_limit'        => 8,
        'rate_window'       => 600,
        'min_seconds'       => 3,
        'zones'             => array(
            array('label' => 'Karachi', 'cities' => 'Karachi', 'states' => '', 'cost' => '', 'fallback' => 'no'),
            array('label' => 'Lahore', 'cities' => 'Lahore', 'states' => '', 'cost' => '', 'fallback' => 'no'),
            array('label' => 'Islamabad and Rawalpindi', 'cities' => 'Islamabad, Rawalpindi', 'states' => '', 'cost' => '', 'fallback' => 'no'),
            array('label' => 'Faisalabad', 'cities' => 'Faisalabad', 'states' => '', 'cost' => '', 'fallback' => 'no'),
            array('label' => 'Multan', 'cities' => 'Multan', 'states' => '', 'cost' => '', 'fallback' => 'no'),
            array('label' => 'Peshawar', 'cities' => 'Peshawar', 'states' => '', 'cost' => '', 'fallback' => 'no'),
            array('label' => 'Quetta', 'cities' => 'Quetta', 'states' => '', 'cost' => '', 'fallback' => 'no'),
            array('label' => 'Hyderabad', 'cities' => 'Hyderabad', 'states' => '', 'cost' => '', 'fallback' => 'no'),
            array('label' => 'Punjab (other cities)', 'cities' => '', 'states' => 'PB', 'cost' => '', 'fallback' => 'no'),
            array('label' => 'Sindh (other cities)', 'cities' => '', 'states' => 'SD', 'cost' => '', 'fallback' => 'no'),
            array('label' => 'Islamabad Capital Territory (other)', 'cities' => '', 'states' => 'IS', 'cost' => '', 'fallback' => 'no'),
            array('label' => 'Khyber Pakhtunkhwa (other cities)', 'cities' => '', 'states' => 'KP', 'cost' => '', 'fallback' => 'no'),
            array('label' => 'Balochistan (other cities)', 'cities' => '', 'states' => 'BA', 'cost' => '', 'fallback' => 'no'),
            array('label' => 'Azad Kashmir', 'cities' => '', 'states' => 'JK', 'cost' => '', 'fallback' => 'no'),
            array('label' => 'Gilgit-Baltistan', 'cities' => '', 'states' => 'GB', 'cost' => '', 'fallback' => 'no'),
            array('label' => 'Rest of Pakistan', 'cities' => '', 'states' => '', 'cost' => '', 'fallback' => 'yes'),
        ),
    );
}

/**
 * @param mixed $stored Option value.
 * @return array<string, mixed>
 */
function fs_checkout_settings_from_storage($stored) {
    if (! is_array($stored) || array() === $stored) {
        $stored = fs_checkout_default_settings();
    }
    return fs_checkout_sanitize_settings($stored);
}

/**
 * WooCommerce state codes for Pakistan, with names a merchant might type.
 *
 * @return array<string, array<int, string>>
 */
function fs_pk_states() {
    return array(
        'JK' => array('JK', 'AZAD KASHMIR', 'AJK'),
        'GB' => array('GB', 'GILGIT-BALTISTAN', 'GILGIT BALTISTAN'),
        'IS' => array('IS', 'ISLAMABAD CAPITAL TERRITORY', 'ICT'),
        'KP' => array('KP', 'KPK', 'KHYBER PAKHTUNKHWA'),
        'PB' => array('PB', 'PUNJAB'),
        'SD' => array('SD', 'SINDH'),
        'BA' => array('BA', 'BALOCHISTAN'),
    );
}

/**
 * @param mixed $text Raw text.
 * @return string
 */
function fs_single_line($text) {
    $text = trim(preg_replace('/\s+/u', ' ', (string) $text));
    if (! is_string($text)) {
        return '';
    }
    return $text;
}

/**
 * @param mixed $text Raw text.
 * @param int   $max  Maximum characters.
 * @return string
 */
function fs_clamp_line($text, $max) {
    $text = fs_single_line(strip_tags((string) $text));
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $max, 'UTF-8');
    }
    return substr($text, 0, $max);
}

/**
 * @param mixed $value Place name.
 * @return string
 */
function fs_normalize_place_name($value) {
    $value = fs_single_line($value);
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($value, 'UTF-8');
    }
    return strtolower($value);
}

/**
 * @param string $token Uppercase token from a zone setting.
 * @return string State code or empty.
 */
function fs_state_code_from_token($token) {
    $token = strtoupper(trim((string) $token));
    if ('' === $token) {
        return '';
    }
    foreach (fs_pk_states() as $code => $aliases) {
        if (in_array($token, $aliases, true)) {
            return $code;
        }
    }
    return '';
}

/**
 * @param mixed $raw Comma-separated state codes or names.
 * @return array<int, string>
 */
function fs_state_keys($raw) {
    $parts = preg_split('/[,|]+/', (string) $raw);
    if (! is_array($parts)) {
        return array();
    }
    $keys = array();
    foreach ($parts as $part) {
        $code = fs_state_code_from_token($part);
        if ('' !== $code && ! in_array($code, $keys, true)) {
            $keys[] = $code;
        }
    }
    return $keys;
}

/**
 * @param mixed $raw Comma-separated cities.
 * @return array<int, string>
 */
function fs_city_keys($raw) {
    $parts = preg_split('/[,|]+/', (string) $raw);
    if (! is_array($parts)) {
        return array();
    }
    $keys = array();
    foreach ($parts as $part) {
        $city = fs_normalize_place_name($part);
        if ('' !== $city && ! in_array($city, $keys, true)) {
            $keys[] = $city;
        }
    }
    return $keys;
}

/**
 * Blank and non-numeric costs are not rates. Zero is a real free-delivery rate.
 *
 * @param mixed $zone Zone row.
 * @return float|null
 */
function fs_zone_cost($zone) {
    if (! is_array($zone) || ! isset($zone['cost'])) {
        return null;
    }
    $raw = trim((string) $zone['cost']);
    if ('' === $raw || ! is_numeric($raw)) {
        return null;
    }
    $cost = (float) $raw;
    if ($cost < 0) {
        return null;
    }
    return $cost;
}

/**
 * @param float $cost Non-negative amount.
 * @return string
 */
function fs_format_cost($cost) {
    $formatted = number_format((float) $cost, 2, '.', '');
    $trimmed   = rtrim(rtrim($formatted, '0'), '.');
    return '' === $trimmed ? '0' : $trimmed;
}

/**
 * City rows win over province rows. Fallback is last.
 *
 * @param array<int, mixed> $zones  Sanitized zones.
 * @param mixed             $city   Customer city.
 * @param mixed             $state  WooCommerce state code.
 * @return array{label: string, cost: float}|null
 */
function fs_match_delivery_zone(array $zones, $city, $state) {
    $city_key    = fs_normalize_place_name($city);
    $state_key   = strtoupper(trim((string) $state));
    $state_match = null;
    $fallback    = null;

    foreach ($zones as $zone) {
        if (! is_array($zone)) {
            continue;
        }
        $cost = fs_zone_cost($zone);
        if (null === $cost) {
            continue;
        }
        $is_fallback = isset($zone['fallback']) && 'yes' === $zone['fallback'];
        if ($is_fallback) {
            if (null === $fallback) {
                $fallback = fs_public_zone($zone, $cost);
            }
            continue;
        }
        $cities = fs_city_keys(isset($zone['cities']) ? $zone['cities'] : '');
        if ($cities) {
            if ('' !== $city_key && in_array($city_key, $cities, true)) {
                return fs_public_zone($zone, $cost);
            }
            continue;
        }
        $states = fs_state_keys(isset($zone['states']) ? $zone['states'] : '');
        if (null === $state_match && $states && '' !== $state_key && in_array($state_key, $states, true)) {
            $state_match = fs_public_zone($zone, $cost);
        }
    }

    if (null !== $state_match) {
        return $state_match;
    }
    return $fallback;
}

/**
 * @param array<string, mixed> $zone Zone row.
 * @param float                $cost Matched cost.
 * @return array{label: string, cost: float}
 */
function fs_public_zone(array $zone, $cost) {
    $label = fs_single_line(isset($zone['label']) ? $zone['label'] : '');
    if ('' === $label) {
        $label = 'Delivery';
    }
    return array(
        'label' => $label,
        'cost'  => (float) $cost,
    );
}

/**
 * @param mixed $raw Phone as typed.
 * @return string Local 03XXXXXXXXX or empty when invalid.
 */
function fs_normalize_pk_phone($raw) {
    $digits = preg_replace('/\D+/', '', (string) $raw);
    if (! is_string($digits) || '' === $digits) {
        return '';
    }
    if (0 === strpos($digits, '0092')) {
        $digits = substr($digits, 4);
    }
    if (0 === strpos($digits, '92') && 12 === strlen($digits)) {
        $digits = substr($digits, 2);
    }
    if (10 === strlen($digits) && '3' === $digits[0]) {
        $digits = '0' . $digits;
    }
    if (! preg_match('/^03[0-9]{9}$/', $digits)) {
        return '';
    }
    $subscriber = substr($digits, 2);
    if (preg_match('/^(\d)\1+$/', $subscriber)) {
        return '';
    }
    return $digits;
}

/**
 * @param mixed $number Business number from settings.
 * @return string Digits for wa.me, or empty.
 */
function fs_whatsapp_number($number) {
    $digits = preg_replace('/\D+/', '', (string) $number);
    if (! is_string($digits) || '' === $digits) {
        return '';
    }
    if (0 === strpos($digits, '00')) {
        $digits = substr($digits, 2);
    }
    if (11 === strlen($digits) && '0' === $digits[0]) {
        $digits = '92' . substr($digits, 1);
    }
    if (10 === strlen($digits) && '3' === $digits[0]) {
        $digits = '92' . $digits;
    }
    if (! preg_match('/^[1-9][0-9]{7,14}$/', $digits)) {
        return '';
    }
    return $digits;
}

/**
 * @param mixed $name Person name.
 * @return bool
 */
function fs_is_valid_person_name($name) {
    $name = fs_single_line($name);
    $length = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
    if ($length < 2 || $length > 80) {
        return false;
    }
    if (preg_match('/\d/u', $name) || preg_match('/https?:|www\./i', $name)) {
        return false;
    }
    return (bool) preg_match("/^[\\p{L}\\p{M} .'-]+$/u", $name);
}

/**
 * @param mixed $address Delivery address.
 * @return bool
 */
function fs_is_valid_address($address) {
    $address = trim((string) $address);
    $length  = function_exists('mb_strlen') ? mb_strlen($address, 'UTF-8') : strlen($address);
    if ($length < 8 || $length > 200) {
        return false;
    }
    if (preg_match('/https?:|www\.|<script|<\/\s*script/i', $address)) {
        return false;
    }
    return (bool) preg_match('/\p{L}/u', $address);
}

/**
 * @param mixed $city City name.
 * @return bool
 */
function fs_is_valid_city($city) {
    $city   = fs_single_line($city);
    $length = function_exists('mb_strlen') ? mb_strlen($city, 'UTF-8') : strlen($city);
    if ($length < 2 || $length > 60) {
        return false;
    }
    return (bool) preg_match("/^[\\p{L}\\p{M} .'-]+$/u", $city);
}

/**
 * @param mixed $email Email address.
 * @return bool
 */
function fs_is_valid_email($email) {
    return false !== filter_var(trim((string) $email), FILTER_VALIDATE_EMAIL);
}

/**
 * @param array<string, mixed> $fields first_name, last_name, phone, address, city, email.
 * @return array<int, string>
 */
function fs_validate_customer_fields(array $fields) {
    $errors = array();
    if (! fs_is_valid_person_name(isset($fields['first_name']) ? $fields['first_name'] : '')) {
        $errors[] = 'Enter your first name using letters only.';
    }
    if (! fs_is_valid_person_name(isset($fields['last_name']) ? $fields['last_name'] : '')) {
        $errors[] = 'Enter your last name using letters only.';
    }
    if ('' === fs_normalize_pk_phone(isset($fields['phone']) ? $fields['phone'] : '')) {
        $errors[] = 'Enter a valid Pakistan mobile number, for example 03XXXXXXXXX.';
    }
    if (! fs_is_valid_email(isset($fields['email']) ? $fields['email'] : '')) {
        $errors[] = 'Enter a valid email address for the order receipt.';
    }
    if (! fs_is_valid_address(isset($fields['address']) ? $fields['address'] : '')) {
        $errors[] = 'Enter a delivery address with the house, street, and area.';
    }
    if (! fs_is_valid_city(isset($fields['city']) ? $fields['city'] : '')) {
        $errors[] = 'Enter the city name.';
    }
    return $errors;
}

/**
 * @param mixed $value Honeypot value.
 * @return bool
 */
function fs_honeypot_tripped($value) {
    return '' !== trim((string) $value);
}

/**
 * Missing timestamp is allowed so a phone browser without JavaScript can still order.
 * A present but impossible timestamp is rejected.
 *
 * @param mixed $started     Posted unix time.
 * @param int   $now         Current unix time.
 * @param int   $min_seconds Minimum fill time.
 * @return bool
 */
function fs_submission_is_too_fast($started, $now, $min_seconds) {
    $min_seconds = (int) $min_seconds;
    if ($min_seconds <= 0) {
        return false;
    }
    $raw = trim((string) $started);
    if ('' === $raw) {
        return false;
    }
    if (! preg_match('/^[0-9]{10,12}$/', $raw)) {
        return true;
    }
    $started_at = (int) $raw;
    $now        = (int) $now;
    if ($started_at > ($now + 120)) {
        return true;
    }
    if (($now - $started_at) > 86400) {
        return true;
    }
    return ($now - $started_at) < $min_seconds;
}

/**
 * Product lines only. There is no parameter for name, phone, or address.
 *
 * @param mixed               $intro    Shop-defined introduction.
 * @param array<int, mixed>   $lines    name, variation, quantity, price.
 * @param mixed               $total    Optional total text.
 * @param mixed               $delivery Optional delivery text.
 * @return string
 */
function fs_build_order_message($intro, array $lines, $total = '', $delivery = '') {
    $chunks = array();
    $intro  = fs_single_line($intro);
    if ('' !== $intro) {
        $chunks[] = $intro;
    }
    foreach ($lines as $line) {
        if (! is_array($line)) {
            continue;
        }
        $name = fs_single_line(isset($line['name']) ? $line['name'] : '');
        if ('' === $name) {
            continue;
        }
        $variation = fs_single_line(isset($line['variation']) ? $line['variation'] : '');
        $quantity  = isset($line['quantity']) ? (int) $line['quantity'] : 1;
        if ($quantity < 1) {
            $quantity = 1;
        }
        $price = fs_single_line(isset($line['price']) ? $line['price'] : '');
        $row   = $name;
        if ('' !== $variation) {
            $row .= ' (' . $variation . ')';
        }
        $row .= ' x ' . $quantity;
        if ('' !== $price) {
            $row .= ' - ' . $price;
        }
        $chunks[] = $row;
    }
    $delivery = fs_single_line($delivery);
    if ('' !== $delivery) {
        $chunks[] = 'Delivery: ' . $delivery;
    }
    $total = fs_single_line($total);
    if ('' !== $total) {
        $chunks[] = 'Total: ' . $total;
    }
    return implode("\n", $chunks);
}

/**
 * @param mixed $number  Business number.
 * @param mixed $message Product message.
 * @return string
 */
function fs_whatsapp_url($number, $message) {
    $digits  = fs_whatsapp_number($number);
    $message = (string) $message;
    if ('' === $digits || '' === trim($message)) {
        return '';
    }
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
}

/**
 * @param mixed $input Raw settings.
 * @return array<string, mixed>
 */
function fs_checkout_sanitize_settings($input) {
    $defaults = fs_checkout_default_settings();
    if (! is_array($input)) {
        $input = array();
    }
    $yes_no = function ($key) use ($input, $defaults) {
        if (! isset($input[ $key ])) {
            return $defaults[ $key ];
        }
        return ('yes' === $input[ $key ]) ? 'yes' : 'no';
    };

    $settings                      = array();
    $settings['guest_checkout']    = $yes_no('guest_checkout');
    $settings['cod_enabled']       = $yes_no('cod_enabled');
    $settings['whatsapp_enabled']  = $yes_no('whatsapp_enabled');
    $settings['whatsapp_product']  = $yes_no('whatsapp_product');
    $settings['whatsapp_cart']     = $yes_no('whatsapp_cart');
    $settings['whatsapp_thankyou'] = $yes_no('whatsapp_thankyou');
    $settings['honeypot']          = $yes_no('honeypot');
    $settings['whatsapp_number']   = fs_whatsapp_number(isset($input['whatsapp_number']) ? $input['whatsapp_number'] : '');

    $label = fs_clamp_line(isset($input['whatsapp_label']) ? $input['whatsapp_label'] : '', 60);
    $settings['whatsapp_label'] = '' === $label ? $defaults['whatsapp_label'] : $label;
    $settings['whatsapp_intro'] = fs_clamp_line(isset($input['whatsapp_intro']) ? $input['whatsapp_intro'] : '', 300);

    $limit = isset($input['rate_limit']) ? (int) $input['rate_limit'] : (int) $defaults['rate_limit'];
    $settings['rate_limit'] = max(3, min(30, $limit));
    $window = isset($input['rate_window']) ? (int) $input['rate_window'] : (int) $defaults['rate_window'];
    $settings['rate_window'] = max(60, min(3600, $window));
    $minimum = isset($input['min_seconds']) ? (int) $input['min_seconds'] : (int) $defaults['min_seconds'];
    $settings['min_seconds'] = max(0, min(30, $minimum));

    $settings['zones'] = array();
    $zones             = isset($input['zones']) && is_array($input['zones']) ? $input['zones'] : array();
    foreach ($zones as $zone) {
        if (count($settings['zones']) >= 40 || ! is_array($zone)) {
            continue;
        }
        $cost  = fs_zone_cost($zone);
        $clean = array(
            'label'    => fs_clamp_line(isset($zone['label']) ? $zone['label'] : '', 80),
            'cities'   => fs_clamp_line(isset($zone['cities']) ? $zone['cities'] : '', 500),
            'states'   => implode(', ', fs_state_keys(isset($zone['states']) ? $zone['states'] : '')),
            'cost'     => null === $cost ? '' : fs_format_cost($cost),
            'fallback' => (isset($zone['fallback']) && ('yes' === $zone['fallback'] || '1' === (string) $zone['fallback'])) ? 'yes' : 'no',
        );
        if ('' === $clean['label'] && '' === $clean['cities'] && '' === $clean['states'] && '' === $clean['cost']) {
            continue;
        }
        $settings['zones'][] = $clean;
    }

    return $settings;
}

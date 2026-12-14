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
        'accounts_enabled'  => 'yes',
        'coupons_enabled'   => 'yes',
        'cod_enabled'       => 'yes',
        'free_shipping_threshold' => '',
        'shipping_info'     => '',
        'bacs_enabled'      => 'no',
        'bacs_verified'     => 'no',
        'bacs_bank_name'    => '',
        'bacs_account_name' => '',
        'bacs_account_number' => '',
        'bacs_instructions' => '',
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
    $settings = fs_checkout_sanitize_settings($stored);
    if (fs_is_demo_whatsapp_number(isset($settings['whatsapp_number']) ? $settings['whatsapp_number'] : '')) {
        $settings['whatsapp_number'] = '';
    }
    return $settings;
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
 * @param mixed $text Raw note.
 * @param int   $max  Maximum characters.
 * @return string
 */
function fs_clamp_note($text, $max) {
    $text = strip_tags((string) $text);
    $text = str_replace(array("\r\n", "\r"), "\n", $text);
    $text = preg_replace("/[ \t]+/u", ' ', $text);
    if (! is_string($text)) {
        return '';
    }
    $text = trim($text);
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $max, 'UTF-8');
    }
    return substr($text, 0, $max);
}

/**
 * @param mixed $text Text.
 * @return int
 */
function fs_text_length($text) {
    $text = (string) $text;
    if (function_exists('mb_strlen')) {
        return (int) mb_strlen($text, 'UTF-8');
    }
    return strlen($text);
}

/**
 * Empty or non-positive values disable the threshold. They do not make delivery free.
 *
 * @param mixed $raw Threshold.
 * @return string
 */
function fs_sanitize_threshold($raw) {
    $raw = trim((string) $raw);
    if ('' === $raw || ! is_numeric($raw)) {
        return '';
    }
    $value = (float) $raw;
    if ($value <= 0) {
        return '';
    }
    return fs_format_cost($value);
}

/**
 * @param mixed $raw Threshold setting.
 * @return float|null
 */
function fs_free_shipping_threshold($raw) {
    $clean = fs_sanitize_threshold($raw);
    if ('' === $clean) {
        return null;
    }
    return (float) $clean;
}

/**
 * A matching zone charge stays in place until the merchandise total reaches the threshold.
 *
 * @param float      $cost      Zone charge.
 * @param float      $subtotal  Merchandise total.
 * @param float|null $threshold Free-delivery threshold, or null when unset.
 * @return float
 */
function fs_delivery_cost_for_subtotal($cost, $subtotal, $threshold) {
    $cost = (float) $cost;
    if ($cost < 0) {
        $cost = 0.0;
    }
    if (null === $threshold) {
        return $cost;
    }
    if (((float) $subtotal + 0.00001) >= (float) $threshold) {
        return 0.0;
    }
    return $cost;
}

/**
 * @param array<string, mixed> $package Shipping package.
 * @return float
 */
function fs_package_merchandise_total(array $package) {
    $total    = 0.0;
    $contents = isset($package['contents']) && is_array($package['contents']) ? $package['contents'] : array();
    foreach ($contents as $item) {
        if (! is_array($item)) {
            continue;
        }
        $total += isset($item['line_total']) ? (float) $item['line_total'] : 0.0;
    }
    return $total;
}

/**
 * Equal-length comparison that stays valid on PHP 8 when the lengths differ.
 *
 * @param string $left  Stored value.
 * @param string $right Supplied value.
 * @return bool
 */
function fs_strings_match($left, $right) {
    $left  = (string) $left;
    $right = (string) $right;
    if ('' === $left || strlen($left) !== strlen($right)) {
        return false;
    }
    return hash_equals($left, $right);
}

/**
 * @param mixed $left  Stored email.
 * @param mixed $right Supplied email.
 * @return bool
 */
function fs_emails_match($left, $right) {
    $left  = strtolower(trim((string) $left));
    $right = strtolower(trim((string) $right));
    if (strlen($left) > 190 || strlen($right) > 190) {
        return false;
    }
    return fs_strings_match($left, $right);
}

/**
 * Shape check before an order lookup. A failure is the same outcome as a mismatch.
 *
 * @param mixed $number Order number.
 * @param mixed $email  Email.
 * @param mixed $key    Order key.
 * @return bool
 */
function fs_tracking_inputs_are_shaped($number, $email, $key) {
    $number = fs_single_line($number);
    $email  = strtolower(trim((string) $email));
    $key    = trim((string) $key);
    if (! preg_match('/^[A-Za-z0-9-]{1,32}$/', $number)) {
        return false;
    }
    if (strlen($email) > 190 || ! fs_is_valid_email($email)) {
        return false;
    }
    if (! preg_match('/^[A-Za-z0-9_]{10,190}$/', $key)) {
        return false;
    }
    return true;
}

/**
 * Short-lived thank-you grant. This is not an order key.
 *
 * @param mixed $token Presented token.
 * @return bool
 */
function fs_is_tracking_grant($token) {
    return 1 === preg_match('/^[a-f0-9]{64}$/', (string) $token);
}

/**
 * Drop tracking secrets from a URL so a link, cache, or referrer cannot carry them.
 *
 * @param mixed $url Absolute URL.
 * @return string
 */
function fs_url_without_secrets($url) {
    $url   = trim((string) $url);
    $parts = parse_url($url);
    if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return '';
    }
    if (! preg_match('/\Ahttps?\z/i', (string) $parts['scheme'])) {
        return '';
    }
    $query = array();
    if (! empty($parts['query'])) {
        parse_str((string) $parts['query'], $query);
        if (! is_array($query)) {
            $query = array();
        }
        foreach (array('key', 'order_key', 'fs_order_key', 'fs_order_email', 'fs_order_number', 'email') as $secret) {
            unset($query[ $secret ]);
        }
    }
    $rebuilt = $parts['scheme'] . '://' . $parts['host'];
    if (! empty($parts['port'])) {
        $rebuilt .= ':' . (int) $parts['port'];
    }
    $rebuilt .= isset($parts['path']) ? (string) $parts['path'] : '/';
    if ($query) {
        $rebuilt .= '?' . http_build_query($query);
    }
    return $rebuilt;
}

/**
 * Guest tracking needs the order number, the billing email, and the secret order key.
 * An account login is a separate check and is never implied by a mismatched user id.
 *
 * @param mixed $order_email   Billing email.
 * @param mixed $given_email   Typed email.
 * @param mixed $order_key     WooCommerce order key.
 * @param mixed $given_key     Typed order key.
 * @param mixed $order_number  Order number.
 * @param mixed $given_number  Typed order number.
 * @return bool
 */
function fs_guest_can_track($order_email, $given_email, $order_key, $given_key, $order_number, $given_number) {
    if (! fs_emails_match($order_email, $given_email)) {
        return false;
    }
    $order_key = trim((string) $order_key);
    $given_key = trim((string) $given_key);
    if (strlen($order_key) < 10 || strlen($order_key) > 190 || ! fs_strings_match($order_key, $given_key)) {
        return false;
    }
    $order_number = fs_single_line($order_number);
    $given_number = fs_single_line($given_number);
    if ('' === $order_number || strlen($order_number) > 32 || ! fs_strings_match($order_number, $given_number)) {
        return false;
    }
    return true;
}

/**
 * @param int $viewer_id Logged-in user.
 * @param int $owner_id  Customer on the order.
 * @return bool
 */
function fs_account_can_view_order($viewer_id, $owner_id) {
    $viewer_id = (int) $viewer_id;
    $owner_id  = (int) $owner_id;
    return $viewer_id > 0 && $owner_id > 0 && $viewer_id === $owner_id;
}

/**
 * Fields safe to print after a successful tracking check.
 * Email, phone, and address keys on the input are dropped.
 *
 * @param array<string, mixed> $row Order facts.
 * @return array<string, mixed>
 */
function fs_tracking_public_summary(array $row) {
    $items = array();
    if (isset($row['items']) && is_array($row['items'])) {
        foreach ($row['items'] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $name = fs_single_line(isset($item['name']) ? $item['name'] : '');
            if ('' === $name) {
                continue;
            }
            $quantity = isset($item['quantity']) ? (int) $item['quantity'] : 1;
            if ($quantity < 1) {
                $quantity = 1;
            }
            if ($quantity > 999) {
                $quantity = 999;
            }
            $items[] = array(
                'name'     => $name,
                'quantity' => $quantity,
            );
        }
    }

    return array(
        'number'  => fs_single_line(isset($row['number']) ? $row['number'] : ''),
        'status'  => fs_single_line(isset($row['status']) ? $row['status'] : ''),
        'date'    => fs_single_line(isset($row['date']) ? $row['date'] : ''),
        'total'   => fs_single_line(isset($row['total']) ? $row['total'] : ''),
        'payment' => fs_single_line(isset($row['payment']) ? $row['payment'] : ''),
        'items'   => $items,
    );
}

/**
 * Rejects blank, repeated, and placeholder account numbers.
 *
 * @param mixed $bank   Bank name.
 * @param mixed $holder Account title.
 * @param mixed $number Account number or IBAN.
 * @return bool
 */
function fs_is_merchant_account($bank, $holder, $number) {
    $bank   = fs_single_line($bank);
    $holder = fs_single_line($holder);
    $number = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $number));
    if (fs_text_length($bank) < 3 || fs_text_length($bank) > 80) {
        return false;
    }
    if (fs_text_length($holder) < 3 || fs_text_length($holder) > 80) {
        return false;
    }
    if (! preg_match('/^[A-Z0-9]{8,34}$/', $number)) {
        return false;
    }
    if (preg_match('/^(.)\1+$/', $number)) {
        return false;
    }
    $blocked = array('00000000', '11111111', '12345678', '123456789', '01234567', '99999999');
    if (in_array($number, $blocked, true)) {
        return false;
    }
    $haystack = strtoupper($bank . ' ' . $holder . ' ' . $number);
    if (preg_match('/EXAMPLE|CHANGEME|PLACEHOLDER|XXXX|YOUR BANK|YOUR ACCOUNT|TODO/', $haystack)) {
        return false;
    }
    return true;
}

/**
 * Bank transfer stays off unless the merchant enabled it and confirmed a real account.
 *
 * @param array<string, mixed> $settings Plugin settings.
 * @return bool
 */
function fs_bacs_is_configured(array $settings) {
    if ('yes' !== (isset($settings['bacs_enabled']) ? $settings['bacs_enabled'] : 'no')) {
        return false;
    }
    if ('yes' !== (isset($settings['bacs_verified']) ? $settings['bacs_verified'] : 'no')) {
        return false;
    }
    return fs_is_merchant_account(
        isset($settings['bacs_bank_name']) ? $settings['bacs_bank_name'] : '',
        isset($settings['bacs_account_name']) ? $settings['bacs_account_name'] : '',
        isset($settings['bacs_account_number']) ? $settings['bacs_account_number'] : ''
    );
}

/**
 * Updates the native WooCommerce bank-transfer option without inventing an account.
 * Unknown keys on the existing gateway settings are copied through.
 *
 * @param array<string, mixed> $settings          Plugin settings.
 * @param mixed                $current_settings  woocommerce_bacs_settings.
 * @param mixed                $current_accounts  woocommerce_bacs_accounts.
 * @return array{settings: array<string, mixed>, accounts: array<int, mixed>}
 */
function fs_prepare_bacs_storage(array $settings, $current_settings, $current_accounts) {
    if (! is_array($current_settings)) {
        $current_settings = array();
    }
    if (! is_array($current_accounts)) {
        $current_accounts = array();
    }
    $next = $current_settings;
    if (! fs_bacs_is_configured($settings)) {
        $next['enabled'] = 'no';
        return array(
            'settings' => $next,
            'accounts' => $current_accounts,
        );
    }

    $next['enabled'] = 'yes';
    if (empty($next['title'])) {
        $next['title'] = 'Bank transfer';
    }
    $instructions = trim((string) (isset($settings['bacs_instructions']) ? $settings['bacs_instructions'] : ''));
    if ('' === $instructions) {
        $instructions = 'Transfer the order total to the account below and use the order number as the payment reference.';
    }
    $next['instructions'] = $instructions;
    $next['description']  = $instructions;
    $account              = array(
        'account_name'   => fs_single_line($settings['bacs_account_name']),
        'account_number' => strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $settings['bacs_account_number'])),
        'bank_name'      => fs_single_line($settings['bacs_bank_name']),
        'sort_code'      => '',
        'iban'           => '',
        'bic'            => '',
    );

    return array(
        'settings' => $next,
        'accounts' => array($account),
    );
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
 * Accept local and international Pakistani mobiles and store one local form.
 *
 * 03001234567, 3001234567, 923001234567, +92 300 1234567, +92 0300 1234567,
 * 0092 300 1234567, and 0923001234567 all become 03XXXXXXXXX.
 * Landlines, other countries, short numbers, and repeated subscriber digits are empty.
 *
 * @param mixed $raw Phone as typed.
 * @return string Local 03XXXXXXXXX or empty when invalid.
 */
function fs_normalize_pk_phone($raw) {
    $digits = preg_replace('/\D+/', '', (string) $raw);
    if (! is_string($digits) || '' === $digits || strlen($digits) > 15) {
        return '';
    }
    if (0 === strpos($digits, '00')) {
        $digits = substr($digits, 2);
    }
    if (13 === strlen($digits) && 0 === strpos($digits, '092')) {
        $digits = substr($digits, 1);
    }
    if (0 === strpos($digits, '92')) {
        $national = substr($digits, 2);
        if (11 === strlen($national) && '0' === $national[0]) {
            $digits = $national;
        } elseif (10 === strlen($national) && '3' === $national[0]) {
            $digits = '0' . $national;
        } else {
            return '';
        }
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
 * The repository's WhatsApp example is not an owner number.
 *
 * @param mixed $number Candidate business number.
 * @return bool
 */
function fs_is_demo_whatsapp_number($number) {
    return '923001112233' === fs_whatsapp_number($number);
}

/**
 * Business number for wa.me. Only fs_checkout_settings.whatsapp_number is authoritative.
 *
 * @param array<string, mixed> $settings Plugin settings.
 * @return string
 */
function fs_checkout_whatsapp_number(array $settings) {
    if (! isset($settings['whatsapp_number']) || fs_is_demo_whatsapp_number($settings['whatsapp_number'])) {
        return '';
    }
    return fs_whatsapp_number($settings['whatsapp_number']);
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
    $settings['accounts_enabled']  = $yes_no('accounts_enabled');
    $settings['coupons_enabled']   = $yes_no('coupons_enabled');
    $settings['cod_enabled']       = $yes_no('cod_enabled');
    if ('no' === $settings['guest_checkout']) {
        $settings['accounts_enabled'] = 'yes';
    }
    $settings['free_shipping_threshold'] = fs_sanitize_threshold(isset($input['free_shipping_threshold']) ? $input['free_shipping_threshold'] : $defaults['free_shipping_threshold']);
    $settings['shipping_info']           = fs_clamp_note(isset($input['shipping_info']) ? $input['shipping_info'] : $defaults['shipping_info'], 800);
    $settings['bacs_enabled']            = $yes_no('bacs_enabled');
    $settings['bacs_verified']           = $yes_no('bacs_verified');
    $settings['bacs_bank_name']          = fs_clamp_line(isset($input['bacs_bank_name']) ? $input['bacs_bank_name'] : '', 80);
    $settings['bacs_account_name']       = fs_clamp_line(isset($input['bacs_account_name']) ? $input['bacs_account_name'] : '', 80);
    $account_number                      = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) (isset($input['bacs_account_number']) ? $input['bacs_account_number'] : '')));
    $settings['bacs_account_number']     = substr($account_number, 0, 34);
    $settings['bacs_instructions']       = fs_clamp_note(isset($input['bacs_instructions']) ? $input['bacs_instructions'] : '', 800);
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

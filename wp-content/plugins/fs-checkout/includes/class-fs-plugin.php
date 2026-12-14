<?php
/**
 * Plugin bootstrap, activation, and configuration notices.
 *
 * @package FashionStoreCheckout
 */

if (! defined('ABSPATH')) {
    exit;
}

class FS_Checkout_Plugin {

    /**
     * Load checkout features after WooCommerce.
     *
     * @return void
     */
    public static function boot() {
        if (! class_exists('WooCommerce')) {
            add_action('admin_notices', array(__CLASS__, 'notice_woocommerce_required'));
            return;
        }

        require_once FS_CHECKOUT_DIR . 'includes/class-fs-admin.php';
        require_once FS_CHECKOUT_DIR . 'includes/class-fs-checkout.php';
        require_once FS_CHECKOUT_DIR . 'includes/class-fs-shipping.php';
        require_once FS_CHECKOUT_DIR . 'includes/class-fs-whatsapp.php';
        require_once FS_CHECKOUT_DIR . 'includes/class-fs-privacy.php';
        require_once FS_CHECKOUT_DIR . 'includes/class-fs-accounts.php';
        require_once FS_CHECKOUT_DIR . 'includes/class-fs-tracking.php';

        FS_Admin::init();
        FS_Checkout::init();
        FS_Shipping::init();
        FS_WhatsApp::init();
        FS_Privacy::init();
        FS_Accounts::init();
        FS_Tracking::init();

        add_filter('plugin_action_links_' . plugin_basename(FS_CHECKOUT_FILE), array(__CLASS__, 'action_links'));
        add_action('admin_notices', array(__CLASS__, 'notice_configuration'));
    }

    /**
     * Seed options without writing a business number or a delivery charge.
     *
     * @return void
     */
    public static function activate() {
        if (null === get_option('fs_checkout_settings', null)) {
            add_option('fs_checkout_settings', fs_checkout_default_settings());
        }
        if ('yes' !== get_option('fs_checkout_installed')) {
            $country = (string) get_option('woocommerce_default_country');
            if ('' === $country || 'US' === $country || 'US:CA' === $country) {
                update_option('woocommerce_default_country', 'PK');
            }
            update_option('fs_checkout_installed', 'yes');
        }
        if (class_exists('WooCommerce')) {
            self::sync_core_payment_settings(self::settings());
        }
        if (class_exists('FS_Tracking')) {
            FS_Tracking::ensure_page();
        }
        update_option('fs_checkout_needs_setup', 'yes');
    }

    /**
     * @return array<string, mixed>
     */
    public static function settings() {
        $stored   = get_option('fs_checkout_settings', array());
        $settings = fs_checkout_settings_from_storage($stored);
        self::remove_demo_whatsapp_number($stored);
        return $settings;
    }

    /**
     * Delete only the known test business number. Any other saved number stays.
     *
     * @param mixed $stored Raw option value.
     * @return void
     */
    private static function remove_demo_whatsapp_number($stored) {
        static $busy = false;
        if ($busy || ! is_array($stored) || ! isset($stored['whatsapp_number'])) {
            return;
        }
        if (! fs_is_demo_whatsapp_number($stored['whatsapp_number'])) {
            return;
        }
        $busy = true;
        $stored['whatsapp_number'] = '';
        update_option('fs_checkout_settings', fs_checkout_sanitize_settings($stored));
        $busy = false;
    }

    /**
     * Keep native WooCommerce accounts, coupons, Cash on Delivery, and bank transfer aligned.
     *
     * Bank transfer is the WooCommerce BACS gateway. It is forced off until a verified
     * merchant account is saved. Other keys already stored on that gateway are kept.
     *
     * @param array<string, mixed> $settings Plugin settings.
     * @return void
     */
    public static function sync_core_payment_settings(array $settings) {
        update_option('woocommerce_enable_guest_checkout', 'yes' === $settings['guest_checkout'] ? 'yes' : 'no');
        update_option('woocommerce_enable_checkout_login_reminder', 'yes' === $settings['accounts_enabled'] ? 'yes' : 'no');
        update_option('woocommerce_enable_signup_and_login_from_checkout', 'yes' === $settings['accounts_enabled'] ? 'yes' : 'no');
        update_option('woocommerce_enable_myaccount_registration', 'yes' === $settings['accounts_enabled'] ? 'yes' : 'no');
        update_option('woocommerce_enable_coupons', 'yes' === $settings['coupons_enabled'] ? 'yes' : 'no');
        update_option('woocommerce_registration_generate_username', 'yes');
        update_option('woocommerce_registration_generate_password', 'no');

        $cod = get_option('woocommerce_cod_settings', array());
        if (! is_array($cod)) {
            $cod = array();
        }
        if ('yes' === $settings['cod_enabled']) {
            $cod['enabled'] = 'yes';
            if (empty($cod['title'])) {
                $cod['title'] = 'Cash on Delivery';
            }
            if (empty($cod['description'])) {
                $cod['description'] = 'Pay with cash when your order is delivered.';
            }
            if (empty($cod['instructions'])) {
                $cod['instructions'] = 'Please have the cash ready when the order arrives.';
            }
            $cod['enable_for_methods'] = array();
            $cod['enable_for_virtual'] = 'yes';
        } else {
            $cod['enabled'] = 'no';
        }
        update_option('woocommerce_cod_settings', $cod);

        $bacs = fs_prepare_bacs_storage(
            $settings,
            get_option('woocommerce_bacs_settings', array()),
            get_option('woocommerce_bacs_accounts', array())
        );
        update_option('woocommerce_bacs_settings', $bacs['settings']);
        update_option('woocommerce_bacs_accounts', $bacs['accounts']);
    }

    /**
     * @param array<int, string> $links Plugin links.
     * @return array<int, string>
     */
    public static function action_links($links) {
        $url = admin_url('admin.php?page=fs-checkout');
        array_unshift($links, '<a href="' . esc_url($url) . '">Settings</a>');
        return $links;
    }

    /**
     * @return void
     */
    public static function notice_woocommerce_required() {
        if (! current_user_can('activate_plugins')) {
            return;
        }
        echo '<div class="notice notice-error"><p>Fashion Store Checkout needs WooCommerce to be installed and active.</p></div>';
    }

    /**
     * @return void
     */
    public static function notice_configuration() {
        if (! current_user_can('manage_woocommerce') || ! function_exists('get_current_screen')) {
            return;
        }
        $screen = get_current_screen();
        if (! $screen) {
            return;
        }
        $id = (string) $screen->id;
        if (false === strpos($id, 'woocommerce') && false === strpos($id, 'fs-checkout')) {
            return;
        }

        $settings = self::settings();
        $needs    = array();
        if ('yes' === $settings['whatsapp_enabled'] && '' === fs_checkout_whatsapp_number($settings)) {
            $needs[] = 'Add the WhatsApp business number.';
        }
        $priced = false;
        foreach ($settings['zones'] as $zone) {
            if (is_array($zone) && '' !== $zone['cost']) {
                $priced = true;
                break;
            }
        }
        if (! $priced) {
            $needs[] = 'Enter a delivery charge for each Pakistan zone you serve. Blank rows stay inactive.';
        }
        $currency = function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : get_option('woocommerce_currency');
        if ('PKR' !== $currency) {
            $needs[] = 'Set the WooCommerce currency to PKR under WooCommerce, Settings, General.';
        }
        if ('yes' === $settings['bacs_enabled'] && ! fs_bacs_is_configured($settings)) {
            $needs[] = 'Bank transfer stays off until a verified merchant account is saved. No account number was added automatically.';
        }
        $from = trim((string) get_option('woocommerce_email_from_address'));
        if ('yes' === $settings['accounts_enabled'] && '' === $from) {
            $needs[] = 'Set a WooCommerce from address so order updates and password recovery can be emailed. This plugin does not confirm that mail arrives.';
        }
        if ('yes' !== get_option('fs_checkout_classic_checkout')) {
            $needs[] = 'The checkout page is not using the classic [woocommerce_checkout] shortcode, so the honeypot is unavailable. Phone, address, and rate checks still run when WooCommerce places the order.';
        }
        if (! $needs) {
            return;
        }
        echo '<div class="notice notice-warning"><p><strong>Fashion Store Checkout still needs configuration.</strong> ';
        echo esc_html(implode(' ', $needs));
        echo ' <a href="' . esc_url(admin_url('admin.php?page=fs-checkout')) . '">Open checkout settings</a>.</p></div>';
    }
}

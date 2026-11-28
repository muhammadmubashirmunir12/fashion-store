<?php
/**
 * Settings screen for delivery charges and the WhatsApp business number.
 *
 * @package FashionStoreCheckout
 */

if (! defined('ABSPATH')) {
    exit;
}

class FS_Admin {

    /**
     * @return void
     */
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_init', array(__CLASS__, 'maybe_save'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue'));
    }

    /**
     * @return void
     */
    public static function menu() {
        add_submenu_page(
            'woocommerce',
            __('Checkout and WhatsApp', 'fs-checkout'),
            __('Checkout and WhatsApp', 'fs-checkout'),
            'manage_woocommerce',
            'fs-checkout',
            array(__CLASS__, 'render')
        );
    }

    /**
     * @param string $hook Screen hook.
     * @return void
     */
    public static function enqueue($hook) {
        if ('woocommerce_page_fs-checkout' !== $hook) {
            return;
        }
        wp_enqueue_style('fs-checkout-admin', FS_CHECKOUT_URL . 'assets/css/admin.css', array(), FS_CHECKOUT_VERSION);
        wp_enqueue_script('fs-checkout-admin', FS_CHECKOUT_URL . 'assets/js/admin.js', array(), FS_CHECKOUT_VERSION, true);
    }

    /**
     * @return void
     */
    public static function maybe_save() {
        if (! isset($_POST['fs_checkout_nonce'])) {
            return;
        }
        if (! current_user_can('manage_woocommerce')) {
            return;
        }
        check_admin_referer('fs_checkout_save', 'fs_checkout_nonce');

        $raw_number = isset($_POST['whatsapp_number']) ? (string) wp_unslash($_POST['whatsapp_number']) : '';
        $clean      = fs_checkout_sanitize_settings(self::input_from_post());
        update_option('fs_checkout_settings', $clean);
        FS_Checkout_Plugin::sync_core_payment_settings($clean);

        $notice = 'saved';
        if ('' !== trim($raw_number) && '' === $clean['whatsapp_number']) {
            $notice = 'bad-number';
        }
        wp_safe_redirect(admin_url('admin.php?page=fs-checkout&fs-notice=' . rawurlencode($notice)));
        exit;
    }

    /**
     * @return array<string, mixed>
     */
    private static function input_from_post() {
        $flags = array(
            'guest_checkout',
            'cod_enabled',
            'whatsapp_enabled',
            'whatsapp_product',
            'whatsapp_cart',
            'whatsapp_thankyou',
            'honeypot',
        );
        $input = array();
        foreach ($flags as $flag) {
            $input[ $flag ] = (isset($_POST[ $flag ]) && 'yes' === wp_unslash($_POST[ $flag ])) ? 'yes' : 'no';
        }
        $input['whatsapp_number'] = isset($_POST['whatsapp_number']) ? wp_unslash($_POST['whatsapp_number']) : '';
        $input['whatsapp_label']  = isset($_POST['whatsapp_label']) ? wp_unslash($_POST['whatsapp_label']) : '';
        $input['whatsapp_intro']  = isset($_POST['whatsapp_intro']) ? wp_unslash($_POST['whatsapp_intro']) : '';
        $input['rate_limit']      = isset($_POST['rate_limit']) ? wp_unslash($_POST['rate_limit']) : '';
        $input['rate_window']     = isset($_POST['rate_window']) ? wp_unslash($_POST['rate_window']) : '';
        $input['min_seconds']     = isset($_POST['min_seconds']) ? wp_unslash($_POST['min_seconds']) : '';

        $labels    = isset($_POST['zone_label']) ? (array) wp_unslash($_POST['zone_label']) : array();
        $cities    = isset($_POST['zone_cities']) ? (array) wp_unslash($_POST['zone_cities']) : array();
        $states    = isset($_POST['zone_states']) ? (array) wp_unslash($_POST['zone_states']) : array();
        $costs     = isset($_POST['zone_cost']) ? (array) wp_unslash($_POST['zone_cost']) : array();
        $fallbacks = isset($_POST['zone_fallback']) ? (array) wp_unslash($_POST['zone_fallback']) : array();
        $count     = max(count($labels), count($cities), count($states), count($costs), count($fallbacks));
        $input['zones'] = array();
        for ($i = 0; $i < $count && $i < 40; $i++) {
            $input['zones'][] = array(
                'label'    => isset($labels[ $i ]) ? $labels[ $i ] : '',
                'cities'   => isset($cities[ $i ]) ? $cities[ $i ] : '',
                'states'   => isset($states[ $i ]) ? $states[ $i ] : '',
                'cost'     => isset($costs[ $i ]) ? $costs[ $i ] : '',
                'fallback' => (isset($fallbacks[ $i ]) && 'yes' === $fallbacks[ $i ]) ? 'yes' : 'no',
            );
        }
        return $input;
    }

    /**
     * @return void
     */
    public static function render() {
        if (! current_user_can('manage_woocommerce')) {
            return;
        }
        $settings = FS_Checkout_Plugin::settings();
        $notice   = isset($_GET['fs-notice']) ? sanitize_key(wp_unslash($_GET['fs-notice'])) : '';
        $zones    = ! empty($settings['zones']) ? $settings['zones'] : array(
            array(
                'label'    => '',
                'cities'   => '',
                'states'   => '',
                'cost'     => '',
                'fallback' => 'no',
            ),
        );
        ?>
        <div class="wrap fs-admin">
            <h1><?php echo esc_html__('Checkout and WhatsApp', 'fs-checkout'); ?></h1>
            <?php if ('saved' === $notice) : ?>
                <div class="notice notice-success"><p><?php echo esc_html__('Settings saved. Charges and the business number are stored in WordPress, not in the plugin file.', 'fs-checkout'); ?></p></div>
            <?php elseif ('bad-number' === $notice) : ?>
                <div class="notice notice-error"><p><?php echo esc_html__('That WhatsApp number could not be used. Enter the country code and mobile number, for example 92300XXXXXXX.', 'fs-checkout'); ?></p></div>
            <?php endif; ?>

            <p><?php echo esc_html__('Orders are normal WooCommerce orders. Cash on Delivery and guest checkout use WooCommerce itself. Email receipts are sent by WooCommerce and stay unverified until you place a test order on the host that will send mail.', 'fs-checkout'); ?></p>

            <form method="post" action="">
                <?php wp_nonce_field('fs_checkout_save', 'fs_checkout_nonce'); ?>

                <h2><?php echo esc_html__('Checkout', 'fs-checkout'); ?></h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php echo esc_html__('Guest checkout', 'fs-checkout'); ?></th>
                        <td><label><input type="checkbox" name="guest_checkout" value="yes" <?php checked('yes', $settings['guest_checkout']); ?> /> <?php echo esc_html__('Allow an order without an account', 'fs-checkout'); ?></label></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php echo esc_html__('Cash on Delivery', 'fs-checkout'); ?></th>
                        <td><label><input type="checkbox" name="cod_enabled" value="yes" <?php checked('yes', $settings['cod_enabled']); ?> /> <?php echo esc_html__('Offer WooCommerce Cash on Delivery', 'fs-checkout'); ?></label></td>
                    </tr>
                </table>

                <h2><?php echo esc_html__('Pakistan delivery charges', 'fs-checkout'); ?></h2>
                <p><?php echo esc_html__('Leave the charge blank to keep a row inactive. A city row is used only for an exact city name. A province row is used when no city row matches. Fallback is used last. Province codes: PB Punjab, SD Sindh, IS Islamabad Capital Territory, KP Khyber Pakhtunkhwa, BA Balochistan, JK Azad Kashmir, GB Gilgit-Baltistan.', 'fs-checkout'); ?></p>
                <table class="widefat fs-zones" id="fs-zones">
                    <thead>
                        <tr>
                            <th><?php echo esc_html__('Label', 'fs-checkout'); ?></th>
                            <th><?php echo esc_html__('Cities', 'fs-checkout'); ?></th>
                            <th><?php echo esc_html__('Province codes', 'fs-checkout'); ?></th>
                            <th><?php echo esc_html__('Charge', 'fs-checkout'); ?></th>
                            <th><?php echo esc_html__('Use as', 'fs-checkout'); ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($zones as $zone) : ?>
                            <tr>
                                <td><input type="text" name="zone_label[]" value="<?php echo esc_attr($zone['label']); ?>" maxlength="80" /></td>
                                <td><input type="text" name="zone_cities[]" value="<?php echo esc_attr($zone['cities']); ?>" placeholder="<?php echo esc_attr__('Karachi', 'fs-checkout'); ?>" /></td>
                                <td><input type="text" name="zone_states[]" value="<?php echo esc_attr($zone['states']); ?>" placeholder="<?php echo esc_attr__('PB', 'fs-checkout'); ?>" /></td>
                                <td><input type="number" name="zone_cost[]" value="<?php echo esc_attr($zone['cost']); ?>" min="0" step="0.01" /></td>
                                <td>
                                    <select name="zone_fallback[]">
                                        <option value="no" <?php selected('no', $zone['fallback']); ?>><?php echo esc_html__('City or province', 'fs-checkout'); ?></option>
                                        <option value="yes" <?php selected('yes', $zone['fallback']); ?>><?php echo esc_html__('Fallback', 'fs-checkout'); ?></option>
                                    </select>
                                </td>
                                <td><button type="button" class="button" data-remove-zone="1"><?php echo esc_html__('Remove', 'fs-checkout'); ?></button></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p><button type="button" class="button" id="fs-add-zone"><?php echo esc_html__('Add zone', 'fs-checkout'); ?></button></p>

                <h2><?php echo esc_html__('WhatsApp', 'fs-checkout'); ?></h2>
                <p><?php echo esc_html__('The button opens wa.me in the customer\'s WhatsApp app. The message contains the product name, variation, quantity, and price. It does not contain the customer name, phone, email, or address.', 'fs-checkout'); ?></p>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="whatsapp_enabled"><?php echo esc_html__('WhatsApp button', 'fs-checkout'); ?></label></th>
                        <td><label><input type="checkbox" id="whatsapp_enabled" name="whatsapp_enabled" value="yes" <?php checked('yes', $settings['whatsapp_enabled']); ?> /> <?php echo esc_html__('Show the button when a number is saved', 'fs-checkout'); ?></label></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="whatsapp_number"><?php echo esc_html__('Business number', 'fs-checkout'); ?></label></th>
                        <td><input type="text" class="regular-text" id="whatsapp_number" name="whatsapp_number" value="<?php echo esc_attr($settings['whatsapp_number']); ?>" inputmode="tel" autocomplete="off" placeholder="92300XXXXXXX" />
                            <p class="description"><?php echo esc_html__('Country code plus mobile number. No plus sign is required. Nothing is prefilled.', 'fs-checkout'); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="whatsapp_label"><?php echo esc_html__('Button label', 'fs-checkout'); ?></label></th>
                        <td><input type="text" class="regular-text" id="whatsapp_label" name="whatsapp_label" value="<?php echo esc_attr($settings['whatsapp_label']); ?>" maxlength="60" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="whatsapp_intro"><?php echo esc_html__('Message introduction', 'fs-checkout'); ?></label></th>
                        <td><input type="text" class="large-text" id="whatsapp_intro" name="whatsapp_intro" value="<?php echo esc_attr($settings['whatsapp_intro']); ?>" maxlength="300" />
                            <p class="description"><?php echo esc_html__('Do not put a customer address or phone number in this introduction.', 'fs-checkout'); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php echo esc_html__('Show on', 'fs-checkout'); ?></th>
                        <td>
                            <label><input type="checkbox" name="whatsapp_product" value="yes" <?php checked('yes', $settings['whatsapp_product']); ?> /> <?php echo esc_html__('Product page', 'fs-checkout'); ?></label><br />
                            <label><input type="checkbox" name="whatsapp_cart" value="yes" <?php checked('yes', $settings['whatsapp_cart']); ?> /> <?php echo esc_html__('Cart', 'fs-checkout'); ?></label><br />
                            <label><input type="checkbox" name="whatsapp_thankyou" value="yes" <?php checked('yes', $settings['whatsapp_thankyou']); ?> /> <?php echo esc_html__('Order confirmation', 'fs-checkout'); ?></label>
                        </td>
                    </tr>
                </table>

                <h2><?php echo esc_html__('Spam protection', 'fs-checkout'); ?></h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php echo esc_html__('Honeypot', 'fs-checkout'); ?></th>
                        <td><label><input type="checkbox" name="honeypot" value="yes" <?php checked('yes', $settings['honeypot']); ?> /> <?php echo esc_html__('Reject checkout submissions that fill the hidden field', 'fs-checkout'); ?></label></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="rate_limit"><?php echo esc_html__('Attempt limit', 'fs-checkout'); ?></label></th>
                        <td><input type="number" id="rate_limit" name="rate_limit" value="<?php echo esc_attr((string) $settings['rate_limit']); ?>" min="3" max="30" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="rate_window"><?php echo esc_html__('Limit window (seconds)', 'fs-checkout'); ?></label></th>
                        <td><input type="number" id="rate_window" name="rate_window" value="<?php echo esc_attr((string) $settings['rate_window']); ?>" min="60" max="3600" />
                            <p class="description"><?php echo esc_html__('The counter stores a hash, not the customer phone number. 600 seconds is 10 minutes.', 'fs-checkout'); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="min_seconds"><?php echo esc_html__('Minimum form time', 'fs-checkout'); ?></label></th>
                        <td><input type="number" id="min_seconds" name="min_seconds" value="<?php echo esc_attr((string) $settings['min_seconds']); ?>" min="0" max="30" />
                            <p class="description"><?php echo esc_html__('Applies when the browser sends a start time. Checkout without JavaScript is still allowed.', 'fs-checkout'); ?></p></td>
                    </tr>
                </table>

                <?php submit_button(__('Save checkout settings', 'fs-checkout')); ?>
            </form>
        </div>
        <?php
    }
}

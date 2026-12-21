<?php
/**
 * OxPay Crypto Donations Gateway implementation for GiveWP.
 *
 * @package OxPay_GiveWP
 */

if (!defined('ABSPATH')) {
    exit;
}

class OxPay_GiveWP_Gateway {
    /**
     * Register all GiveWP hooks and webhook listener.
     */
    public static function init() {
        add_filter('give_payment_gateways', array(__CLASS__, 'register_gateway'));
        add_filter('give_get_sections_gateways', array(__CLASS__, 'register_settings_section'));
        add_filter('give_get_settings_gateways', array(__CLASS__, 'register_settings'));
        add_action('give_oxpay_cc_form', array(__CLASS__, 'render_cc_form'));
        add_action('give_gateway_oxpay', array(__CLASS__, 'process_donation'));
        add_action('init', array(__CLASS__, 'handle_webhook'));
    }

    /**
     * Register the OxPay payment gateway in GiveWP.
     *
     * @param array $gateways
     * @return array
     */
    public static function register_gateway($gateways) {
        $checkout_label = function_exists('give_get_option')
            ? give_get_option('oxpay_title', 'Donate with Crypto (USDT, TON, BTC, SOL)')
            : 'Donate with Crypto (USDT, TON, BTC, SOL)';

        $gateways['oxpay'] = array(
            'admin_label'    => __('OxPay Crypto Gateway (OxWallet)', 'oxpay-givewp'),
            'checkout_label' => sanitize_text_field((string) $checkout_label),
        );

        return $gateways;
    }

    /**
     * Register settings subsection under GiveWP -> Settings -> Payment Gateways.
     *
     * @param array $sections
     * @return array
     */
    public static function register_settings_section($sections) {
        $sections['oxpay-settings'] = __('OxPay Crypto', 'oxpay-givewp');
        return $sections;
    }

    /**
     * Register OxPay settings fields in GiveWP.
     *
     * @param array $settings
     * @return array
     */
    public static function register_settings($settings) {
        if (!function_exists('give_get_current_setting_section') || 'oxpay-settings' !== give_get_current_setting_section()) {
            return $settings;
        }

        $webhook_url = home_url('/?give-listener=oxpay');

        return array(
            array(
                'id'   => 'give_title_oxpay',
                'type' => 'title',
                'desc' => __('Configure your OxPay API credentials from OxWallet Merchant Hub (https://oxwallet.app/oxpay).', 'oxpay-givewp'),
            ),
            array(
                'id'      => 'oxpay_title',
                'name'    => __('Checkout Label', 'oxpay-givewp'),
                'desc'    => __('Label displayed on GiveWP donation forms.', 'oxpay-givewp'),
                'type'    => 'text',
                'default' => 'Donate with Crypto (USDT, TON, BTC, SOL)',
            ),
            array(
                'id'      => 'oxpay_description',
                'name'    => __('Checkout Description', 'oxpay-givewp'),
                'desc'    => __('Short description displayed to donors when OxPay is selected.', 'oxpay-givewp'),
                'type'    => 'textarea',
                'default' => 'Donate instantly with USDT (TRC-20, TON, BEP-20, Polygon, Arbitrum, Base, ERC-20), USDC, TON, SOL, or Bitcoin.',
            ),
            array(
                'id'      => 'oxpay_api_url',
                'name'    => __('OxPay API Base URL', 'oxpay-givewp'),
                'desc'    => __('Default: https://oxwallet.app', 'oxpay-givewp'),
                'type'    => 'text',
                'default' => 'https://oxwallet.app',
            ),
            array(
                'id'   => 'oxpay_api_key',
                'name' => __('OxPay API Key (X-OxPay-Key)', 'oxpay-givewp'),
                'desc' => __('Paste your Live (oxp_live_...) or Sandbox (oxp_test_...) API key from OxWallet Merchant Hub.', 'oxpay-givewp'),
                'type' => 'api_key',
            ),
            array(
                'id'   => 'oxpay_webhook_secret',
                'name' => __('Webhook Secret (HMAC-SHA256)', 'oxpay-givewp'),
                'desc' => sprintf(
                    /* translators: %s: Webhook URL */
                    __('Set your OxPay Webhook URL to: %s', 'oxpay-givewp'),
                    '<code>' . esc_html($webhook_url) . '</code>'
                ),
                'type' => 'api_key',
            ),
            array(
                'id'      => 'oxpay_custody_mode',
                'name'    => __('Custody Mode Override', 'oxpay-givewp'),
                'desc'    => __('Select direct non-custodial wallet settlement or custodial merchant vault.', 'oxpay-givewp'),
                'type'    => 'select',
                'default' => '',
                'options' => array(
                    ''              => __('Use Store Default', 'oxpay-givewp'),
                    'non_custodial' => __('Non-Custodial (Direct to Merchant Wallet)', 'oxpay-givewp'),
                    'custodial'     => __('Custodial (OxPay Merchant Vault)', 'oxpay-givewp'),
                ),
            ),
            array(
                'id'      => 'oxpay_replay_protection',
                'name'    => __('Webhook Replay Protection', 'oxpay-givewp'),
                'desc'    => __('Reject incoming webhooks whose X-OxPay-Timestamp is older than 5 minutes.', 'oxpay-givewp'),
                'type'    => 'radio_inline',
                'default' => 'enabled',
                'options' => array(
                    'enabled'  => __('Enabled', 'oxpay-givewp'),
                    'disabled' => __('Disabled', 'oxpay-givewp'),
                ),
            ),
            array(
                'id'   => 'give_title_oxpay_end',
                'type' => 'sectionend',
            ),
        );
    }

    /**
     * Render OxPay donation checkout notice instead of a credit card form.
     *
     * @param int $form_id
     */
    public static function render_cc_form($form_id) {
        $description = function_exists('give_get_option')
            ? give_get_option('oxpay_description', 'Donate instantly with USDT, USDC, TON, SOL, or Bitcoin via OxPay.')
            : 'Donate instantly with USDT, USDC, TON, SOL, or Bitcoin via OxPay.';

        echo '<fieldset class="no-fields give-oxpay-info"><p>' . wp_kses_post($description) . '</p></fieldset>';
    }

    /**
     * Retrieve an OxPay invoice via GET /v1/pay/invoices/{invoiceCode}.
     *
     * @param string $invoice_code
     * @return array|WP_Error
     */
    public static function get_invoice($invoice_code) {
        $api_url      = untrailingslashit(esc_url_raw((string) give_get_option('oxpay_api_url', 'https://oxwallet.app')));
        $api_key      = trim((string) give_get_option('oxpay_api_key', ''));
        $invoice_code = sanitize_text_field((string) $invoice_code);

        if ('' === $api_key || '' === $invoice_code) {
            return new WP_Error('oxpay_invalid_request', 'Missing OxPay API key or invoice code.');
        }

        $response = wp_remote_get(
            $api_url . '/v1/pay/invoices/' . rawurlencode($invoice_code),
            array(
                'timeout' => 20,
                'headers' => array(
                    'Accept'      => 'application/json',
                    'X-OxPay-Key' => $api_key,
                ),
            )
        );

        if (is_wp_error($response)) {
            return $response;
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if ($code < 200 || $code >= 300 || !is_array($body)) {
            $err = (is_array($body) && !empty($body['error'])) ? sanitize_text_field((string) $body['error']) : 'Unable to fetch OxPay invoice.';
            return new WP_Error('oxpay_api_error', $err);
        }

        return $body;
    }

    /**
     * Process a GiveWP donation and redirect the donor to OxPay hosted checkout.
     *
     * @param array $purchase_data
     */
    public static function process_donation($purchase_data) {
        if (!function_exists('give_insert_payment')) {
            return;
        }

        $api_url = untrailingslashit(esc_url_raw((string) give_get_option('oxpay_api_url', 'https://oxwallet.app')));
        $api_key = trim((string) give_get_option('oxpay_api_key', ''));

        if ('' === $api_key) {
            give_set_error('oxpay_missing_key', __('OxPay API Key is not configured.', 'oxpay-givewp'));
            give_send_back_to_checkout('?payment-mode=oxpay');
            return;
        }

        $form_id  = isset($purchase_data['post_data']['give-form-id']) ? absint($purchase_data['post_data']['give-form-id']) : 0;
        $price_id = isset($purchase_data['post_data']['give-price-id']) ? sanitize_text_field((string) $purchase_data['post_data']['give-price-id']) : '';
        $currency = function_exists('give_get_currency') ? give_get_currency($form_id) : 'USD';

        $payment_data = array(
            'price'           => $purchase_data['price'],
            'give_form_title' => isset($purchase_data['post_data']['give-form-title']) ? sanitize_text_field((string) $purchase_data['post_data']['give-form-title']) : get_bloginfo('name'),
            'give_form_id'    => $form_id,
            'give_price_id'   => $price_id,
            'date'            => $purchase_data['date'],
            'user_email'      => $purchase_data['user_email'],
            'purchase_key'    => $purchase_data['purchase_key'],
            'currency'        => $currency,
            'user_info'       => $purchase_data['user_info'],
            'status'          => 'pending',
            'gateway'         => 'oxpay',
        );

        $payment_id = give_insert_payment($payment_data);
        if (!$payment_id) {
            give_set_error('oxpay_insert_failed', __('Unable to create pending donation record.', 'oxpay-givewp'));
            give_send_back_to_checkout('?payment-mode=oxpay');
            return;
        }

        $custody_mode    = sanitize_key((string) give_get_option('oxpay_custody_mode', ''));
        $allowed_custody = array('', 'non_custodial', 'custodial');
        if (!in_array($custody_mode, $allowed_custody, true)) {
            $custody_mode = '';
        }

        $first_name = isset($purchase_data['user_info']['first_name']) ? $purchase_data['user_info']['first_name'] : '';
        $last_name  = isset($purchase_data['user_info']['last_name']) ? $purchase_data['user_info']['last_name'] : '';

        $payload = array(
            'amount'      => number_format((float) $purchase_data['price'], 2, '.', ''),
            'currency'    => strtoupper(sanitize_text_field((string) $currency)),
            'orderId'     => (string) $payment_id,
            'title'       => sanitize_text_field($payment_data['give_form_title'] . ' Donation #' . $payment_id),
            'custodyMode' => $custody_mode,
            'returnUrl'   => esc_url_raw(give_get_success_page_uri()),
            'cancelUrl'   => esc_url_raw(give_get_failed_transaction_uri()),
            'webhookUrl'  => esc_url_raw(home_url('/?give-listener=oxpay')),
            'customer'    => array(
                'email' => sanitize_email((string) $purchase_data['user_email']),
                'name'  => sanitize_text_field(trim($first_name . ' ' . $last_name)),
            ),
            'metadata'    => array(
                'platform'      => 'givewp',
                'pluginVersion' => OXPAY_GIVEWP_VERSION,
            ),
        );

        $response = wp_remote_post(
            $api_url . '/v1/pay/invoices',
            array(
                'timeout' => 20,
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'X-OxPay-Key'  => $api_key,
                ),
                'body'    => wp_json_encode($payload),
            )
        );

        if (is_wp_error($response)) {
            give_insert_payment_note($payment_id, 'OxPay connection error: ' . $response->get_error_message());
            give_set_error('oxpay_connection_error', sprintf(__('OxPay connection error: %s', 'oxpay-givewp'), esc_html($response->get_error_message())));
            give_send_back_to_checkout('?payment-mode=oxpay');
            return;
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($code < 200 || $code >= 300 || !is_array($body) || empty($body['invoice']['checkoutUrl'])) {
            $err = (is_array($body) && !empty($body['error'])) ? sanitize_text_field((string) $body['error']) : __('Could not create OxPay invoice.', 'oxpay-givewp');
            give_insert_payment_note($payment_id, 'OxPay error: ' . $err);
            give_set_error('oxpay_api_error', sprintf(__('OxPay error: %s', 'oxpay-givewp'), esc_html($err)));
            give_send_back_to_checkout('?payment-mode=oxpay');
            return;
        }

        $inv          = $body['invoice'];
        $invoice_code = isset($inv['invoiceCode']) ? sanitize_text_field((string) $inv['invoiceCode']) : '';
        $checkout_url = esc_url_raw($inv['checkoutUrl']);

        give_update_payment_meta($payment_id, '_oxpay_invoice_code', $invoice_code);
        give_update_payment_meta($payment_id, '_oxpay_checkout_url', $checkout_url);
        give_insert_payment_note($payment_id, sprintf('Awaiting OxPay crypto donation (%s).', $invoice_code));

        wp_redirect($checkout_url);
        exit;
    }

    /**
     * Send JSON HTTP response and halt execution.
     *
     * @param int   $status_code
     * @param array $payload
     */
    protected static function send_json($status_code, array $payload) {
        status_header((int) $status_code);
        header('Content-Type: application/json; charset=utf-8');
        echo wp_json_encode($payload);
        exit;
    }

    /**
     * Handle incoming OxPay webhooks at ?give-listener=oxpay.
     */
    public static function handle_webhook() {
        if (!isset($_GET['give-listener'])) {
            return;
        }

        $listener = sanitize_key(wp_unslash($_GET['give-listener']));
        if ('oxpay' !== $listener) {
            return;
        }

        if (!function_exists('give_get_option')) {
            self::send_json(503, array('error' => 'GiveWP is not active'));
        }

        $raw_body   = file_get_contents('php://input');
        $raw_body   = is_string($raw_body) ? $raw_body : '';
        $hdr_event  = isset($_SERVER['HTTP_X_OXPAY_EVENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_X_OXPAY_EVENT'])) : '';
        $timestamp  = isset($_SERVER['HTTP_X_OXPAY_TIMESTAMP']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_X_OXPAY_TIMESTAMP'])) : '';
        $signature  = isset($_SERVER['HTTP_X_OXPAY_SIGNATURE']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_X_OXPAY_SIGNATURE'])) : '';

        $webhook_secret    = trim((string) give_get_option('oxpay_webhook_secret', ''));
        $replay_protection = ('disabled' !== (string) give_get_option('oxpay_replay_protection', 'enabled'));

        if ($replay_protection && '' !== $timestamp) {
            if (!ctype_digit($timestamp)) {
                self::send_json(401, array('error' => 'Invalid webhook timestamp'));
            }
            $ts_int = (int) $timestamp;
            if ($ts_int > 9999999999) {
                $ts_int = (int) floor($ts_int / 1000);
            }
            if (abs(time() - $ts_int) > 300) {
                self::send_json(401, array('error' => 'Webhook timestamp expired'));
            }
        }

        if ('' === trim((string) $webhook_secret)) {
            self::send_json(401, array('error' => 'Webhook secret is not configured'));
        }
        if ('' === $signature || '' === $timestamp) {
            self::send_json(401, array('error' => 'Missing HMAC signature or timestamp'));
        }
        $expected = hash_hmac('sha256', $timestamp . '.' . $raw_body, $webhook_secret);
        if (!hash_equals($expected, $signature)) {
            self::send_json(401, array('error' => 'Invalid HMAC signature'));
        }

        $data = json_decode($raw_body, true);
        if (!is_array($data)) {
            self::send_json(400, array('error' => 'Invalid JSON payload'));
        }

        $event = !empty($data['event']) ? sanitize_text_field((string) $data['event']) : $hdr_event;
        if ('webhook.test' === $event) {
            self::send_json(
                200,
                array(
                    'ok'      => true,
                    'message' => 'OxPay GiveWP webhook verified',
                )
            );
        }

        $inv          = isset($data['invoice']) && is_array($data['invoice']) ? $data['invoice'] : array();
        $raw_order_id = isset($inv['externalOrderId']) ? $inv['externalOrderId'] : (isset($inv['orderId']) ? $inv['orderId'] : '');
        $payment_id   = absint($raw_order_id);

        if (!$payment_id || !get_post($payment_id)) {
            self::send_json(404, array('error' => 'Donation not found'));
        }

        $status       = isset($inv['status']) ? strtoupper(sanitize_text_field((string) $inv['status'])) : '';
        $tx_hash      = isset($inv['txHash']) ? sanitize_text_field((string) $inv['txHash']) : '';
        $symbol       = isset($inv['symbol']) ? sanitize_text_field((string) $inv['symbol']) : '';
        $received     = isset($inv['receivedCrypto']) ? sanitize_text_field((string) $inv['receivedCrypto']) : '';
        $invoice_code = isset($inv['invoiceCode']) ? sanitize_text_field((string) $inv['invoiceCode']) : '';

        if ('' !== $invoice_code) {
            give_update_payment_meta($payment_id, '_oxpay_invoice_code', $invoice_code);
        }
        if ('' !== $status) {
            give_update_payment_meta($payment_id, '_oxpay_status', $status);
        }
        if ('' !== $tx_hash) {
            give_update_payment_meta($payment_id, '_oxpay_tx_hash', $tx_hash);
        }

        $current_status = strtolower((string) get_post_status($payment_id));

        if ('PAID' === $status || 'OVERPAID' === $status) {
            if ('publish' !== $current_status) {
                if ('' !== $tx_hash && function_exists('give_set_payment_transaction_id')) {
                    give_set_payment_transaction_id($payment_id, $tx_hash);
                }
                give_insert_payment_note(
                    $payment_id,
                    sprintf('OxPay confirmed crypto donation: %s %s (%s). Tx: %s', $received, $symbol, $status, $tx_hash)
                );
                give_update_payment_status($payment_id, 'publish');
            }
        } elseif ('PARTIALLY_PAID' === $status) {
            give_insert_payment_note(
                $payment_id,
                sprintf('OxPay partial donation received (%s %s). Tx: %s. Donation kept on hold for review.', $received, $symbol, $tx_hash)
            );
        } elseif ('EXPIRED' === $status || 'FAILED' === $status) {
            if ('pending' === $current_status) {
                give_insert_payment_note(
                    $payment_id,
                    sprintf('OxPay crypto invoice %s.', strtolower($status))
                );
                give_update_payment_status($payment_id, 'cancelled');
            }
        }

        self::send_json(200, array('ok' => true));
    }
}

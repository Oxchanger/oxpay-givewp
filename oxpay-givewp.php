<?php
/**
 * Plugin Name:       OxPay Crypto Donations Gateway for GiveWP
 * Plugin URI:        https://oxwallet.app/oxpay
 * Description:       Accept USDT (TRC-20, TON, BEP-20, Polygon, Arbitrum, Base, ERC-20), USDC, TON, SOL, BTC & more crypto donations in GiveWP via OxPay (Non-Custodial Direct Wallet or Custodial Vault).
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            OxWallet / OxLabs
 * Author URI:        https://oxwallet.app
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       oxpay-givewp
 * Domain Path:       /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('OXPAY_GIVEWP_VERSION', '1.0.0');
define('OXPAY_GIVEWP_PLUGIN_FILE', __FILE__);
define('OXPAY_GIVEWP_PLUGIN_DIR', plugin_dir_path(__FILE__));

/**
 * Add direct Settings link on the WordPress Plugins screen.
 */
add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    $url = admin_url('edit.php?post_type=give_forms&page=give-settings&tab=gateways&section=oxpay-settings');
    array_unshift($links, '<a href="' . esc_url($url) . '">' . esc_html__('Settings', 'oxpay-givewp') . '</a>');
    return $links;
});

/**
 * Bootstrap the OxPay GiveWP gateway once GiveWP is loaded.
 */
function oxpay_givewp_init() {
    if (!class_exists('Give')) {
        return;
    }

    require_once OXPAY_GIVEWP_PLUGIN_DIR . 'includes/class-oxpay-givewp-gateway.php';
    OxPay_GiveWP_Gateway::init();
}
add_action('plugins_loaded', 'oxpay_givewp_init', 20);

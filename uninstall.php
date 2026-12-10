<?php
/**
 * Uninstall cleanup for OxPay Crypto Donations Gateway for GiveWP.
 *
 * @package OxPay_GiveWP
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

$oxpay_keys = array(
    'oxpay_title',
    'oxpay_description',
    'oxpay_api_url',
    'oxpay_api_key',
    'oxpay_webhook_secret',
    'oxpay_custody_mode',
    'oxpay_replay_protection',
);

$give_settings = get_option('give_settings', array());
if (is_array($give_settings)) {
    foreach ($oxpay_keys as $key) {
        unset($give_settings[$key]);
    }
    update_option('give_settings', $give_settings);
}

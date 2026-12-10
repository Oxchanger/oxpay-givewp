=== OxPay Crypto Donations Gateway for GiveWP ===
Contributors: oxchanger
Tags: givewp, crypto donations, usdt, bitcoin, ton
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: MIT
License URI: https://opensource.org/licenses/MIT

Accept USDT (TRC-20, TON, BEP-20, Polygon, Arbitrum, Base, ERC-20), USDC, TON, SOL & BTC crypto donations in GiveWP via OxPay with 0.5% flat fee.

== Description ==

**OxPay** (by [OxWallet / OxLabs](https://oxwallet.app/oxpay)) lets charities, nonprofits, creators, and open-source projects accept global cryptocurrency donations inside **GiveWP** with **zero KYC**, **0.5% flat fee**, and **Non-Custodial Direct Wallet or Custodial Vault settlement**.

= Supported Cryptocurrencies & Networks =

* **USDT:** TRON (TRC-20), TON, BNB Smart Chain (BEP-20), Polygon, Arbitrum, Base, Ethereum (ERC-20)
* **USDC:** Base, Arbitrum, Polygon, Solana, Ethereum
* **Native Coins:** Bitcoin (BTC), Toncoin (TON), Solana (SOL), TRON (TRX), Ethereum (ETH), BNB

= Key Features =

* **Native GiveWP Gateway:** Registers in GiveWP -> Settings -> Payment Gateways -> OxPay Crypto.
* **Automatic Donation Completion:** HMAC-SHA256 verified webhooks (`?give-listener=oxpay`) automatically publish confirmed donations, record the on-chain `txHash`, and add detailed donation notes.
* **Donor Metadata Included:** Passes donor name and email cleanly to OxPay hosted checkout.
* **Zero KYC Onboarding:** Get your Live (`oxp_live_...`) or Sandbox (`oxp_test_...`) API key immediately inside [OxWallet Merchant Hub](https://oxwallet.app/oxpay) or Telegram (`https://t.me/OxWalletAppBot/wallet`).

== Installation ==

1. Upload `oxpay-givewp.zip` via **Plugins -> Add New -> Upload Plugin** and activate it.
2. Go to **Donations -> Settings -> Payment Gateways**, enable **OxPay Crypto Gateway (OxWallet)**, and open the **OxPay Crypto** tab.
3. Paste your **API Key (`X-OxPay-Key`)** and **Webhook Secret** from [OxWallet Merchant Hub](https://oxwallet.app/oxpay).
4. Set your OxPay Webhook URL to `https://YOUR-SITE.com/?give-listener=oxpay` and click **Test Webhook**.

== Frequently Asked Questions ==

= Can crypto donations go directly into our organization's self-custody wallet? =
Yes. Choose **Non-Custodial (Direct to Merchant Wallet)** in your OxPay store or plugin settings.

= How are donation receipts triggered? =
Once OxPay confirms the on-chain payment, the HMAC-SHA256 signed webhook updates the GiveWP donation to `publish`, triggering GiveWP's standard donor email receipt.

== Screenshots ==

1. OxPay Crypto settings panel inside GiveWP -> Settings -> Payment Gateways.
2. GiveWP donation form with OxPay Crypto selected.
3. GiveWP donation log showing confirmed transaction hash and OxPay note.

== Changelog ==

= 1.0.0 =
* Initial release with GiveWP gateway integration, hosted OxPay checkout, Non-Custodial & Custodial settlement modes, and HMAC-SHA256 verified webhooks.

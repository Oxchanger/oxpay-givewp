# OxPay Crypto Donations Gateway for GiveWP

[![Live Gateway](https://img.shields.io/badge/Live-oxwallet.app%2Foxpay-7c3aed)](https://oxwallet.app/oxpay)
[![Telegram Mini App](https://img.shields.io/badge/Telegram-@OxWalletAppBot-229ED9)](https://t.me/OxWalletAppBot/wallet)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

Accept **USDT (TRC-20, TON, BEP-20, Polygon, Arbitrum, Base, ERC-20), USDC, TON, SOL, BTC & more** crypto donations in **GiveWP** via [OxPay by OxWallet / OxLabs](https://oxwallet.app/oxpay).

## Features

- **Native GiveWP Gateway:** Registers cleanly in `give_payment_gateways` and **GiveWP -> Settings -> Payment Gateways -> OxPay Crypto**.
- **Non-Custodial or Custodial Mode:** Route crypto donations directly to your own wallet or reconcile inside OxPay Merchant Vault.
- **HMAC-SHA256 Verified Webhooks (`?give-listener=oxpay`):** Automatically marks donations `publish` on `PAID` / `OVERPAID`, records transaction ID & notes, logs `PARTIALLY_PAID`, and cancels pending donations on `EXPIRED` / `FAILED`.
- **Replay Protection:** Validates `X-OxPay-Timestamp` within a 5-minute tolerance window.

## Installation

1. Copy `oxpay-givewp` into `wp-content/plugins/` (or upload `oxpay-givewp.zip`) and activate.
2. Go to **Donations -> Settings -> Payment Gateways**, enable **OxPay Crypto Gateway (OxWallet)**, and configure the **OxPay Crypto** settings tab.
3. Paste your **API Key (`X-OxPay-Key`)** and **Webhook Secret** from [OxWallet Merchant Hub](https://oxwallet.app/oxpay).
4. Set your OxPay Webhook URL to `https://your-site.com/?give-listener=oxpay` and click **Test Webhook**.

## Links

- **OxPay Merchant Hub:** https://oxwallet.app/oxpay
- **Telegram Mini App:** https://t.me/OxWalletAppBot/wallet
- **GitHub Repository:** https://github.com/Oxchanger/oxpay-givewp

## License

MIT License — see [LICENSE](LICENSE).

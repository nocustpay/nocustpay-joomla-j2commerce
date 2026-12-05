# NoCustPay for J2Commerce

## Description

Accept crypto payments (USDT, USDC, ETH, BTC) in J2Commerce through NoCustPay. Customers pay on the NoCustPay checkout, and the order is confirmed once NoCustPay confirms the payment. New versions show up in Joomla's update manager. You can test everything in sandbox mode first.

## Requirements

- Joomla 5 or 6 with J2Commerce 6
- PHP 8.3 or newer
- A NoCustPay account with an API key (`payments:read` and `payments:write`) and a webhook signing secret

## Installation

1. Download `j2commerce-<version>.zip` from the [latest release](https://github.com/nocustpay/nocustpay-joomla-j2commerce/releases/latest). It is ready to install, with nothing to build; the "Source code" archives are not.
2. In Joomla, open **System > Install > Extensions** and upload the zip.
3. Enable the plugin under **System > Plugins** (group `j2commerce`).
4. Enable it as a payment method in J2Commerce, paste your API key and webhook signing secret from the NoCustPay dashboard and save.

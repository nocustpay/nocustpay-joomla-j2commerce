# Changelog

## 1.0.0

- First release: pay J2Commerce orders in crypto through NoCustPay, with webhook and return-page confirmation.
- Uses NoCustPay checkout sessions: the customer returns with `session_id`, and the session is fetched from the API before the order is updated.
- Webhooks are verified first and answer 401, 200 or 500 so failed deliveries are retried.
- Orders are updated through the platform's own APIs inside a per-order lock.
- Sandbox mode setting for testing with a NoCustPay sandbox account.

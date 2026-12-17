# امنیت

## اسرار

- `client_secret` و `api_key` با AES-256-GCM و salt وردپرس رمز می‌شوند.
- توکن دسترسی در option رمزشده نگهداری می‌شود.
- OTP، توکن و کد ملی کامل در لاگ API ذخیره نمی‌شوند.

## دسترسی

- عملیات مدیریتی: `manage_woocommerce`
- AJAX چک‌اوت: nonce `rfb_checkout` + محدودیت نرخ

## مالی

- پرداخت فقط پس از `status=200` در سطح business
- consume تکراری خودکار انجام نمی‌شود؛ بازیابی با استعلام `requestId`
- مبلغ سفارش ووکامرس با snapshot تراکنش قبل از `payment_complete` مقایسه می‌شود

## HTTPS

با `enforce_https=yes` فقط URLهای `https://` پذیرفته می‌شوند.
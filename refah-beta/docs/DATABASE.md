# طراحی پایگاه داده

نسخه طرحواره: **1.0.0** (ثابت `RFB_DB_VERSION`)

همه نام جداول از `$wpdb->prefix` وردپرس استفاده می‌کنند.

## جداول

| جدول | هدف |
|------|-----|
| `{prefix}rfb_sales` | فروش‌های بانک و ارتباط با سفارش ووکامرس |
| `{prefix}rfb_installments` | اقساط همگام‌شده از بانک |
| `{prefix}rfb_customer_inquiries` | تاریخچه استعلام اعتبار (با هش/رمز کد ملی) |
| `{prefix}rfb_api_logs` | متادیتای درخواست API (بدون داده حساس خام) |
| `{prefix}rfb_transactions` | ماشین وضعیت پرداخت و `request_id` |
| `{prefix}rfb_requests` | یکتایی و بازیابی درخواست‌ها |
| `{prefix}rfb_audit_logs` | عملیات مدیریتی |

## نصب و مهاجرت

- نصب: `Activator` → `Installer` → `Migration::run()`
- به‌روزرسانی: هوک `init` با اولویت ۱، `Installer::maybe_upgrade()`
- ابزار: `dbDelta()` برای ایجاد/تغییر ساختار

## HPOS

سفارش‌های ووکامرس از API سفارش ووکامرس خوانده/نوشته می‌شوند؛ وابستگی مستقیم به `wp_posts` برای سفارش در فاز‌های بعد رعایت خواهد شد.

## حذف

غیرفعال‌سازی داده را نگه می‌دارد. حذف افزونه فقط در صورت `rfb_allow_data_removal_on_uninstall = true` جداول را `DROP` می‌کند.
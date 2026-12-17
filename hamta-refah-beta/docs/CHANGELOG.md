# تاریخچه تغییرات

## 0.1.0 — فاز ۱ (هسته)

### اضافه شده

- فایل اصلی افزونه و constants (`HRB_VERSION`, `HRB_DB_VERSION`)
- Autoload PSR-4 (`Hamta\RefahBeta\`)
- کلاس‌های Core: Plugin, Activator, Deactivator, Installer, DependencyChecker, Compatibility
- طرحواره و Migration برای ۷ جدول پایگاه داده
- `uninstall.php` با حفظ پیش‌فرض داده مالی
- مستندات اولیه فارسی و `API-OPEN-QUESTIONS.md`
- تست‌های واحد PHPUnit برای Schema و Migration

### شناخته‌شده / محدودیت

- درگاه پرداخت، API، پنل مدیریت و Checkout هنوز پیاده‌سازی نشده‌اند.
- فعال‌سازی بدون ووکامرس ناموفق است.
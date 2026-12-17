# مستند سرویس‌های API (خلاصه فنی)

منبع رسمی: `BetaApiDoc (4) (1).pdf` — بازنگری 1.3.0.

| # | سرویس | متد | مسیر |
|---|--------|-----|------|
| 1 | توکن | POST | `/connect/token` |
| 2 | استعلام اعتبار | POST | `/beta/1.0/credit/{nationalCode}/inquiry` |
| 3 | OTP فروش | POST | `/beta/1.0/credit/{nationalCode}/request` |
| 4 | ثبت فروش | POST | `/beta/1.0/credit/{nationalCode}/consume` |
| 5 | لیست فروش | GET | `/beta/1.0/order/{yearMonth}/all` |
| 6 | اقساط فروش | GET* | `/beta/1.0/order/{id}/installments` |
| 7 | حذف فروش | DELETE | `/beta/1.0/order/{id}/delete` |
| 8 | حذف قسط | DELETE | `/beta/1.0/order/{id}/installments/{installmentId}/delete` |
| 9 | درخواست ویرایش | POST | `/beta/1.0/order/{id}/request` |
| 10 | ویرایش فروش | PUT | `/beta/1.0/order/{id}` |
| 11 | استعلام با requestId | GET | `/beta/1.0/order/{requestId}` |
| 12 | ماه‌های مجاز | GET | `/beta/1.0/date/validate` |

\* پیش‌فرض افزونه: GET (قابل تغییر در تنظیمات).

## پروفایل استاندارد اتصال (بانک)

در **رفاه بتا → اتصال بانک → اعمال پروفایل استاندارد بانک**:

- توکن: `application/x-www-form-urlencoded`
- سرویس‌ها: `Authorization: Bearer {token}` + `apikey` + `TerminalName`
- اقساط: GET

کلاس پیاده‌سازی: `Refah\Beta\API\BetaApi`
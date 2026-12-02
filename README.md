# المنتور مارکت (Elementor Market)

مارکت‌پلیس وردپرسی برای فروش پلاگین، کیت المنتور، قالب، فایل و پک — ساخته‌شده توسط [Weblabs](https://weblabs.ir) برای [elementor-market.ir](https://elementor-market.ir/).

## محتویات ریپو

| مسیر | توضیح |
|---|---|
| `elementor-market/` | قالب کامل (UI + منطق مارکت) |
| `elementor-market/modules/core/` | هسته: نقش‌ها، کمیسیون، تنظیمات، نظرات، گزارش |
| `elementor-market/modules/vendor/` | درخواست فروشندگی، تأیید ادمین، پنل فروشنده |
| `elementor-market/modules/wallet/` | کیف پول، hold، تسویه، کد تراکنش |
| `elementor-market/modules/digital/` | دانلود امن، نسخه، changelog، دمو |
| `elementor-market/modules/ticket/` | تیکت با دپارتمان |
| `elementor-market/modules/license-bridge/` | پل اتصال ارائه‌دهنده لایسنس |
| `design/figma-svg/` | خروجی‌های فیگما |

> از نسخه ۱.۲ منطق مارکت **داخل خود قالب** است؛ پلاگین جدا نصب نمی‌شود.
>
> از ۱.۲.۱ کیف پول: اعتبار سطح قلم سفارش، آزادسازی/تسویه اتمی، برگشت سفارش، نقش `em_finance`، و صف اختلاف مالی بعد از تسویه.

## پیش‌نیازها

- وردپرس ۶+
- PHP ۷.۴+
- افزونه **WooCommerce**
- (اختیاری) Elementor برای صفحه‌سازی

## نصب

1. پوشه `elementor-market` را در `wp-content/themes/` کپی و قالب را فعال کنید.
2. ووکامرس را نصب و فعال کنید.
3. یک‌بار **Settings → Permalinks → Save** بزنید.
4. در پیشخوان: **المنتور مارکت → تنظیمات** کمیسیون، hold و حداقل تسویه را تنظیم کنید.

اگر قبلاً پلاگین‌های `em-*` را جدا نصب کرده بودید، آن‌ها را **غیرفعال و حذف** کنید تا با ماژول‌های قالب تداخل نکنند. جداول دیتابیس همان‌ها می‌مانند.

## شورت‌کدها

| شورت‌کد | کاربرد |
|---|---|
| `[em_become_vendor]` | فرم درخواست فروشنده شدن |
| `[em_vendor_dashboard]` | پنل فروشنده |
| `[em_wallet]` | کیف پول و تسویه |
| `[em_my_downloads]` | دانلودهای خریدار |
| `[em_tickets]` | تیکت با دپارتمان |
| `[em_my_licenses]` | لایسنس‌ها (بعد از اتصال ارائه‌دهنده) |

## اتصال لایسنس

```php
add_filter( 'em_license_provider', function () {
    return new My_License_Provider(); // implements EM\LicenseBridge\ProviderInterface
} );
```

## نویسنده

Weblabs — https://weblabs.ir

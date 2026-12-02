# المنتور مارکت (Elementor Market)

مارکت‌پلیس وردپرسی برای فروش پلاگین، کیت المنتور، قالب، فایل و پک — ساخته‌شده توسط [Weblabs](https://weblabs.ir) برای [elementor-market.ir](https://elementor-market.ir/).

## محتویات ریپو

| مسیر | توضیح |
|---|---|
| `elementor-market/` | قالب وردپرس RTL (سازگار با ووکامرس و Elementor) |
| `plugins/em-core/` | هسته: نقش‌ها، کمیسیون، تنظیمات، نظرات، گزارش، لاگ |
| `plugins/em-vendor/` | درخواست فروشندگی، تأیید ادمین، پنل و پروفایل فروشنده |
| `plugins/em-wallet/` | کیف پول، hold، درخواست تسویه، کد تراکنش |
| `plugins/em-digital/` | دانلود امن، نسخه، changelog، سازگاری، دمو |
| `plugins/em-ticket/` | تیکت پشتیبانی با انتخاب دپارتمان |
| `plugins/em-license-bridge/` | پل اتصال پلاگین لایسنس جدا |

## پیش‌نیازها

- وردپرس ۶+
- PHP ۷.۴+
- افزونه **WooCommerce**
- (اختیاری) Elementor برای صفحه‌سازی

## نصب

1. پوشه `elementor-market` را در `wp-content/themes/` کپی کنید و قالب را فعال کنید.
2. پوشه‌های داخل `plugins/` را در `wp-content/plugins/` کپی و به ترتیب فعال کنید:
   1. `em-core`
   2. `em-vendor`
   3. `em-wallet`
   4. `em-digital`
   5. `em-ticket`
   6. `em-license-bridge`
3. یک‌بار **Settings → Permalinks → Save** بزنید (برای rewriteهای دانلود و فروشنده).
4. در پیشخوان: **المنتور مارکت → تنظیمات** کمیسیون، hold و حداقل تسویه را تنظیم کنید.

## شورت‌کدها

| شورت‌کد | کاربرد |
|---|---|
| `[em_become_vendor]` | فرم درخواست فروشنده شدن |
| `[em_vendor_dashboard]` | پنل فروشنده |
| `[em_wallet]` | کیف پول و تسویه |
| `[em_my_downloads]` | دانلودهای خریدار |
| `[em_tickets]` | تیکت با دپارتمان |
| `[em_my_licenses]` | لایسنس‌ها (بعد از اتصال پلاگین لایسنس) |

با فعال‌سازی قالب، صفحات مربوط به‌صورت خودکار ساخته می‌شوند.

## فلوهای اصلی

1. خریدار درخواست فروشندگی می‌دهد → مدیر تأیید/رد می‌کند.
2. فروشنده محصول می‌فروشد → مبلغ پس از دوره hold وارد موجودی قابل‌برداشت می‌شود.
3. فروشنده درخواست تسویه می‌دهد (با حداقل مبلغ و بازه زمانی) → مدیر تسویه می‌کند و **کد تراکنش** ثبت/ارسال می‌شود.
4. خریدار از پنل دانلود می‌کند؛ تیکت با انتخاب دپارتمان می‌سازد.

## اتصال لایسنس

پلاگین جدا را این‌طور وصل کنید:

```php
add_filter( 'em_license_provider', function () {
    return new My_License_Provider(); // implements EM\LicenseBridge\ProviderInterface
} );
```

## نویسنده

Weblabs — https://weblabs.ir

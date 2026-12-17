# آرابوک | AraBook — قالب و افزونه فروشگاه کتاب و کتاب صوتی

قالب اختصاصی وردپرس + افزونه همراه برای فروشگاه فارسی و راست‌چین «آرابوک»، روی **WordPress + WooCommerce + Elementor**.

> وضعیت: افزونه نسخه 1.2.1، قالب نسخه 1.2.0 — آماده نصب روی محیط آزمایشی (staging). پیش از انتشار عمومی، فهرست [کارهای باقی‌مانده](docs/08-limitations.md) را کامل کنید.

---

## معماری در یک نگاه

| لایه | مسئولیت | جایگاه |
|---|---|---|
| **افزونه `arabook-core`** | داده و منطق: نوع کتاب («کتاب»/«کتاب صوتی»)، نویسنده و گوینده، فیلدهای کتاب، فصل‌ها، قواعد فروش و تحویل کتاب صوتی، تنظیمات فروشگاه، اینماد، سئو و schema، اعتبارسنجی تسویه‌حساب ایران، ابزارک‌های المنتور، شورت‌کدها، ابزار راه‌اندازی، پایه درگاه پرداخت | `wp-content/plugins/arabook-core` |
| **قالب `arabook`** | فقط نمایش: سربرگ/پانوشت، چیدمان فروشگاه، کارت محصول، کشوی موبایل، حالت‌های خالی و خطا، استایل ووکامرس، فونت و رنگ | `wp-content/themes/arabook` |
| **ووکامرس** | محصول، قیمت، موجودی، سبد، تسویه‌حساب، سفارش، لغو و بازپرداخت، ارسال، مالیات، ایمیل‌ها، دانلود امن | افزونه رسمی |
| **المنتور (رایگان)** | ویرایش بصری صفحه اصلی و صفحه‌های محتوایی | افزونه رسمی |

چون داده‌ها در افزونه‌اند، **با تغییر قالب هیچ اطلاعاتی از محصولات از بین نمی‌رود**؛ قالب هم بدون افزونه خطا نمی‌دهد.

اصول:
- هیچ قالب ووکامرسی بازنویسی (override) نشده؛ همه‌چیز با هوک‌های استاندارد است ← با به‌روزرسانی ووکامرس قالب «قدیمی» نمی‌شود.
- تنظیمات تکراری ساخته نشده: پرداخت/ارسال/مالیات در ووکامرس، رنگ و فونت صفحه‌های المنتوری در «تنظیمات سایت» المنتور، لوگو در «هویت سایت» وردپرس.
- بدون jQuery در فرانت قالب، بدون Google Fonts، یک فایل CSS و یک فایل JS کوچک (defer).

## ساختار فایل‌ها

```
arabook/
├── README.md                     ← همین فایل
├── docs/                         ← راهنماها (فارسی)
│   ├── 01-installation.md        نصب و فعال‌سازی، هاست گره، به‌روزرسانی
│   ├── 02-elementor.md           ویرایش صفحه اصلی و ابزارک‌های المنتور
│   ├── 03-products.md            افزودن کتاب و کتاب صوتی، کلیدهای متا، درون‌ریزی CSV
│   ├── 04-shipping-tax-payment.md ارسال، مالیات و روش‌های پرداخت فعلی
│   ├── 05-payment-gateway.md     درگاه زرین‌پال و کارهای پس از دریافت درگاه سامان
│   ├── 06-plugins.md             افزونه‌های لازم و اختیاری
│   ├── 07-security.md            تدابیر امنیتی و موارد بازبینی انسانی
│   ├── 08-limitations.md         فرض‌ها، محدودیت‌ها، کارهای باقی‌مانده و گزارش آزمون
│   └── 09-login.md               ورود با موبایل (sms.ir / کاوه‌نگار) و گوگل
├── brand/                        ← لوگو و پالت اصلی (مرجع)
├── tools/build-zips.sh           ← ساخت فایل‌های zip قابل نصب
└── wp-content/
    ├── plugins/arabook-core/
    │   ├── arabook-core.php      سربرگ افزونه، autoloader، سازگاری HPOS
    │   ├── uninstall.php         داده محصولات را هرگز حذف نمی‌کند
    │   ├── includes/
    │   │   ├── functions.php                 توابع کمکی (arabook_get_option، تبدیل ارقام، شابک…)
    │   │   ├── class-plugin.php              راه‌انداز
    │   │   ├── class-taxonomies.php          book_format، book_author، book_narrator
    │   │   ├── class-product-display.php     نمایش اطلاعات کتاب در فروشگاه و صفحه محصول
    │   │   ├── class-audio-delivery.php      قواعد فروش/تحویل کتاب صوتی
    │   │   ├── class-structured-data.php     غنی‌سازی schema ووکامرس (Book/Audiobook)
    │   │   ├── class-seo.php                 عنوان/توضیحات سئو (فقط بدون افزونه سئو)
    │   │   ├── class-search.php              جست‌وجو در نویسنده، گوینده، ناشر، شابک
    │   │   ├── class-checkout.php            اعتبارسنجی تلفن و کد پستی ایران
    │   │   ├── class-shortcodes.php          بنر، محصولات، دسته‌ها (+ class-products-shortcode.php)
    │   │   ├── class-store-info.php          تماس، شبکه‌های اجتماعی، اینماد
    │   │   ├── class-filter-widget.php       ابزارک فیلتر نوع کتاب
    │   │   ├── class-importer.php            ستون‌های CSV ووکامرس
    │   │   ├── class-formatting.php          ارقام فارسی در قیمت (فقط نمایش)
    │   │   ├── class-security.php            پنهان‌کردن فهرست کاربران
    │   │   ├── class-icons.php               آیکون‌های SVG
    │   │   ├── admin/class-settings.php      صفحه «آرابوک ← تنظیمات»
    │   │   ├── admin/class-product-data.php  تب «اطلاعات کتاب» در ویرایش محصول
    │   │   ├── admin/class-setup.php         «آرابوک ← راه‌اندازی»
    │   │   ├── elementor/                    دسته و ۶ ابزارک المنتور
    │   │   └── payments/class-redirect-gateway.php  پایه انتزاعی درگاه (بدون ثبت/شبیه‌سازی)
    │   └── assets/ (admin.css، admin-product.js، front.css)
    └── themes/arabook/
        ├── style.css, functions.php, theme.json, screenshot.png
        ├── header.php, footer.php, index.php, front-page.php, page.php, single.php,
        │   archive.php, search.php, 404.php, comments.php, searchform.php, sidebar-shop.php
        ├── page-templates/template-full-width.php
        ├── template-parts/ (site-header, site-footer, content-*)
        ├── inc/ (setup, assets, icons, template-tags, customizer, elementor, woocommerce)
        └── assets/ (css/main.css, css/editor.css, js/theme.js, fonts/Vazirmatn, images/logo)
```

## نسخه‌های سازگار

| مؤلفه | حداقل | آزموده‌شده با |
|---|---|---|
| PHP | 8.1 | 8.3 |
| WordPress | 6.5 | 7.2 |
| WooCommerce | 9.0 | 11.4.0-rc.1 (آخرین نسخه مخزن وردپرس در زمان آزمون) |
| Elementor (رایگان) | 3.20 | 4.4.3 |

نام‌گذاری: پیشوند `arabook_` برای توابع/گزینه‌ها، `_arabook_` برای متای محصول، فضای‌نام `AraBook\Core` برای کلاس‌های افزونه، کلاس‌های CSS قالب با `ab-` و افزونه با `arabook-`، دامنه ترجمه `arabook` (قالب) و `arabook-core` (افزونه). رشته‌های رابط به‌صورت فارسی و قابل‌ترجمه (`__()`) نوشته شده‌اند.

## شروع سریع

```bash
bash tools/build-zips.sh
```

سپس طبق [راهنمای نصب](docs/01-installation.md):
1. ووکامرس و المنتور را نصب کنید.
2. `dist/arabook-core.zip` را از «افزونه‌ها ← افزودن ← بارگذاری» نصب و فعال کنید.
3. `dist/arabook-theme.zip` را از «نمایش ← پوسته‌ها ← افزودن» نصب و فعال کنید.
4. «پیشخوان ← آرابوک ← راه‌اندازی» را اجرا کنید.
5. «آرابوک ← تنظیمات» و تنظیمات ووکامرس را تکمیل کنید.

## اطلاعاتی که هنوز باید تکمیل شود

دامنه، اطلاعات تماس و نشانی، اینستاگرام و تلگرام، روش و هزینه ارسال، سیاست مرجوعی و قوانین فروش، شیوه تحویل و حقوق انتشار کتاب صوتی، درگاه پرداخت نهایی. محل وارد کردن هر کدام در [docs/08-limitations.md](docs/08-limitations.md#اطلاعات-در-انتظار-تکمیل) آمده است.

## مجوز

کد: GPL-2.0-or-later. فونت Vazirmatn: SIL Open Font License 1.1 (`assets/fonts/OFL.txt`). لوگو و هویت بصری متعلق به آرابوک است.

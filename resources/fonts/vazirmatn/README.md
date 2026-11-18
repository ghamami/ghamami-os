# فونت Vazirmatn (لوکال)

برای اینکه هیچ درخواستی به CDN نرود، فایل فونت را دستی اینجا بگذارید:

1. از ریلیز رسمی Vazirmatn (github.com/rastikerdar/vazirmatn) فایل
   `fonts/webfonts/Vazirmatn[wght].woff2` را دانلود کنید.
2. آن را با نام دقیق **`Vazirmatn-variable.woff2`** در همین پوشه قرار دهید.

(اگر ترجیح می‌دهید از npm استفاده کنید: `npm i vazirmatn` و فایل variable داخل پکیج را به همین نام کپی کنید.)

تا زمانی که فایل نباشد `npm run build` روی `url()` خطا می‌دهد.

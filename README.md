# NEXORA

منصة لإدارة المولات والمتاجر باستخدام Laravel 12 وMySQL.  
تضم بوابات لمالك المنصة ومدير المول والتاجر والزبون وموظف التجميع.  
تدعم المنتجات والمخزون والعروض والطلبات والتجميع والتسليم.  
تشمل الصلاحيات والتحقق بخطوتين والعربية والإنجليزية وترجمة AI محلية.

## التشغيل لأول مرة

المتطلبات: PHP 8.2+ وComposer وNode.js وMySQL.  
شغّل MySQL من XAMPP وأنشئ قاعدة **فارغة** باسم `nexora`. نفّذ داخل مجلد المشروع، واضبط اتصال MySQL في `.env` بعد نسخه:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
npm ci --prefix tools/local-translation --omit=dev
node tools/local-translation/worker.mjs --prepare
php artisan nexora:create-owner
php artisan serve
```

افتح: http://127.0.0.1:8000 — إعداد المكتبات ونموذج الترجمة يحتاج الإنترنت أول مرة.  
البيانات والصور المرفوعة محلياً ليست ضمن المستودع. [تفاصيل الإعداد عند الحاجة](docs/final/RUNBOOK.md).

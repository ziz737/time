# بناء APK لتوقيت الحصص — ملف واحد لعدة مدارس

## الفكرة
* الـ APK **عرض فقط** — يقرأ من `save-config.php?action=get_config` عبر رابط السيرفر.
* عند أول تشغيل: افتح `setup.html` (ترس في الفوتر) → أدخل رابط السيرفر وكلمة مرور الإدارة (`1234` الافتراضية أول مرة).
* التعديل/الحفظ يبقى **في المتصفح فقط** (`admin.html` على الاستضافة) — الـ APK لا يحفظ شيئًا محليًا ولا يحتوي `admin.html` أصلًا.
* رابط السيرفر يُخزَّن في الجهاز فقط (`localStorage['ksa-server-base']`):
  * جهاز المدرسة أ → `https://alhoody.com/time`
  * جهاز المدرسة ب → `https://ibnka.is-best.net/time`
  * نفس الـ APK يعمل للمدرستين.
* يقبل الرابط كما هو (`http://` أو `https://` أو بلا بروتوكول — يُجرّب https ثم http)، مع `/` زائدة أو لصق رابط ملف كامل، ولا يحفظ الرابط إلا بعد نجاح `ping`.
* الأيقونة: ساعة تناظرية مولّدة بـ `scripts/generate_clock_icon.py` (كل الأحجام في `mipmap-*` + `icon-192/512.png`).

## البناء (Capacitor — من مسار إنجليزي فقط مثل `D:\SchoolTime`)
> مهم: Gradle يفشل من مسار عربي (`non-ASCII`). انسخ المشروع إلى `D:\SchoolTime` وابنِ هناك.
```bash
npm install
npm run sync
npx cap open android
```
في `Android Studio`:
1. الأيقونة جاهزة في `mipmap-*` (أعد توليدها: `python scripts/generate_clock_icon.py`).
2. الإنترنت مفعّل (`INTERNET` + `network_security_config` يسمح `http` لروابط المدارس المُدخلة يدويًا).
3. `Build → Generate Signed App Bundle / APK`، أو من الطرفية: `gradlew assembleDebug`.
الناتج: `android/app/build_outputs/apk/debug/app-debug.apk` (موقّع بمفتاح Debug للتجربة/التثبيت المباشر).

## النشر على أي استضافة (لكل مدرسة)
ارفع: `index.html · admin.html · setup.html · manifest.json · sw.js · icon-*.png · apple-touch-icon.png · save-config.php · data/` إلى مجلد الموقع (مثل `public_html/time/`).
صلاحيات `data/` = `755` فقط. تحقق من:
* `https://SERVER/time/save-config.php?action=ping` يعيد `success:true`
* `https://SERVER/time/save-config.php?action=get_config` يعيد JSON البيانات
* إن أعاد الخادم صفحة حماية/تحدي (HTML) للطلبات غير المتصفحية، عطّل تحدي البوتات على `save-config.php` في لوحة الاستضافة.

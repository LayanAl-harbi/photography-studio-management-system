# Booking & Packages Service (نداء) — بورت 8001

## التشغيل (الخدمة جاهزة داخل المشروع)
```bash
cd services/booking-service
composer install
cp .env.example .env          # ثم عدّلي DB_PASSWORD إذا لزم
php artisan key:generate
```
أنشئي قاعدة بيانات فاضية اسمها `booking_packages_db` في MySQL، ثم:
```bash
php artisan migrate
php artisan db:seed           # باقات + مواعيد تجريبية
php artisan serve --port=8001
```
> `SEED_PHOTOGRAPHER_ID` و `SEED_PHOTOGRAPHER_NAME` في `.env` لازم يطابقون المصوّر في auth_db (تأكدي من الـ id عبر `GET :8002/api/admin/photographers` بتوكن الأدمن).
> خدمة Auth لازم تكون شغّالة على 8002.

## الـ Endpoints
| Method | Path | من يقدر |
|---|---|---|
| GET | /api/packages , /api/packages/{id} | الكل (بدون توكن) |
| POST/PUT/DELETE | /api/packages[/{id}] | admin |
| GET | /api/availabilities?photographer_id=&date= | أي مستخدم مسجّل (العميل يشوف الفاضي فقط) |
| POST/PUT/DELETE | /api/availabilities[/{id}] | admin، photographer (مواعيده فقط) |
| GET | /api/bookings , /api/bookings/{id} | client (حجوزاته) / photographer (المسندة له) / admin (الكل) / service |
| POST | /api/bookings | client, admin |
| PUT | /api/bookings/{id}  `{"status": "..."}` | admin / photographer (confirmed, completed) / client (cancelled) |
| DELETE | /api/bookings/{id} | client (حجزه) / admin — يلغي الحجز ويفرّغ الموعد |

حالات الحجز: `pending → confirmed → completed`، والإلغاء من pending أو confirmed.

## اختبار سريع (curl)
```bash
# 1) تسجيل دخول كعميل (من خدمة Layan)
curl -s -X POST http://127.0.0.1:8002/api/login -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"client@photostudio.com","password":"Test@12345"}'
# خذي token من الرد
TOKEN=ضعي_التوكن_هنا

# 2) الباقات والمواعيد
curl -s http://127.0.0.1:8001/api/packages
curl -s http://127.0.0.1:8001/api/availabilities -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"

# 3) حجز
curl -s -X POST http://127.0.0.1:8001/api/bookings -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"package_id":1,"availability_id":1}'

# 4) نفس الموعد مرة ثانية => 409 (منع الحجز المزدوج)
# 5) عميل يحاول POST /api/packages => 403
```

## التكامل مع الزميلات
- **Layan (Auth):** الخدمة تتحقق من التوكن عبر `GET {AUTH_SERVICE_URL}/api/user`، ولا تلمس auth_db.
- **Dana (Reviews):** تستدعي `GET /api/bookings/{id}` وترجع `{"booking": {id, status, client_id, photographer_id, ...}}` وهذا الشكل اللي يتوقعه كودها. وكذلك `GET /api/bookings` بنفس التوكن وترجع `{"data": [...]}`.
- **Jana (Dashboard):** كود الداشبورد الحالي يستدعي `/api/bookings` و `/api/packages` **بدون توكن**. الباقات مفتوحة فتشتغل، لكن الحجوزات ترجع 401 فيعرض بيانات تجريبية. الحل: تضيف Jana هذا الهيدر في `safeGet`:
  `Http::withHeaders(['X-Service-Key' => env('BOOKING_SERVICE_KEY')])->timeout(2)->get($url)`
  ونفس القيمة تحطينها عندك في `SERVICE_API_KEY`. حقول `time_slot` و `package_id` و `photographer_id` موجودة في كل حجز لأن الداشبورد يجمّع عليها.


## واجهة الموقع (Blade) — عربي / English
افتحي `http://127.0.0.1:8001` بعد تشغيل الخدمة.

| الصفحة | الرابط | من يدخلها |
|---|---|---|
| الباقات (الرئيسية) | `/` | الكل |
| تسجيل الدخول | `/login` | الكل (يمر عبر خدمة Layan، والتوكن يُحفظ في الـ session فقط) |
| حجز جلسة | `/book` | client, admin |
| حجوزاتي / الحجوزات | `/my-bookings` | الكل (كل دور يشوف حجوزاته) |
| المواعيد | `/schedule` | admin, photographer |
| إدارة الباقات | `/admin/packages` | admin |

- زر **العربية / English** في الشريط العلوي يبدّل اللغة والاتجاه (RTL) — الترجمة في `lang/ar.json`.
- صفحات الواجهة تستخدم نفس الـ API controllers، فالصلاحيات وقواعد منع الحجز المزدوج واحدة.
- أضفت عمود `photographer_name` في جدول `availabilities` (migration مستقل) عشان يظهر اسم المصوّر بدون استدعاء خدمة ثانية. هو يُنسخ من خدمة Auth لحظة إنشاء الموعد.
- لتجربة التدفق كاملاً: سجّلي دخول كأدمن ← أضيفي مصوّراً من خدمة Layan (`POST /api/admin/photographers`) ← أضيفي له مواعيد من `/schedule` ← سجّلي كعميل واحجزي من `/book`.


## ملاحظات التحقق والحماية
- عند إنشاء حجز بواسطة Admin، يتم التحقق من أن `client_id` يعود إلى عميل نشط عبر `GET /api/admin/users` في Auth Service؛ لا توجد علاقة قاعدة بيانات مباشرة بين الخدمتين.
- المصوّر لا يستطيع عرض أو تعديل مواعيد مصوّر آخر حتى لو أرسل `photographer_id` مختلفاً.
- تغيير حالة الحجز وإلغاءه يتم داخل معاملات قاعدة البيانات مع قفل سجل الحجز والموعد، ويتم تحرير الموعد عند الإلغاء.
- اختبارات حالات انتقال الحجز موجودة في `tests/Unit/BookingStatusTest.php`.

<?php
declare(strict_types=1);

/** Base data (settings, SMS templates, pages) and optional demo content. */
final class Seeder
{
    public static function base(): void
    {
        foreach (Settings::defaults() as $k => $v) {
            DB::run('INSERT IGNORE INTO settings (`key`,`value`) VALUES (?,?)', [$k, (string)$v]);
        }
        foreach (Sms::defaultTemplates() as [$key, $title, $body]) {
            DB::run('INSERT IGNORE INTO sms_templates (`key`,title,body,active) VALUES (?,?,?,1)', [$key, $title, $body]);
        }
        $pages = [
            ['terms', 'قوانین و شرایط', "<h2>نوبت‌دهی</h2><p>نوبت پس از ثبت و در صورت فعال بودن بیعانه، پس از پرداخت آن قطعی می‌شود. لطفا ۵ دقیقه قبل از زمان نوبت در سالن باشید. تاخیر بیش از ۱۵ دقیقه ممکن است باعث کوتاه شدن یا لغو خدمت شود.</p><h2>لغو و جابه‌جایی</h2><p>لغو یا جابه‌جایی نوبت تا چند ساعت پیش از زمان نوبت از پنل کاربری ممکن است (مهلت دقیق در صفحه نوبت نوشته شده). در این حالت بیعانه به کیف پول شما برمی‌گردد و در نوبت یا خرید بعدی قابل استفاده است.</p><h2>عدم مراجعه</h2><p>در صورت عدم مراجعه بدون اطلاع قبلی، بیعانه بازگردانده نمی‌شود و برای نوبت‌های بعدی پرداخت بیعانه الزامی خواهد بود.</p><h2>فروشگاه</h2><p>کالاها پس از پرداخت، حداکثر ظرف دو روز کاری ارسال می‌شوند. محصولات بهداشتی باز شده قابل مرجوع نیستند؛ کالای آسیب‌دیده یا اشتباه را تا ۷ روز تعویض می‌کنیم.</p>"],
            ['privacy', 'حریم خصوصی', "<p>شماره موبایل شما فقط برای ورود، اطلاع‌رسانی نوبت و سفارش استفاده می‌شود و در اختیار هیچ شخص یا شرکت دیگری قرار نمی‌گیرد. عکس نتیجه اصلاح فقط با اجازه شما در پرونده‌تان ذخیره می‌شود. می‌توانید در پنل کاربری پیامک‌های تبلیغاتی را خاموش کنید.</p>"],
            ['about', 'درباره ما', "<p>ما یک آرایشگاه مردانه کوچک با چند صندلی هستیم. هر نوبت را با زمان کافی می‌چینیم تا کسی عجله نکند: مشاوره کوتاه، اصلاح دقیق، شست‌وشو و حالت‌دهی. محصولاتی که روی صندلی برایتان استفاده می‌کنیم را می‌توانید از فروشگاه همین سایت بخرید.</p>"],
        ];
        foreach ($pages as [$slug, $title, $body]) {
            DB::run('INSERT IGNORE INTO pages (slug,title,body,updated_at) VALUES (?,?,?,?)', [$slug, $title, $body, now()]);
        }
        if (!(int)DB::val('SELECT COUNT(*) FROM faqs')) {
            $faqs = [
                ['چطور نوبت بگیرم؟', 'روی «رزرو نوبت» بزنید، خدمت و آرایشگر را انتخاب کنید، روز و ساعت را بزنید و با کدی که پیامک می‌شود وارد شوید. کل کار کمتر از یک دقیقه است.'],
                ['بیعانه چیست و کی برمی‌گردد؟', 'برای کم کردن نوبت‌های خالی، بخشی از مبلغ هنگام رزرو پرداخت می‌شود و از مبلغ نهایی کم می‌شود. اگر در مهلت مجاز لغو کنید، به کیف پول شما برمی‌گردد. مشتری‌های همیشگی بعد از چند مراجعه منظم بدون بیعانه رزرو می‌کنند.'],
                ['اگر وقت مورد نظرم پر بود؟', 'در صفحه انتخاب ساعت دکمه «اگه کنسل شد خبرم کن» را بزنید. اگر وقتی خالی شود، پیامک می‌گیرید و ۱۰ دقیقه آن وقت برای شما نگه داشته می‌شود.'],
                ['می‌توانم با دوستم یا پسرم همزمان بیایم؟', 'بله. در مرحله آخر رزرو، همراه اضافه کنید تا همزمان روی صندلی‌های جدا بنشینید.'],
                ['محصولات را کجا تحویل بگیرم؟', 'یا با پست و پیک برایتان می‌فرستیم، یا هنگام رزرو نوبت اضافه کنید تا روز نوبت روی صندلی تحویل بگیرید، بدون هزینه ارسال.'],
                ['کش‌بک چطور کار می‌کند؟', 'بخشی از مبلغ هر اصلاح به اعتبار فروشگاه شما اضافه می‌شود و در خرید بعدی محصولات از آن کم می‌شود.'],
            ];
            foreach ($faqs as $i => [$q, $a]) DB::insert('faqs', ['question' => $q, 'answer' => $a, 'sort' => $i, 'active' => 1]);
        }
    }

    public static function demo(): void
    {
        if ((int)DB::val('SELECT COUNT(*) FROM services')) return;
        $now = now();
        $cat = [];
        foreach (['مو' => 1, 'ریش و صورت' => 2, 'پوست و رنگ' => 3, 'پکیج‌ها' => 4] as $n => $s) {
            $cat[$n] = DB::insert('service_categories', ['name' => $n, 'sort' => $s, 'active' => 1]);
        }
        // name, cat, minutes, price, desc, price_from, deposit_mode, deposit_value
        $services = [
            ['فید و اسکین‌فید', 'مو', 45, 420000, 'محو شدن تدریجی کناره‌ها از صفر، بالای سر با قیچی یا ماشین، شست‌وشو و حالت‌دهی.'],
            ['اصلاح کلاسیک با قیچی', 'مو', 45, 380000, 'برای موهای بلندتر و مدل‌های کلاسیک؛ فرم دادن کامل فقط با قیچی.'],
            ['اصلاح با ماشین', 'مو', 30, 260000, 'کوتاه کردن یکدست با شانه‌های ماشین، خط پشت گردن و شقیقه.'],
            ['اصلاح مو کودک', 'مو', 30, 220000, 'برای زیر ۱۲ سال، با حوصله و بدون عجله.'],
            ['فرم‌دهی ریش', 'ریش و صورت', 25, 200000, 'کوتاه و هم‌سطح کردن ریش، خط گونه و گردن با تیغ، روغن ریش.'],
            ['شیو با تیغ و حوله داغ', 'ریش و صورت', 30, 260000, 'شیو کامل صورت با حوله داغ، کف گرم و افترشیو بدون الکل.'],
            ['خط ریش و ابرو', 'ریش و صورت', 15, 120000, 'مرتب کردن خط ریش و ابرو.'],
            ['پاکسازی پوست صورت', 'پوست و رنگ', 45, 650000, 'بخور، لایه‌برداری، بلک‌هد، ماسک و آبرسان.'],
            ['ماسک ذغال و بلک‌هد', 'پوست و رنگ', 20, 260000, 'پاکسازی سریع منافذ بینی و پیشانی.'],
            ['رنگ مو و پوشش سفیدی', 'پوست و رنگ', 45, 580000, 'رنگ طبیعی برای پوشاندن سفیدی، بدون حالت مصنوعی.'],
            ['پکیج مو و ریش', 'پکیج‌ها', 60, 560000, 'فید یا کلاسیک به‌همراه فرم‌دهی ریش؛ ارزان‌تر از جدا جدا.'],
            ['پکیج داماد', 'پکیج‌ها', 150, 3800000, 'مشاوره قبلی، اصلاح مو و صورت، پاکسازی پوست، براشینگ و حالت‌دهی ماندگار.', 1, 'fixed', 1000000],
        ];
        $svc = [];
        foreach ($services as $i => $s) {
            $svc[$s[0]] = DB::insert('services', [
                'category_id' => $cat[$s[1]], 'name' => $s[0], 'slug' => slugify($s[0]), 'description' => $s[4],
                'duration_min' => $s[2], 'buffer_min' => 0, 'price' => $s[3], 'price_from' => $s[5] ?? 0,
                'deposit_mode' => $s[6] ?? 'inherit', 'deposit_value' => $s[7] ?? 0, 'active' => 1, 'online' => 1, 'sort' => $i, 'created_at' => $now,
            ]);
        }
        $staff = [
            ['علی رضایی', 'استاد فید', 'فید,اسکین‌فید,ریش', 'assets/img/staff-1.jpg', 'دوازده سال پشت صندلی؛ فید تمیز و خط‌های دقیق کار اوست.'],
            ['مهدی کریمی', 'کلاسیک و قیچی', 'قیچی,کلاسیک,رنگ مو', 'assets/img/staff-3.jpg', 'مدل‌های کلاسیک و موی بلند را فقط با قیچی فرم می‌دهد.'],
            ['سینا احمدی', 'داماد و پوست', 'داماد,پاکسازی پوست,شیو', 'assets/img/work-dry.jpg', 'پکیج‌های داماد و پاکسازی پوست را از مشاوره تا حالت‌دهی آخر انجام می‌دهد.'],
        ];
        $st = [];
        foreach ($staff as $i => $s) {
            $id = DB::insert('staff', [
                'name' => $s[0], 'slug' => 'barber-' . ($i + 1), 'title' => $s[1], 'specialties' => $s[2], 'photo' => $s[3], 'bio' => $s[4],
                'chair_no' => (string)($i + 1), 'commission_service_pct' => 40, 'commission_product_pct' => 10, 'accepts_online' => 1, 'active' => 1, 'sort' => $i, 'created_at' => $now,
            ]);
            $st[] = $id;
            // Sat–Thu 10:00–21:00, break 14:00–15:00. Friday: only the first barber 10–15.
            for ($w = 0; $w <= 5; $w++) {
                DB::insert('staff_hours', ['staff_id' => $id, 'weekday' => $w, 'start_time' => '10:00:00', 'end_time' => '21:00:00', 'kind' => 'work']);
                DB::insert('staff_hours', ['staff_id' => $id, 'weekday' => $w, 'start_time' => '14:00:00', 'end_time' => '15:00:00', 'kind' => 'break']);
            }
            if ($i === 0) DB::insert('staff_hours', ['staff_id' => $id, 'weekday' => 6, 'start_time' => '10:00:00', 'end_time' => '15:00:00', 'kind' => 'work']);
            DB::insert('chairs', ['label' => 'صندلی ' . ($i + 1), 'token' => strtolower(random_code(8)), 'staff_id' => $id]);
        }
        // Who does what
        $map = [
            0 => ['فید و اسکین‌فید', 'اصلاح با ماشین', 'اصلاح مو کودک', 'فرم‌دهی ریش', 'خط ریش و ابرو', 'پکیج مو و ریش', 'شیو با تیغ و حوله داغ'],
            1 => ['اصلاح کلاسیک با قیچی', 'فید و اسکین‌فید', 'اصلاح با ماشین', 'اصلاح مو کودک', 'فرم‌دهی ریش', 'رنگ مو و پوشش سفیدی', 'پکیج مو و ریش', 'خط ریش و ابرو'],
            2 => ['پکیج داماد', 'پاکسازی پوست صورت', 'ماسک ذغال و بلک‌هد', 'شیو با تیغ و حوله داغ', 'اصلاح کلاسیک با قیچی', 'فرم‌دهی ریش', 'خط ریش و ابرو', 'پکیج مو و ریش'],
        ];
        foreach ($map as $i => $names) foreach ($names as $n) DB::insert('staff_services', ['staff_id' => $st[$i], 'service_id' => $svc[$n]]);

        $pc = [];
        foreach (['حالت‌دهنده مو' => 'styling', 'مراقبت ریش' => 'beard', 'شامپو و مراقبت' => 'care', 'ابزار' => 'tools'] as $n => $slug) {
            $pc[$slug] = DB::insert('product_categories', ['name' => $n, 'slug' => $slug, 'sort' => count($pc), 'active' => 1]);
        }
        // name, cat, price, sale, image, hair_types, finish, hold, short, featured
        $products = [
            ['کلی مات «سنگ»', 'styling', 690000, null, 'p-clay', 'straight,wavy', 'matte', 'strong', 'نگه‌داری قوی تمام روز، بدون برق؛ برای فید و مدل‌های بافت‌دار.', 1],
            ['پماد براق کلاسیک', 'styling', 620000, 560000, 'p-pomade-1', 'straight,wavy', 'shine', 'medium', 'برای مدل‌های عقب‌شانه و کلاسیک؛ با آب شسته می‌شود.', 1],
            ['واکس طبیعی نیمه‌مات', 'styling', 540000, null, 'p-wax', 'straight,wavy,curly', 'natural', 'medium', 'کمی براقیت، قابل‌شکل‌دهی دوباره در طول روز.', 0],
            ['پودر حجم‌دهنده', 'styling', 480000, null, 'p-pomade-2', 'thin,straight', 'matte', 'light', 'برای موی نازک و کم‌پشت؛ حجم از ریشه بدون سنگینی.', 1],
            ['تونیک نمک دریا', 'styling', 450000, null, 'p-tonic', 'wavy,curly,thin', 'natural', 'light', 'اسپری قبل از سشوار برای بافت و حالت ساحلی.', 0],
            ['روغن ریش سدر و پرتقال', 'beard', 520000, null, 'p-oil', null, null, null, 'نرم کردن ریش و جلوگیری از خارش؛ چند قطره بعد از حمام.', 1],
            ['بالم ریش', 'beard', 490000, null, 'p-bottles', null, null, null, 'مرتب نگه داشتن موهای سرکش ریش با نگه‌داری سبک.', 0],
            ['شامپو ضدشوره چای سبز', 'care', 380000, 340000, 'p-shampoo', null, null, null, 'برای استفاده روزانه؛ پوست سر را خشک نمی‌کند.', 0],
        ];
        $pid = [];
        foreach ($products as $i => $p) {
            $pid[$p[4]] = DB::insert('products', [
                'category_id' => $pc[$p[1]], 'name' => $p[0], 'slug' => slugify($p[0]), 'brand' => 'Studio', 'sku' => 'SKU-' . (100 + $i),
                'short_desc' => $p[8], 'description' => $p[8] . "\n\nاین محصول را آرایشگرهای ما روی صندلی استفاده می‌کنند.",
                'how_to_use' => 'به اندازه یک نخود بین کف دست‌ها گرم کنید و روی موی خشک یا کمی نمدار پخش کنید.',
                'price' => $p[2], 'sale_price' => $p[3], 'stock' => 12 + $i, 'image' => 'assets/img/' . $p[4] . '.jpg',
                'hair_types' => $p[5], 'finish' => $p[6], 'hold' => $p[7], 'featured' => $p[9], 'active' => 1, 'created_at' => $now,
            ]);
        }
        // Click & collect suggestions
        DB::update('services', ['related_products' => $pid['p-clay'] . ',' . $pid['p-pomade-1']], 'id=?', [$svc['فید و اسکین‌فید']]);
        DB::update('services', ['related_products' => $pid['p-pomade-1'] . ',' . $pid['p-wax']], 'id=?', [$svc['اصلاح کلاسیک با قیچی']]);
        DB::update('services', ['related_products' => $pid['p-oil'] . ',' . $pid['p-bottles']], 'id=?', [$svc['فرم‌دهی ریش']]);
        DB::update('services', ['related_products' => $pid['p-oil'] . ',' . $pid['p-clay']], 'id=?', [$svc['پکیج مو و ریش']]);
        DB::update('services', ['related_products' => $pid['p-shampoo']], 'id=?', [$svc['پاکسازی پوست صورت']]);

        DB::insert('membership_plans', ['name' => 'اشتراک ماهانه نقره‌ای', 'description' => 'برای کسی که هر دو هفته یک بار اصلاح می‌کند.', 'price' => 1050000, 'duration_days' => 30,
            'perks' => json_encode([['service_id' => $svc['فید و اسکین‌فید'], 'count' => 2], ['service_id' => $svc['فرم‌دهی ریش'], 'count' => 2]]), 'shop_discount_pct' => 10, 'active' => 1, 'sort' => 1, 'created_at' => $now]);
        DB::insert('membership_plans', ['name' => 'اشتراک ماهانه طلایی', 'description' => 'اصلاح هفتگی، ریش و یک پاکسازی پوست در ماه.', 'price' => 2350000, 'duration_days' => 30,
            'perks' => json_encode([['service_id' => $svc['فید و اسکین‌فید'], 'count' => 4], ['service_id' => $svc['فرم‌دهی ریش'], 'count' => 4], ['service_id' => $svc['پاکسازی پوست صورت'], 'count' => 1]]), 'shop_discount_pct' => 15, 'active' => 1, 'sort' => 2, 'created_at' => $now]);

        DB::insert('offpeak_rules', ['title' => 'صبح‌های خلوت یکشنبه', 'weekday' => 1, 'start_time' => '10:00:00', 'end_time' => '13:00:00', 'discount_pct' => 15, 'active' => 1]);
        DB::insert('offpeak_rules', ['title' => 'صبح‌های خلوت سه‌شنبه', 'weekday' => 3, 'start_time' => '10:00:00', 'end_time' => '13:00:00', 'discount_pct' => 15, 'active' => 1]);

        DB::insert('coupons', ['code' => 'WELCOME10', 'title' => 'نوبت اول', 'type' => 'percent', 'value' => 10, 'max_discount' => 100000, 'scope' => 'booking', 'per_user_limit' => 1, 'active' => 1, 'created_at' => $now]);

        $looks = [
            ['اسکین‌فید با بالای بافت‌دار', 'work-razor', 'round,oval', 'straight,wavy', $st[0], 'فید و اسکین‌فید'],
            ['کلاسیک قیچی', 'work-scissors', 'oval,long,square', 'straight,wavy', $st[1], 'اصلاح کلاسیک با قیچی'],
            ['کوتاه تمیز با ریش فرم‌دار', 'work-beard', 'round,square', 'curly,wavy', $st[0], 'پکیج مو و ریش'],
            ['کراپ با شانه کم', 'work-cut', 'oval,square', 'straight,thin', $st[1], 'اصلاح با ماشین'],
            ['حجم و بافت برای موی نازک', 'work-shears', 'long,oval', 'thin', $st[1], 'اصلاح کلاسیک با قیچی'],
            ['براشینگ داماد', 'work-dry', 'oval,round,square,long', 'straight,wavy', $st[2], 'پکیج داماد'],
        ];
        foreach ($looks as $i => $l) {
            DB::insert('gallery', ['title' => $l[0], 'image' => 'assets/img/' . $l[1] . '.jpg', 'face_shapes' => $l[2], 'hair_types' => $l[3], 'staff_id' => $l[4], 'service_id' => $svc[$l[5]], 'is_lookbook' => 1, 'active' => 1, 'sort' => $i, 'created_at' => $now]);
        }
    }
}

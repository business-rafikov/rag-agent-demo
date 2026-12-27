<?php

declare(strict_types=1);

/**
 * What the full dataset adds to the catalogue of the sample. Everything is invented.
 * suppliers: language, name, Latin name, other spellings, city, prefix of invoice numbers, source of the prices, kind, products
 * people: Latin name, name in its own script, language, job
 */
$suppliers = [
    'kelstrand' => ['en', 'Kelstrand Timber Ltd', null, ['Kelstrand Timbers', 'Kellstrand Timber'], 'Port Vell', 'KT-', 'contract', 'goods', ['timber', 'plywood']],
    'orrinfield' => ['en', 'Orrinfield Paints Ltd', null, ['Orrinfield Paint', 'Orinfield Paints'], 'Tessarin', 'OP-', 'contract', 'goods', ['paint', 'primer']],
    'dunmarrow' => ['en', 'Dunmarrow Safety Supplies', null, ['Dunmarrow Safety', 'Dunmarow Supplies'], 'Port Vell', 'DS', 'price_list', 'goods', ['helmet', 'gloves']],
    'ashcombe' => ['en', 'Ashcombe Plant Hire', null, ['Ashcombe Hire', 'Ashcomb Plant'], 'Port Vell', 'APH', 'contract', 'service', ['crane', 'excavator']],
    'pellworth' => ['en', 'Pellworth Grounds Care', null, ['Pellworth Gardens', 'Pelworth Grounds'], 'Tessarin', 'PG-', 'contract', 'service', ['gardening']],
    'quillmere' => ['en', 'Quillmere Translations', null, ['Quillmere', 'Quilmere Translation'], 'Port Vell', 'QT', 'price_list', 'service', ['translation']],
    'tarnbrook' => ['en', 'Tarnbrook Portable Toilets', null, ['Tarnbrook Toilets', 'Tarnbrooke'], 'Qasr Delm', 'TB-', 'price_list', 'service', ['toilet']],
    'valtombe' => ['fr', 'Briqueterie Valtombe SARL', null, ['Briques Valtombe', 'Valtombe Brick'], 'Saint-Aubry', 'BV-', 'contract', 'goods', ['brick', 'paving']],
    'sermoisel' => ['fr', 'Peintures Sermoisel', null, ['Sermoisel', 'Sermoizel Peintures'], 'Saint-Aubry', 'PS', 'price_list', 'goods', ['paint', 'adhesive']],
    'corvenay' => ['fr', 'Menuiseries Corvenay SAS', null, ['Corvenay', 'Menuiserie Corvenet'], 'Port Vell', 'MC-', 'contract', 'goods', ['window', 'timber']],
    'luzarchet' => ['fr', 'Isolation Luzarchet', null, ['Luzarchet', 'Lusarchet Isolation'], 'Saint-Aubry', 'IL/', 'contract', 'goods', ['insulation', 'plasterboard']],
    'mervaux' => ['fr', 'Espaces Verts Mervauxel', null, ['Mervauxel', 'Mervauxelle Jardins'], 'Saint-Aubry', 'EV-', 'contract', 'service', ['gardening']],
    'tillancourt' => ['fr', 'Location Tillancourt', null, ['Tillancourt', 'Tilancourt Location'], 'Port Vell', 'LT', 'price_list', 'service', ['crane', 'excavator']],
    'gidrotrub' => ['ru', 'ООО «Гидротрубник»', 'Gidrotrubnik LLC', ['Гидротрубник', 'OOO Gidrotrubnik'], 'Port Vell', 'ГТ-', 'contract', 'goods', ['pipe', 'valve']],
    'lesomirsk' => ['ru', 'ООО «Лесомирск»', 'Lesomirsk LLC', ['Лесомирск', 'Lesomirsk Wood'], 'Tessarin', 'ЛМ-', 'contract', 'goods', ['timber', 'plywood']],
    'kirpichedar' => ['ru', 'ООО «Кирпичедар»', 'Kirpichedar LLC', ['Кирпичедар', 'Kirpitchedar'], 'Port Vell', 'КД-', 'price_list', 'goods', ['brick']],
    'svetorin' => ['ru', 'ООО «Светорин»', 'Svetorin LLC', ['Светорин', 'Svetoryn'], 'Port Vell', 'СР-', 'price_list', 'goods', ['lamp', 'socket']],
    'chistodvor' => ['ru', 'ООО «Чистодвор»', 'Chistodvor LLC', ['Чистодвор', 'Tchistodvor'], 'Tessarin', 'ЧД-', 'contract', 'service', ['hourly_cleaning']],
    'kranoved' => ['ru', 'ООО «Крановед»', 'Kranoved LLC', ['Крановед', 'OOO Kranoved'], 'Port Vell', 'КР-', 'contract', 'service', ['crane']],
    'nurhadim' => ['ar', 'شركة نورهديم للإنارة', 'Nurhadim Lighting Co.', ['Nour Hadim', 'نورهديم'], 'Qasr Delm', 'NH-', 'contract', 'goods', ['lamp', 'socket']],
    'safwaran' => ['ar', 'شركة صفوران للأدوات الصحية', 'Safwaran Sanitary Co.', ['Safouran Sanitary', 'صفوران'], 'Qasr Delm', 'SF-', 'price_list', 'goods', ['tap', 'pipe']],
    'dahanis' => ['ar', 'دهانات داهانيس', 'Dahanis Paints', ['Dahaniss', 'داهانيس'], 'Port Vell', 'DH-', 'price_list', 'goods', ['paint', 'primer']],
    'rukhamar' => ['ar', 'شركة رخامار للبلاط', 'Rukhamar Tiles Co.', ['Roukhamar', 'رخامار'], 'Qasr Delm', 'RK-', 'price_list', 'goods', ['tile', 'adhesive']],
    'amanir' => ['ar', 'شركة أمانير للحراسة', 'Amanir Guarding Co.', ['Amaneer Guards', 'أمانير'], 'Port Vell', 'AM-', 'price_list', 'service', ['guard']],
    'naqlaan' => ['ar', 'شركة نقلان لتأجير المعدات', 'Naqlaan Equipment Rental', ['Naklan Rental', 'نقلان'], 'Qasr Delm', 'NQ-', 'contract', 'service', ['excavator', 'crane']],
    'ispatika' => ['hi', 'इस्पातिका ट्रेडर्स', 'Ispatika Traders', ['Ispathika Traders', 'इस्पातिका'], 'Port Vell', 'IT/', 'contract', 'goods', ['rebar', 'mesh']],
    'rangolika' => ['hi', 'रंगोलिका पेंट्स', 'Rangolika Paints', ['Rangolica', 'रंगोलिका'], 'Tessarin', 'RP/', 'price_list', 'goods', ['paint', 'primer']],
    'eentvahini' => ['hi', 'ईंटवाहिनी सप्लायर्स', 'Eentvahini Suppliers', ['Entvahini', 'ईंटवाहिनी'], 'Port Vell', 'EV/', 'price_list', 'goods', ['brick', 'sand']],
    'vidyutara' => ['hi', 'विद्युतारा इलेक्ट्रिकल्स', 'Vidyutara Electricals', ['Vidhyutara', 'विद्युतारा'], 'Port Vell', 'VE/', 'price_list', 'goods', ['cable', 'switch']],
    'bagbanika' => ['hi', 'बागबानिका सेवा', 'Bagbanika Services', ['Baghbanika', 'बागबानिका'], 'Tessarin', 'BS/', 'contract', 'service', ['gardening']],
    'dhulaika' => ['hi', 'धुलाइका लॉन्ड्री', 'Dhulaika Laundry', ['Dhulayka', 'धुलाइका'], 'Port Vell', 'DL/', 'price_list', 'service', ['laundry']],
    'yunqiao' => ['zh', '云樵木业有限公司', 'Yunqiao Timber Co.', ['Yun Qiao Wood', '云樵木业'], 'Port Vell', 'YQ', 'contract', 'goods', ['timber', 'plywood']],
    'mingzhao' => ['zh', '明沼照明有限公司', 'Mingzhao Lighting Co.', ['Ming Zhao Light', '明沼照明'], 'Tessarin', 'MZ', 'price_list', 'goods', ['lamp', 'socket']],
    'shuilan' => ['zh', '水澜管业有限公司', 'Shuilan Pipes Co.', ['Shui Lan Pipe', '水澜管业'], 'Port Vell', 'SL', 'contract', 'goods', ['pipe', 'valve']],
    'lanting' => ['zh', '岚汀门窗有限公司', 'Lanting Windows & Doors Co.', ['Lan Ting Doors', '岚汀门窗'], 'Tessarin', 'LW', 'price_list', 'goods', ['window', 'door']],
    'qingyue' => ['zh', '清岳保洁有限公司', 'Qingyue Cleaning Co.', ['Qing Yue Clean', '清岳保洁'], 'Port Vell', 'QY', 'contract', 'service', ['hourly_cleaning']],
    'dajiang' => ['zh', '大绛机械租赁有限公司', 'Dajiang Machinery Rental Co.', ['Da Jiang Rental', '大绛机械'], 'Port Vell', 'DJ', 'price_list', 'service', ['crane', 'excavator']],
    'angkrong' => ['km', 'សហគ្រាស អង្គ្រងឥដ្ឋ', 'Angkrong Brick Enterprise', ['Angkrong Bricks', 'អង្គ្រងឥដ្ឋ'], 'Tessarin', 'AK', 'contract', 'goods', ['brick', 'sand']],
    'soriyapich' => ['km', 'ក្រុមហ៊ុន សុរិយាពេជ្រថ្ម', 'Soriyapich Cement Co.', ['Soriya Pich', 'សុរិយាពេជ្រថ្ម'], 'Port Vell', 'SP', 'price_list', 'goods', ['cement', 'mortar']],
    'sovanreach' => ['km', 'សោវណ្ណរាជរន្ទា', 'Sovanreach Scaffolding', ['Sovan Reach', 'សោវណ្ណរាជ'], 'Tessarin', 'SV', 'contract', 'service', ['scaffold']],
    'mekarong' => ['km', 'ក្រុមហ៊ុន មេការុងសន្តិសុខ', 'Mekarong Security', ['Mekarong Guard', 'មេការុង'], 'Port Vell', 'MK', 'price_list', 'service', ['guard']],
    'phkarath' => ['km', 'សួនច្បារ ផ្ការ័ត្នា', 'Phkarathna Gardens', ['Phka Rathna', 'ផ្ការ័ត្នា'], 'Tessarin', 'PR', 'price_list', 'service', ['gardening']],
    'birhanoch' => ['am', 'ብርሃኖች ኤሌክትሪክ', 'Birhanoch Electric', ['Berhanoch Electric', 'ብርሃኖች'], 'Tessarin', 'BE-', 'price_list', 'goods', ['lamp', 'socket']],
    'dingayta' => ['am', 'ድንጋይታ የግንባታ እቃዎች', 'Dingayta Building Materials', ['Dingaita Materials', 'ድንጋይታ'], 'Port Vell', 'DM-', 'contract', 'goods', ['gravel', 'paving']],
    'tsidatu' => ['am', 'ጽዳቱ የጽዳት አገልግሎት', 'Tsidatu Cleaning Services', ['Tsedatu Cleaning', 'ጽዳቱ'], 'Port Vell', 'TC-', 'price_list', 'service', ['hourly_cleaning']],
    'zebenyaw' => ['am', 'ዘበኛው የጥበቃ ድርጅት', 'Zebenyaw Guards', ['Zebegnaw Guards', 'ዘበኛው'], 'Tessarin', 'ZG-', 'contract', 'service', ['guard']],
];
$people = fn(array $rows) => array_map(
    fn($p) => ['name' => $p[0], 'native' => $p[1] ?? $p[0], 'lang' => $p[2], 'role' => $p[3] ?? null],
    $rows,
);

/** Invoices per kind of supplier. Only goods have delivery notes. */
$invoices = ['goods' => 680, 'service' => 775];
$layouts = ['classic', 'banner', 'boxed', 'plain'];
$formats = ['nested', 'flat', 'attributes'];
$bilingual = ['ar', 'zh', 'km', 'am'];
$kinds = array_column($suppliers, 7);
$share = function (string $kind, int $n) use ($invoices, $kinds): int {
    $before = count(array_keys(array_slice($kinds, 0, $n), $kind, true));
    $suppliers = count(array_keys($kinds, $kind, true));

    return intdiv($invoices[$kind], $suppliers) + ($before < $invoices[$kind] % $suppliers ? 1 : 0);
};

return [
    'suppliers' => array_combine(array_keys($suppliers), array_map(
        fn($s, $n) => [
            'lang' => $s[0],
            'name' => $s[1],
            'latin' => $s[2] ?? $s[1],
            'aliases' => $s[3],
            'city' => $s[4],
            'prefix' => $s[5],
            'source' => $s[6],
            'kind' => $s[7],
            'invoices' => $share($s[7], $n),
            'look' => [
                'layout' => $layouts[$n % count($layouts)],
                'xml' => $formats[$n % count($formats)],
                'is_bilingual' => in_array($s[0], $bilingual, true),
                'has_hand_note' => $n % 3 === 0 && $s[0] !== 'ru',
            ],
            'products' => $s[8],
        ],
        $suppliers,
        range(0, count($suppliers) - 1),
    )),

    'products' => [
        'timber' => ['price' => [310, 420], 'qty' => [2, 14, 1], 'unit' => 'm', 'en' => 'Structural timber beam 12 m', 'alt' => 'Timber beam 12m', 'fr' => 'Poutre en bois de charpente 12 m', 'ru' => 'Брус строительный 12 м', 'zh' => '建筑木梁 12 米'],
        'plywood' => ['price' => [24, 36], 'qty' => [40, 160, 10], 'unit' => 'pc', 'en' => 'Plywood sheet 18 mm', 'alt' => 'Ply 18mm', 'ru' => 'Фанера 18 мм, лист', 'zh' => '胶合板 18 毫米'],
        'paint' => ['price' => [38, 56], 'qty' => [20, 90, 5], 'unit' => 'pc', 'en' => 'Wall paint white, 10 l bucket', 'alt' => 'White emulsion 10L', 'fr' => 'Peinture murale blanche, seau de 10 l', 'ar' => 'دهان جدران أبيض، دلو 10 لتر', 'hi' => 'सफ़ेद दीवार पेंट, 10 लीटर'],
        'primer' => ['price' => [27, 39], 'qty' => [10, 60, 5], 'unit' => 'pc', 'en' => 'Primer, 10 l bucket', 'alt' => 'Undercoat 10L', 'ar' => 'طلاء أساس، دلو 10 لتر', 'hi' => 'प्राइमर, 10 लीटर'],
        'helmet' => ['price' => [14, 22], 'qty' => [10, 80, 5], 'unit' => 'pc', 'en' => 'Safety helmet, yellow', 'alt' => 'Hard hat yellow'],
        'gloves' => ['price' => [3, 6], 'qty' => [50, 300, 25], 'unit' => 'pc', 'en' => 'Work gloves, pair', 'alt' => 'Gloves (pair)'],
        'crane' => ['price' => [420, 560], 'qty' => [1, 7, 1], 'unit' => 'day', 'en' => 'Mobile crane with operator', 'alt' => 'Crane hire 40t', 'fr' => 'Grue mobile avec opérateur', 'ru' => 'Аренда автокрана с машинистом', 'ar' => 'رافعة متنقلة مع مشغّل', 'zh' => '汽车起重机（含操作员）'],
        'excavator' => ['price' => [260, 350], 'qty' => [1, 8, 1], 'unit' => 'day', 'en' => 'Mini excavator hire', 'alt' => 'Digger 5t', 'fr' => 'Location de mini-pelle', 'ar' => 'تأجير حفارة صغيرة', 'zh' => '小型挖掘机租赁'],
        'gardening' => ['price' => [21, 32], 'qty' => [16, 60, 4], 'unit' => 'hour', 'en' => 'Garden maintenance', 'alt' => 'Gardener, hourly', 'fr' => 'Entretien des espaces verts', 'hi' => 'बगीचे की देखभाल', 'km' => 'ថែទាំសួនច្បារ'],
        'translation' => ['price' => [24, 34], 'qty' => [5, 60, 5], 'unit' => 'pc', 'en' => 'Certified translation, page', 'alt' => 'Translation p.p.'],
        'toilet' => ['price' => [4, 6.5], 'qty' => [30, 135, 15], 'unit' => 'day', 'en' => 'Portable toilet, hire and service', 'alt' => 'Site WC hire'],
        'brick' => ['price' => [0.6, 0.95], 'qty' => [2000, 9000, 500], 'unit' => 'pc', 'en' => 'Clay facing brick', 'alt' => 'Brick, facing', 'fr' => 'Brique de parement en terre cuite', 'ru' => 'Кирпич керамический лицевой', 'hi' => 'पकी मिट्टी की ईंट', 'km' => 'ឥដ្ឋដីដុត'],
        'paving' => ['price' => [16, 24], 'qty' => [60, 260, 20], 'unit' => 'm2', 'en' => 'Concrete paving slab', 'alt' => 'Paver, concrete', 'fr' => 'Dalle de pavage en béton', 'am' => 'የኮንክሪት ንጣፍ ድንጋይ'],
        'adhesive' => ['price' => [9, 14], 'qty' => [40, 200, 10], 'unit' => 'bag', 'en' => 'Tile adhesive, 25 kg', 'alt' => 'Tile glue 25kg', 'fr' => 'Colle à carrelage, sac de 25 kg', 'ar' => 'لاصق بلاط، كيس 25 كغ'],
        'window' => ['price' => [165, 240], 'qty' => [6, 36, 2], 'unit' => 'pc', 'en' => 'Double-glazed window 120×140 cm', 'alt' => 'Window 1200x1400', 'fr' => 'Fenêtre double vitrage 120×140 cm', 'zh' => '双层玻璃窗 120×140 厘米'],
        'insulation' => ['price' => [11, 17], 'qty' => [80, 400, 20], 'unit' => 'm2', 'en' => 'Mineral wool insulation 10 cm', 'alt' => 'Rockwool 100mm', 'fr' => 'Laine minérale 10 cm'],
        'plasterboard' => ['price' => [7, 11], 'qty' => [60, 320, 20], 'unit' => 'pc', 'en' => 'Plasterboard sheet 12.5 mm', 'alt' => 'Drywall 12,5', 'fr' => 'Plaque de plâtre 12,5 mm'],
        'pipe' => ['price' => [4.2, 7.5], 'qty' => [100, 600, 50], 'unit' => 'm', 'en' => 'Water pipe PP-R 25 mm', 'alt' => 'PPR pipe d25', 'ru' => 'Труба полипропиленовая 25 мм', 'ar' => 'أنبوب مياه 25 مم', 'zh' => 'PP-R 水管 25 毫米'],
        'valve' => ['price' => [12, 21], 'qty' => [20, 120, 10], 'unit' => 'pc', 'en' => 'Ball valve 25 mm', 'alt' => 'Valve d25', 'ru' => 'Кран шаровой 25 мм', 'zh' => '球阀 25 毫米'],
        'lamp' => ['price' => [15, 29], 'qty' => [20, 160, 10], 'unit' => 'pc', 'en' => 'Corridor LED lamp 24 W', 'alt' => 'LED fitting 24W', 'ru' => 'Светильник светодиодный 24 Вт', 'ar' => 'مصباح ممرات LED 24 واط', 'zh' => '走廊LED灯 24 瓦', 'am' => 'የኮሪደር LED መብራት 24 ዋት'],
        'socket' => ['price' => [3.5, 7], 'qty' => [40, 300, 20], 'unit' => 'pc', 'en' => 'Wall socket, earthed', 'alt' => 'Power outlet', 'ru' => 'Розетка с заземлением', 'ar' => 'مقبس جداري مؤرّض', 'zh' => '接地墙壁插座', 'am' => 'የግድግዳ ሶኬት'],
        'tap' => ['price' => [32, 58], 'qty' => [6, 60, 6], 'unit' => 'pc', 'en' => 'Kitchen tap', 'alt' => 'Mixer tap', 'ar' => 'خلاط مطبخ'],
        'laundry' => ['price' => [2.1, 3.4], 'qty' => [80, 320, 20], 'unit' => 'pc', 'en' => 'Laundry of work clothes, per item', 'alt' => 'Workwear laundry', 'hi' => 'काम के कपड़ों की धुलाई'],
        'hourly_cleaning' => ['price' => [14, 21], 'qty' => [40, 160, 10], 'unit' => 'hour', 'en' => 'Cleaning by the hour', 'alt' => 'Cleaner, hourly', 'ru' => 'Почасовая уборка помещений', 'zh' => '计时保洁服务', 'am' => 'በሰዓት የሚከፈል ጽዳት'],
        // More languages for products of the sample
        'tile' => ['ar' => 'بلاط أرضيات 60×60 سم'],
        'guard' => ['ar' => 'حراسة ليلية', 'km' => 'យាមពេលយប់'],
        'rebar' => ['hi' => 'इस्पात सरिया 12 मिमी'],
        'mesh' => ['hi' => 'वेल्डेड जाली, शीट'],
        'sand' => ['hi' => 'धुली हुई रेत 0-4 मिमी', 'km' => 'ខ្សាច់លាង 0-4 ម.ម'],
        'gravel' => ['am' => 'ጠጠር 4-16 ሚሜ'],
        'cable' => ['hi' => 'तांबे का केबल 3×2.5 वर्ग मिमी'],
        'switch' => ['hi' => 'दोहरा लाइट स्विच'],
        'cement' => ['km' => 'ស៊ីម៉ង់ត៍ CEM II ការ៉ុង 50 គ.ក'],
        'mortar' => ['km' => 'បាយអលាយស្រាប់ ការ៉ុង 25 គ.ក'],
    ],

    'workers' => $people([
        'km3' => ['Vichearith Oumsrey', 'អ៊ុំស្រី វិចារិទ្ធ', 'km', 'Bricklayer'],
        'km4' => ['Sokunthy Prakmeas', 'ប្រាក់មាស សុគន្ធី', 'km', 'Tiler'],
        'km5' => ['Ratanavy Chhimsuor', 'ឈិមសួរ រតនាវី', 'km', 'Painter'],
        'km6' => ['Piseth Kongleaph', 'គង់លាភ ពិសិដ្ឋ', 'km', 'Scaffolder'],
        'km7' => ['Malyneth Tepvong', 'ទេពវង្ស ម៉ាលីនេត', 'km', 'Labourer'],
        'hi3' => ['Omprasad Jhalwani', 'ओमप्रसाद झलवानी', 'hi', 'Plumber'],
        'hi4' => ['Sundarika Belgaria', 'सुंदरिका बेलगरिया', 'hi', 'Painter'],
        'hi5' => ['Tejinder Mokhalia', 'तेजिंदर मोखलिया', 'hi', 'Steel fixer'],
        'hi6' => ['Bhavnesh Kotharwal', 'भावनेश कोठारवाल', 'hi', 'Carpenter'],
        'hi7' => ['Lalitendra Sirohiya', 'ललितेंद्र सिरोहिया', 'hi', 'Labourer'],
        'am3' => ['Yonatanu Birkneh', 'ዮናታኑ ብርቅነህ', 'am', 'Concrete worker'],
        'am4' => ['Meazina Tolerasa', 'መዓዚና ቶለራሳ', 'am', 'Tiler'],
        'am5' => ['Getasew Abrehamu', 'ጌታሰው አብርሃሙ', 'am', 'Welder'],
        'am6' => ['Tigistina Womberu', 'ትግስቲና ወምበሩ', 'am', 'Electrician'],
        'am7' => ['Fikreselam Dagnatu', 'ፍቅረሰላም ዳኛቱ', 'am', 'Labourer'],
        'ar3' => ['Marwanil Shuhaybi', 'مروانيل الشهيبي', 'ar', 'Bricklayer'],
        'ar4' => ['Laythar Bakkouri', 'ليثار البكوري', 'ar', 'Roofer'],
        'ar5' => ['Huseynar Zaytoni', 'حسينار الزيتوني', 'ar', 'Welder'],
        'ar6' => ['Rimasal Qattanir', 'ريماسل القطانير', 'ar', 'Painter'],
        'ar7' => ['Tamimar Jalloudi', 'تميمار الجلودي', 'ar', 'Labourer'],
        'ru3' => ['Zakhar Miroslavin', 'Захар Мирославин', 'ru', 'Crane operator'],
        'ru4' => ['Vlada Korneplotova', 'Влада Корнеплотова', 'ru', 'Plasterer'],
        'ru5' => ['Prokhor Tikhobereg', 'Прохор Тихоберег', 'ru', 'Electrician'],
        'ru6' => ['Marta Sinegorova', 'Марта Синегорова', 'ru', 'Painter'],
        'ru7' => ['Yegor Lugovostok', 'Егор Луговосток', 'ru', 'Carpenter'],
        'ru8' => ['Stepan Verkholesov', 'Степан Верхолесов', 'ru', 'Labourer'],
        'zh3' => ['Fang Muchen', '方沐辰', 'zh', 'Electrician'],
        'zh4' => ['Meng Qiyue', '孟起越', 'zh', 'Welder'],
        'zh5' => ['Tang Ruoshui', '汤若水', 'zh', 'Painter'],
        'zh6' => ['Jiang Boyan', '姜泊言', 'zh', 'Bricklayer'],
        'zh7' => ['Luo Xingzhou', '罗星舟', 'zh', 'Labourer'],
        'fr2' => ['Clothaire Vandresse', null, 'fr', 'Carpenter'],
        'fr3' => ['Maïwenne Trégastin', null, 'fr', 'Painter'],
        'fr4' => ['Anselme Courvoisin', null, 'fr', 'Plumber'],
        'en2' => ['Tobias Wrenfield', null, 'en', 'Bricklayer'],
        'en3' => ['Imogen Hartwhistle', null, 'en', 'Electrician'],
        'en4' => ['Rufus Pendlecott', null, 'en', 'Roofer'],
        'en5' => ['Gwendal Ashmoor', null, 'en', 'Labourer'],
    ]),

    'properties' => [
        'quai' => ['name' => 'Résidence Corvelle', 'address' => '27 quai des Brumes, Saint-Aubry', 'units' => 12],
        'harbour' => ['name' => 'Gullwick Harbour House', 'address' => '3 Cormorant Street, Port Vell', 'units' => 10],
        'delm' => ['name' => 'Delmara Gardens', 'address' => '51 Palm Terrace, Qasr Delm', 'units' => 14],
    ],

    'tenants' => $people([
        'fr3' => ['Oriane Castelnoux', null, 'fr'],
        'fr4' => ['Gaspard Meuniérol', null, 'fr'],
        'fr5' => ['Ludivine Sarrazet', null, 'fr'],
        'ar2' => ['Faridan Mansouril', 'فريدان المنصوريل', 'ar'],
        'ar3' => ['Salmira Haddouni', 'سلميرا الحدوني', 'ar'],
        'en3' => ['Beatrix Fallowmere', null, 'en'],
        'en4' => ['Jasper Kettlewood', null, 'en'],
        'en5' => ['Winifred Oakhanger', null, 'en'],
        'en6' => ['Leopold Marchbanker', null, 'en'],
        'ru2' => ['Kira Zvonareva-Lis', 'Кира Звонарёва-Лис', 'ru'],
        'ru3' => ['Artemy Polozhentsev', 'Артемий Положенцев', 'ru'],
        'ru4' => ['Lidia Cheremukhova', 'Лидия Черемухова', 'ru'],
        'zh2' => ['Bai Xiruo', '白溪若', 'zh'],
        'zh3' => ['Cheng Yifan', '程亦帆', 'zh'],
        'zh4' => ['Du Wanqing', '杜晚晴', 'zh'],
    ]),

    'buyers' => $people([
        'ru2' => ['Gennady Snegirevsky', 'Геннадий Снегиревский', 'ru'],
        'ru3' => ['Varvara Dolgopolenko', 'Варвара Долгополенко', 'ru'],
        'ru4' => ['Matvey Ryabinovich', 'Матвей Рябинович', 'ru'],
        'en2' => ['Cordelia Blackthorne', null, 'en'],
        'en3' => ['Montague Silverdale', null, 'en'],
        'en4' => ['Rosalind Thackerby', null, 'en'],
        'fr' => ['Hippolyte Delacombe', null, 'fr'],
        'fr2' => ['Apolline Verdurier', null, 'fr'],
        'fr3' => ['Thibaud Rocheclaire', null, 'fr'],
    ]),
];

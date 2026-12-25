<?php

/**
 * Invented companies, people, products and buildings of the sample.
 * Prices are ranges; the real values are drawn by code from the seed.
 * Addresses use invented places, phone numbers the unassigned prefix +999 and mail the reserved domain ".example".
 */
return [
    'company' => [
        'name' => 'Meridian Habitat Group',
        'address' => '1 Compass Quay, Port Vell, Republic of Valdoria',
        'tax' => 'VTX-0000-MHG',
        'domain' => 'meridian-habitat.example',
    ],

    'suppliers' => [
        'bramholt' => [
            'lang' => 'en', 'name' => 'Bramholt Aggregates Ltd', 'latin' => 'Bramholt Aggregates Ltd',
            'aliases' => ['Bramholt Agg.', 'Bramholdt Aggregates'], 'city' => 'Port Vell', 'prefix' => 'BA-',
            'source' => 'contract', 'kind' => 'goods', 'invoices' => 5,
            'products' => ['sand', 'gravel'],
        ],
        'orvelle' => [
            'lang' => 'fr', 'name' => 'Ciments Orvelle SARL', 'latin' => 'Ciments Orvelle SARL',
            'aliases' => ['Orvelle Cement', 'Ciment Orvelle'], 'city' => 'Saint-Aubry', 'prefix' => 'FO-',
            'source' => 'contract', 'kind' => 'goods', 'invoices' => 4,
            'products' => ['cement', 'mortar'],
        ],
        'stalmeria' => [
            'lang' => 'ru', 'name' => 'ООО «Стальмерия»', 'latin' => 'Stalmeria LLC',
            'aliases' => ['Стальмерия', 'OOO Stalmeria'], 'city' => 'Port Vell', 'prefix' => 'СМ-',
            'source' => 'contract', 'kind' => 'goods', 'invoices' => 4,
            'products' => ['rebar', 'mesh'],
        ],
        'rawasen' => [
            'lang' => 'ar', 'name' => 'شركة الرواسن للكهرباء', 'latin' => 'Al-Rawasen Electrical Co.',
            'aliases' => ['Rawasin Electric', 'الرواسن'], 'city' => 'Qasr Delm', 'prefix' => 'RW-',
            'source' => 'price_list', 'kind' => 'goods', 'invoices' => 4,
            'products' => ['cable', 'switch'],
        ],
        'hanlan' => [
            'lang' => 'zh', 'name' => '瀚岚建材有限公司', 'latin' => 'Hanlan Building Materials Co.',
            'aliases' => ['Han Lan Materials', '瀚岚建材'], 'city' => 'Port Vell', 'prefix' => 'HL',
            'source' => 'contract', 'kind' => 'goods', 'invoices' => 3,
            'products' => ['tile', 'door'],
        ],
        'suvarnika' => [
            'lang' => 'hi', 'name' => 'सुवर्णिका क्लीनिंग सर्विसेज़', 'latin' => 'Suvarnika Cleaning Services',
            'aliases' => ['Suvarnica Cleaning', 'सुवर्णिका'], 'city' => 'Port Vell', 'prefix' => 'SCS/',
            'source' => 'price_list', 'kind' => 'service', 'invoices' => 4,
            'products' => ['cleaning'],
        ],
        'samnang' => [
            'lang' => 'km', 'name' => 'ក្រុមហ៊ុន រតនៈសំណង់ ជួលឧបករណ៍', 'latin' => 'Rattanak Samnang Equipment Rental',
            'aliases' => ['Ratanak Samnang', 'រតនៈសំណង់'], 'city' => 'Tessarin', 'prefix' => 'RS',
            'source' => 'contract', 'kind' => 'service', 'invoices' => 4,
            'products' => ['scaffold'],
        ],
        'selamget' => [
            'lang' => 'am', 'name' => 'ሰላምጌጥ የጥበቃ አገልግሎት', 'latin' => 'Selamget Security Services',
            'aliases' => ['Selam Get Security', 'ሰላምጌጥ'], 'city' => 'Tessarin', 'prefix' => 'SG-',
            'source' => 'price_list', 'kind' => 'service', 'invoices' => 4,
            'products' => ['guard'],
        ],
        'fennick' => [
            'lang' => 'en', 'name' => 'Fennick Waste & Skip Hire', 'latin' => 'Fennick Waste & Skip Hire',
            'aliases' => ['Fennick Skips', 'Fenwick Waste'], 'city' => 'Port Vell', 'prefix' => 'FW',
            'source' => 'contract', 'kind' => 'service', 'invoices' => 6,
            'products' => ['skip'],
        ],
    ],

    // price range, quantity range, step of the quantity, unit; names in the supplier's language, English and one sloppy variant
    'products' => [
        'sand' => ['price' => [18, 24], 'qty' => [40, 120, 10], 'unit' => 't', 'en' => 'Washed sand 0-4 mm', 'alt' => 'Sand, washed (0/4)'],
        'gravel' => ['price' => [21, 28], 'qty' => [40, 100, 10], 'unit' => 't', 'en' => 'Gravel 4-16 mm', 'alt' => 'Gravel 4/16'],
        'cement' => ['price' => [11, 14], 'qty' => [200, 500, 50], 'unit' => 'bag', 'en' => 'Cement CEM II, 50 kg', 'fr' => 'Ciment CEM II, sac de 50 kg', 'alt' => 'Portland cement 50kg'],
        'mortar' => ['price' => [6, 8], 'qty' => [100, 300, 50], 'unit' => 'bag', 'en' => 'Ready-mix mortar, 25 kg', 'fr' => 'Mortier prêt à l’emploi, sac de 25 kg', 'alt' => 'Mortar 25 kg'],
        'rebar' => ['price' => [690, 780], 'qty' => [10, 24, 2], 'unit' => 't', 'en' => 'Steel rebar 12 mm', 'ru' => 'Арматура стальная 12 мм', 'alt' => 'Rebar d12'],
        'mesh' => ['price' => [17, 22], 'qty' => [60, 160, 20], 'unit' => 'pc', 'en' => 'Welded mesh sheet', 'ru' => 'Сетка сварная, лист', 'alt' => 'Reinforcing mesh'],
        'cable' => ['price' => [2.2, 2.9], 'qty' => [800, 2400, 200], 'unit' => 'm', 'en' => 'Copper cable 3×2.5 mm²', 'ar' => 'كابل نحاسي 3×2.5 مم²', 'alt' => 'Cu cable 3x2,5'],
        'switch' => ['price' => [4.5, 6], 'qty' => [80, 240, 20], 'unit' => 'pc', 'en' => 'Double light switch', 'ar' => 'مفتاح إنارة مزدوج', 'alt' => 'Switch 2-gang'],
        'tile' => ['price' => [12, 16], 'qty' => [200, 600, 50], 'unit' => 'm2', 'en' => 'Floor tile 60×60 cm', 'zh' => '地砖 60×60 厘米', 'alt' => 'Porcelain tile 600x600'],
        'door' => ['price' => [88, 110], 'qty' => [12, 40, 4], 'unit' => 'pc', 'en' => 'Interior door 90 cm', 'zh' => '室内门 90 厘米', 'alt' => 'Inner door 900'],
        'cleaning' => ['price' => [780, 900], 'qty' => [1, 3, 1], 'unit' => 'month', 'en' => 'Cleaning of staircases and corridors', 'hi' => 'सीढ़ियों और गलियारों की सफ़ाई', 'alt' => 'Stair cleaning'],
        'scaffold' => ['price' => [38, 48], 'qty' => [20, 60, 5], 'unit' => 'day', 'en' => 'Scaffolding rental', 'km' => 'ជួលរន្ទា', 'alt' => 'Scaffold hire'],
        'guard' => ['price' => [8.5, 10.5], 'qty' => [160, 360, 20], 'unit' => 'hour', 'en' => 'Night guard', 'am' => 'የሌሊት ጥበቃ', 'alt' => 'Guarding, night'],
        'skip' => ['price' => [210, 260], 'qty' => [4, 14, 1], 'unit' => 'lift', 'en' => 'Skip 8 m³, hire and disposal', 'alt' => '8yd skip'],
    ],

    // Managers and office staff. Honest and dishonest people exist in every language group.
    'staff' => [
        'director' => ['name' => 'Edmund Carrowby', 'native' => 'Edmund Carrowby', 'lang' => 'en', 'role' => 'Managing Director'],
        'finance' => ['name' => 'Sylvie Marchetain', 'native' => 'Sylvie Marchetain', 'lang' => 'fr', 'role' => 'Finance Manager'],
        'site' => ['name' => 'Oleg Dranitsyn', 'native' => 'Олег Драницын', 'lang' => 'ru', 'role' => 'Site Manager'],
        'procurement' => ['name' => 'Haytham Rasuni', 'native' => 'هيثم الرسوني', 'lang' => 'ar', 'role' => 'Procurement Officer'],
        'hr' => ['name' => 'Meenal Kasvekar', 'native' => 'मीनल कसवेकर', 'lang' => 'hi', 'role' => 'HR Officer'],
        'sales' => ['name' => 'Liang Weiruo', 'native' => '梁维若', 'lang' => 'zh', 'role' => 'Sales Officer'],
        'rental' => ['name' => 'Sokvimean Rith', 'native' => 'រិទ្ធ សុខវិមាន', 'lang' => 'km', 'role' => 'Rental Officer'],
        'safety' => ['name' => 'Tewodra Gelanew', 'native' => 'ቴዎድራ ገላነው', 'lang' => 'am', 'role' => 'Safety Officer'],
    ],

    'workers' => [
        'km1' => ['name' => 'Chantrea Vongsorn', 'native' => 'វង្សសន ចន្ទ្រា', 'lang' => 'km', 'role' => 'Concrete worker'],
        'km2' => ['name' => 'Borith Kemraksa', 'native' => 'ខេមរក្សា បូរិទ្ធ', 'lang' => 'km', 'role' => 'Scaffolder'],
        'hi1' => ['name' => 'Raghunesh Tolwani', 'native' => 'रघुनेश तोलवानी', 'lang' => 'hi', 'role' => 'Bricklayer'],
        'hi2' => ['name' => 'Kavinder Ostwalia', 'native' => 'कविंदर ओस्तवालिया', 'lang' => 'hi', 'role' => 'Plasterer'],
        'am1' => ['name' => 'Dawitra Mekonsel', 'native' => 'ዳዊትራ መኮንሰል', 'lang' => 'am', 'role' => 'Steel fixer'],
        'am2' => ['name' => 'Hirutina Asfera', 'native' => 'ሂሩቲና አስፈራ', 'lang' => 'am', 'role' => 'Painter'],
        'ar1' => ['name' => 'Samirun Haddawi', 'native' => 'سميرون الحداوي', 'lang' => 'ar', 'role' => 'Electrician'],
        'ar2' => ['name' => 'Nadimar Qusaybi', 'native' => 'نديمار القصيبي', 'lang' => 'ar', 'role' => 'Plumber'],
        'ru1' => ['name' => 'Timofei Belozorin', 'native' => 'Тимофей Белозорин', 'lang' => 'ru', 'role' => 'Welder'],
        'ru2' => ['name' => 'Arina Voskresina', 'native' => 'Арина Воскресина', 'lang' => 'ru', 'role' => 'Crane operator'],
        'zh1' => ['name' => 'Zhuo Haoyin', 'native' => '卓浩寅', 'lang' => 'zh', 'role' => 'Tiler'],
        'zh2' => ['name' => 'Shen Lanxi', 'native' => '沈岚曦', 'lang' => 'zh', 'role' => 'Carpenter'],
        'fr1' => ['name' => 'Bastien Orlevaux', 'native' => 'Bastien Orlevaux', 'lang' => 'fr', 'role' => 'Roofer'],
        'en1' => ['name' => 'Corwin Haddlesey', 'native' => 'Corwin Haddlesey', 'lang' => 'en', 'role' => 'Labourer'],
    ],

    'properties' => [
        'larkmoor' => ['name' => 'Larkmoor Court', 'address' => '12 Heron Lane, Port Vell', 'units' => 9],
        'aubelle' => ['name' => 'Résidence Aubelle', 'address' => '4 rue des Tilleuls, Saint-Aubry', 'units' => 8],
        'tessarin' => ['name' => 'Tessarin Towers', 'address' => '88 Lantern Road, Tessarin', 'units' => 11],
    ],

    'tenants' => [
        'fr' => ['name' => 'Maëlle Dutrevoy', 'native' => 'Maëlle Dutrevoy', 'lang' => 'fr'],
        'ar' => ['name' => 'Yasmira Al-Tamrani', 'native' => 'ياسميرا التمراني', 'lang' => 'ar'],
        'ru' => ['name' => 'Gleb Sosnarev', 'native' => 'Глеб Соснарёв', 'lang' => 'ru'],
        'en' => ['name' => 'Harriet Blackmoss', 'native' => 'Harriet Blackmoss', 'lang' => 'en'],
        'zh' => ['name' => 'Guan Yuzhe', 'native' => '管雨哲', 'lang' => 'zh'],
        'hi' => ['name' => 'Ishvari Deshlekha', 'native' => 'ईश्वरी देशलेखा', 'lang' => 'hi'],
        'km' => ['name' => 'Sreyneath Duongchay', 'native' => 'ឌួងឆាយ ស្រីនាថ', 'lang' => 'km'],
        'am' => ['name' => 'Bereketa Wolderas', 'native' => 'በረከታ ወልደራስ', 'lang' => 'am'],
        'fr2' => ['name' => 'Loïc Ferranval', 'native' => 'Loïc Ferranval', 'lang' => 'fr'],
        'en2' => ['name' => 'Oswin Tarrabrook', 'native' => 'Oswin Tarrabrook', 'lang' => 'en'],
    ],

    'buyers' => [
        'ru' => ['name' => 'Rodion Melnitsky', 'native' => 'Родион Мельницкий', 'lang' => 'ru'],
        'en' => ['name' => 'Philippa Grantchester-Lowe', 'native' => 'Philippa Grantchester-Lowe', 'lang' => 'en'],
        'ar' => ['name' => 'Karimel Dawlati', 'native' => 'كريمل الدولتي', 'lang' => 'ar'],
        'hi' => ['name' => 'Devyani Rathorika', 'native' => 'देवयानी राठोरिका', 'lang' => 'hi'],
        'am' => ['name' => 'Selamina Tesfaleg', 'native' => 'ሰላሚና ተስፋለግ', 'lang' => 'am'],
    ],
];

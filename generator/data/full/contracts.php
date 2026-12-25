<?php

declare(strict_types=1);

/**
 * Contract texts for the full dataset, in the form of ../contracts.php. Not checked by native speakers.
 * general_*: supplier contracts for any goods or service. amendment_*: signed price changes.
 */
$employmentEnglish = [
    ['1. Parties', 'Employer: {company}. Worker: {worker_latin}, {role}.'],
    ['2. Start', 'Work starts on {start_en}.'],
    ['3. Pay', 'The hourly rate is {rate} VCR. Overtime is paid at 1.5 times this rate.'],
    ['4. Working time', 'Normal working time is 8 hours per day, Monday to Friday.'],
    ['5. Payment', 'Wages are paid to the bank account by the 5th day of the following month.'],
    ['6. Deductions', 'Apart from income tax, deductions need written consent.'],
];
/** Puts the English column next to the clauses. */
$bilingual = fn(string $title, array $clauses) => [
    'title' => $title,
    'title_en' => 'Employment Contract',
    'clauses' => array_map(fn($own, $english) => [...$own, ...$english], $clauses, $employmentEnglish),
];

return [
    'general_en' => [
        'title' => 'Framework Contract',
        'clauses' => [
            ['1. Parties', 'Between {supplier}, tax number {supplier_tax} (the Contractor), and {company} (the Customer).'],
            ['2. Subject and prices', '{prices}'],
            ['3. Term', 'The contract starts on {start} and ends on {end}. All prices are net of VAT.'],
            ['4. Changes', 'Prices stay fixed unless both parties sign a written amendment.'],
            ['5. Proof of performance', 'Goods are paid for as confirmed on the signed delivery note, services as confirmed for the service period.'],
            ['6. Payment', 'Payment is due 30 days after the date of the invoice.'],
        ],
    ],
    'general_fr' => [
        'title' => 'Contrat-cadre',
        'clauses' => [
            ['Article 1 – Parties', 'Entre {supplier}, numéro fiscal {supplier_tax} (le Prestataire), et {company} (le Client).'],
            ['Article 2 – Objet et prix', '{prices}'],
            ['Article 3 – Durée', 'Le contrat est valable du {start} au {end}. Les prix sont indiqués hors taxes.'],
            ['Article 4 – Modification', 'Les prix restent fixes, sauf avenant écrit signé par les deux parties.'],
            ['Article 5 – Justificatifs', 'Seules les quantités confirmées sur le bon de livraison ou pour la période de service sont payées.'],
            ['Article 6 – Paiement', 'Le paiement est dû 30 jours après la date de la facture.'],
        ],
    ],
    'general_ru' => [
        'title' => 'Рамочный договор',
        'clauses' => [
            ['1. Стороны', '{supplier}, налоговый номер {supplier_tax} (Исполнитель), и {company} (Заказчик).'],
            ['2. Предмет и цены', '{prices}'],
            ['3. Срок', 'Договор действует с {start} по {end}. Цены указаны без НДС.'],
            ['4. Изменения', 'Цены не меняются, пока обе стороны не подпишут письменное дополнительное соглашение.'],
            ['5. Подтверждение', 'Оплачивается только количество, подтверждённое накладной или актом за период услуг.'],
            ['6. Оплата', 'Счёт оплачивается в течение 30 дней.'],
        ],
    ],
    'general_ar' => [
        'title' => 'عقد إطاري',
        'clauses' => [
            ['١. الطرفان', '{supplier}، الرقم الضريبي {supplier_tax} (المورّد)، و{company} (العميل).'],
            ['٢. الموضوع والأسعار', '{prices}'],
            ['٣. المدة', 'يسري العقد من {start} إلى {end}. الأسعار لا تشمل ضريبة القيمة المضافة.'],
            ['٤. التعديل', 'تبقى الأسعار ثابتة ما لم يوقّع الطرفان ملحقاً خطياً.'],
            ['٥. الإثبات', 'تُدفع قيمة الكمية المؤكدة في إشعار التسليم أو عن فترة الخدمة فقط.'],
            ['٦. الدفع', 'تُدفع الفاتورة خلال 30 يوماً من تاريخها.'],
        ],
    ],
    'general_hi' => [
        'title' => 'रूपरेखा अनुबंध',
        'clauses' => [
            ['1. पक्ष', '{supplier}, कर नंबर {supplier_tax} (आपूर्तिकर्ता), और {company} (ग्राहक)।'],
            ['2. विषय और मूल्य', '{prices}'],
            ['3. अवधि', 'यह अनुबंध {start} से {end} तक मान्य है। मूल्यों में वैट शामिल नहीं है।'],
            ['4. परिवर्तन', 'जब तक दोनों पक्ष लिखित संशोधन पर हस्ताक्षर नहीं करते, मूल्य स्थिर रहेंगे।'],
            ['5. प्रमाण', 'भुगतान केवल डिलीवरी नोट या सेवा अवधि में पुष्टि की गई मात्रा का होगा।'],
            ['6. भुगतान', 'बीजक का भुगतान 30 दिनों के भीतर किया जाता है।'],
        ],
    ],
    'general_zh' => [
        'title' => '框架合同',
        'clauses' => [
            ['第一条 双方', '供方：{supplier}，税号 {supplier_tax}。需方：{company}。'],
            ['第二条 内容与价格', '{prices}'],
            ['第三条 期限', '本合同自{start}起至{end}止有效。价格不含增值税。'],
            ['第四条 变更', '除非双方签署书面补充协议，价格保持不变。'],
            ['第五条 凭证', '仅支付送货单或服务期间确认的数量。'],
            ['第六条 付款', '发票日期后30天内付款。'],
        ],
    ],
    'general_km' => [
        'title' => 'កិច្ចសន្យាក្របខ័ណ្ឌ',
        'title_en' => 'Framework Contract',
        'clauses' => [
            [
                '១. ភាគី',
                '{supplier} លេខពន្ធ {supplier_tax} (អ្នកផ្គត់ផ្គង់) និង {company} (អតិថិជន)។',
                '1. Parties',
                '{supplier_latin}, tax number {supplier_tax} (the Contractor), and {company} (the Customer).',
            ],
            ['២. តម្លៃ', '{prices}', '2. Prices', ''],
            [
                '៣. រយៈពេល',
                'កិច្ចសន្យានេះមានសុពលភាពពី {start} ដល់ {end}។ តម្លៃមិនរួមបញ្ចូលអាករទេ។',
                '3. Term',
                'The contract is valid from {start_en} to {end_en}. Prices do not include VAT.',
            ],
            [
                '៤. ការផ្លាស់ប្តូរតម្លៃ',
                'តម្លៃនៅថេរ លុះត្រាតែភាគីទាំងពីរចុះហត្ថលេខាលើឧបសម្ព័ន្ធ។',
                '4. Changes',
                'Prices stay fixed unless both parties sign a written amendment.',
            ],
            ['៥. ការទូទាត់', 'វិក្កយបត្រត្រូវបង់ក្នុងរយៈពេល ៣០ ថ្ងៃ។', '5. Payment', 'Invoices are payable within 30 days.'],
        ],
    ],
    'general_am' => [
        'title' => 'የማዕቀፍ ውል',
        'clauses' => [
            ['1. ተዋዋዮች', '{supplier}፣ የግብር ቁጥር {supplier_tax} (አቅራቢ) እና {company} (ደንበኛ)።'],
            ['2. ዋጋዎች', '{prices}'],
            ['3. የውል ጊዜ', 'ውሉ ከ{start} እስከ {end} ድረስ ይጸናል። ዋጋው ተጨማሪ እሴት ታክስን አይጨምርም።'],
            ['4. ለውጥ', 'ሁለቱም ወገኖች የጽሑፍ ማሻሻያ ካልፈረሙ በስተቀር ዋጋው አይለወጥም።'],
            ['5. ማስረጃ', 'የሚከፈለው በማስረከቢያ ሰነድ ወይም በአገልግሎት ጊዜ ለተረጋገጠው መጠን ብቻ ነው።'],
            ['6. ክፍያ', 'ደረሰኙ በ30 ቀናት ውስጥ ይከፈላል።'],
        ],
    ],

    'amendment_en' => [
        'title' => 'Amendment No. 1 to the Framework Contract',
        'clauses' => [
            ['1. Subject', 'This amendment changes contract {contract_ref} between {supplier} and {company}.'],
            ['2. New prices', '{prices}'],
            ['3. Effective date', 'The new prices apply to orders placed on or after {start}. Everything else stays as agreed.'],
        ],
    ],
    'amendment_ru' => [
        'title' => 'Дополнительное соглашение № 1',
        'clauses' => [
            ['1. Предмет', 'Соглашение изменяет договор {contract_ref} между {supplier} и {company}.'],
            ['2. Новые цены', '{prices}'],
            ['3. Вступление в силу', 'Новые цены действуют для заказов с {start}. Остальные условия не меняются.'],
        ],
    ],
    'amendment_zh' => [
        'title' => '第一号补充协议',
        'clauses' => [
            ['第一条 内容', '本协议修改{supplier}与{company}之间的合同 {contract_ref}。'],
            ['第二条 新价格', '{prices}'],
            ['第三条 生效', '新价格适用于{start}起的订单，其他条款不变。'],
        ],
    ],
    'amendment_general_fr' => [
        'title' => 'Avenant n° 1 au contrat-cadre',
        'clauses' => [
            ['Article 1 – Objet', 'Le présent avenant modifie le contrat {contract_ref} entre {supplier} et {company}.'],
            ['Article 2 – Nouveaux prix', '{prices}'],
            ['Article 3 – Entrée en vigueur', 'Les nouveaux prix s’appliquent aux commandes passées à partir du {start}. Le reste est inchangé.'],
        ],
    ],

    'employment_en' => [
        'title' => 'Employment Contract',
        'clauses' => array_map(
            fn($c) => [$c[0], strtr($c[1], ['{worker_latin}' => '{worker}', '{start_en}' => '{start}'])],
            $employmentEnglish,
        ),
    ],
    'employment_fr' => $bilingual('Contrat de travail', [
        ['1. Parties', 'Employeur : {company}. Salarié : {worker}.'],
        ['2. Début', 'Le travail commence le {start}.'],
        ['3. Salaire', 'Le taux horaire est de {rate} VCR. Les heures supplémentaires sont payées à 1,5 fois ce taux.'],
        ['4. Temps de travail', 'Le temps de travail normal est de 8 heures par jour, du lundi au vendredi.'],
        ['5. Paiement', 'Le salaire est versé sur le compte bancaire au plus tard le 5 du mois suivant.'],
        ['6. Retenues', 'Hormis l’impôt sur le revenu, toute retenue exige un accord écrit.'],
    ]),
    'employment_ru' => $bilingual('Трудовой договор', [
        ['1. Стороны', 'Работодатель: {company}. Работник: {worker}.'],
        ['2. Начало работы', 'Работа начинается {start}.'],
        ['3. Оплата труда', 'Почасовая ставка — {rate} VCR. Сверхурочная работа оплачивается в размере 1,5 ставки.'],
        ['4. Рабочее время', 'Обычное рабочее время — 8 часов в день, с понедельника по пятницу.'],
        ['5. Выплата', 'Зарплата перечисляется на банковский счёт не позднее 5-го числа следующего месяца.'],
        ['6. Удержания', 'Кроме подоходного налога, удержания возможны только с письменного согласия.'],
    ]),
    'employment_ar' => $bilingual('عقد عمل', [
        ['١. الطرفان', 'صاحب العمل: {company}. العامل: {worker}.'],
        ['٢. بدء العمل', 'يبدأ العمل في {start}.'],
        ['٣. الأجر', 'أجر الساعة {rate} VCR. ويُدفع العمل الإضافي بمعدل 1.5 ضعف هذا الأجر.'],
        ['٤. وقت العمل', 'وقت العمل العادي 8 ساعات يومياً من الاثنين إلى الجمعة.'],
        ['٥. الدفع', 'يُحوَّل الأجر إلى الحساب المصرفي في موعد أقصاه اليوم الخامس من الشهر التالي.'],
        ['٦. الاستقطاعات', 'باستثناء ضريبة الدخل، يتطلب أي استقطاع موافقة خطية.'],
    ]),
    'employment_zh' => $bilingual('劳动合同', [
        ['1. 双方', '雇主：{company}。工人：{worker}。'],
        ['2. 开始', '自{start}起开始工作。'],
        ['3. 工资', '每小时工资为 {rate} VCR。加班按1.5倍支付。'],
        ['4. 工作时间', '正常工作时间为周一至周五，每天8小时。'],
        ['5. 支付', '工资最迟于次月5日汇入银行账户。'],
        ['6. 扣款', '除所得税外，任何扣款须经书面同意。'],
    ]),
    'employment_km' => $bilingual('កិច្ចសន្យាការងារ', [
        ['១. ភាគី', 'និយោជក៖ {company}។ កម្មករ៖ {worker}។'],
        ['២. ការចាប់ផ្តើម', 'ការងារចាប់ផ្តើមនៅថ្ងៃទី {start}។'],
        ['៣. ប្រាក់ឈ្នួល', 'ប្រាក់ឈ្នួលក្នុងមួយម៉ោងគឺ {rate} VCR។ ម៉ោងបន្ថែមត្រូវបង់ 1.5 ដង។'],
        ['៤. ម៉ោងធ្វើការ', 'ម៉ោងធ្វើការធម្មតាគឺ 8 ម៉ោងក្នុងមួយថ្ងៃ ពីថ្ងៃចន្ទដល់ថ្ងៃសុក្រ។'],
        ['៥. ការបើកប្រាក់', 'ប្រាក់ឈ្នួលត្រូវបើកចូលគណនីធនាគារ យ៉ាងយូរនៅថ្ងៃទី 5 នៃខែបន្ទាប់។'],
        ['៦. ការកាត់ប្រាក់', 'ក្រៅពីពន្ធលើប្រាក់ចំណូល ការកាត់ប្រាក់ត្រូវមានការយល់ព្រមជាលាយលក្ខណ៍អក្សរ។'],
    ]),

    'lease_en' => [
        'title' => 'Residential Lease',
        'clauses' => [
            ['1. Parties', 'Landlord: {company}. Tenant: {tenant}.'],
            ['2. Apartment', 'Apartment {unit}, {property}, {address}.'],
            ['3. Rent', 'The monthly rent is {rent} VCR, payable by the 5th day of the month.'],
            ['4. Term', 'The lease starts on {start} and has no fixed end.'],
            ['5. Deposit', 'The tenant pays a deposit of one monthly rent, {rent} VCR.'],
            ['6. Receipts', 'The landlord gives a receipt for every payment in cash.'],
        ],
    ],
    'lease_ru' => [
        'title' => 'Договор аренды квартиры',
        'clauses' => [
            ['1. Стороны', 'Арендодатель: {company}. Арендатор: {tenant}.'],
            ['2. Квартира', 'Квартира № {unit}, {property}, {address}.'],
            ['3. Арендная плата', 'Плата за месяц составляет {rent} VCR и вносится до 5-го числа.'],
            ['4. Срок', 'Аренда начинается {start}, срок не ограничен.'],
            ['5. Залог', 'Арендатор вносит залог в размере одной месячной платы: {rent} VCR.'],
            ['6. Квитанции', 'За каждый платёж наличными арендодатель выдаёт квитанцию.'],
        ],
    ],
    'lease_zh' => [
        'title' => '公寓租赁合同',
        'clauses' => [
            ['第一条 双方', '出租方：{company}。承租方：{tenant}。'],
            ['第二条 公寓', '{property} {unit} 号公寓，{address}。'],
            ['第三条 租金', '月租金为 {rent} VCR，每月5日前支付。'],
            ['第四条 期限', '租期自{start}开始，不定期。'],
            ['第五条 押金', '承租方支付相当于一个月租金的押金：{rent} VCR。'],
            ['第六条 收据', '出租方对每笔现金付款出具收据。'],
        ],
    ],
    'sale_fr' => [
        'title' => 'Contrat de vente d’un appartement',
        'clauses' => [
            ['Article 1 – Parties', 'Vendeur : {company}. Acheteur : {buyer}.'],
            ['Article 2 – Bien', 'Appartement {unit}, {property}, {address}, surface {area} m².'],
            ['Article 3 – Prix', 'Le prix total de vente est de {price} VCR.'],
            ['Article 4 – Paiement', 'L’acheteur vire la totalité du prix sur le compte du vendeur avant le {start}.'],
            ['Article 5 – Remise des clés', 'Les clés sont remises après réception du prix total.'],
        ],
    ],
];

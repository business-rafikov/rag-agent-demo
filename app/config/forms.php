<?php

declare(strict_types=1);

/**
 * Words used in documents, in all languages of config/languages.php. The import uses them to find values.
 * To support another form, add its words here. Comparison ignores case, accents and punctuation.
 */
return [
    'labels' => [
        'number' => [
            'No.',
            'Number',
            'Invoice number',
            'Note number',
            'N°',
            'Numéro',
            '№',
            'Номер',
            'رقم',
            'संख्या',
            '编号',
            '号码',
            'លេខ',
            'ቁጥር',
        ],
        'date' => ['Date', 'Invoice date', 'Дата', 'التاريخ', 'दिनांक', '日期', '开票日期', 'កាលបរិច្ឆេទ', 'ቀን'],
        'due' => [
            'Due date',
            'Payment due',
            'Échéance',
            'Оплатить до',
            'Срок оплаты',
            'تاريخ الاستحقاق',
            'भुगतान की अंतिम तिथि',
            '付款期限',
            'ថ្ងៃផុតកំណត់បង់ប្រាក់',
            'የክፍያ ቀነ ገደብ',
        ],
        'supplier' => [
            'Supplier',
            'Seller',
            'Fournisseur',
            'Поставщик',
            'المورّد',
            'आपूर्तिकर्ता',
            '供应商',
            'អ្នកផ្គត់ផ្គង់',
            'አቅራቢ',
        ],
        'customer' => ['Customer', 'Buyer', 'Client', 'Покупатель', 'العميل', 'ग्राहक', '客户', 'អតិថិជន', 'ደንበኛ'],
        'tax' => [
            'Tax number',
            'Tax no.',
            'N° fiscal',
            'Налоговый номер',
            'الرقم الضريبي',
            'कर संख्या',
            '税号',
            'លេខអត្តសញ្ញាណពន្ធ',
            'የግብር መለያ ቁጥር',
        ],
        'order' => ['Order', 'Purchase order', 'Commande', 'Заказ', 'أمر الشراء', 'आदेश', '订单', 'ការបញ្ជាទិញ', 'ትዕዛዝ'],
        'note' => [
            'Delivery note',
            'Bon de livraison',
            'Накладная',
            'إشعار التسليم',
            'सुपुर्दगी पर्ची',
            '送货单',
            'ប័ណ្ណដឹកជញ្ជូន',
            'የማስረከቢያ ሰነድ',
        ],
        'period' => [
            'Service period',
            'Période de service',
            'Период услуг',
            'فترة الخدمة',
            'सेवा अवधि',
            '服务期间',
            'រយៈពេលសេវាកម្ម',
            'የአገልግሎት ጊዜ',
        ],
        'subtotal' => [
            'Subtotal',
            'Net total',
            'Total HT',
            'Итого без НДС',
            'المجموع قبل الضريبة',
            'उप-योग',
            '小计',
            'សរុបរង',
            'ንዑስ ድምር',
        ],
        'vat' => [
            'VAT 10%',
            'TVA 10 %',
            'НДС 10%',
            'ضريبة القيمة المضافة 10%',
            'वैट 10%',
            '增值税 10%',
            'អាករលើតម្លៃបន្ថែម 10%',
            'ተጨማሪ እሴት ታክስ 10%',
        ],
        'total' => [
            'Total to pay',
            'Total',
            'Amount due',
            'Total à payer',
            'Всего к оплате',
            'المبلغ المستحق',
            'कुल देय राशि',
            '应付总额',
            'សរុបត្រូវបង់',
            'ጠቅላላ ክፍያ',
        ],
        'valid_from' => [
            'Valid from',
            'Valable à partir du',
            'Действует с',
            'ساري من',
            'मान्य तिथि',
            '生效日期',
            'មានសុពលភាពពី',
            'የሚጸናው ከ',
        ],
    ],

    // Headings of table columns
    'columns' => [
        'description' => [
            'Description',
            'Item',
            'Product',
            'Désignation',
            'Наименование',
            'البيان',
            'विवरण',
            '品名',
            'បរិយាយ',
            'መግለጫ',
        ],
        'quantity' => ['Quantity', 'Qty', 'Quantité', 'Количество', 'الكمية', 'मात्रा', '数量', 'បរិមាណ', 'ብዛት'],
        'unit' => ['Unit', 'Unité', 'Ед.', 'الوحدة', 'इकाई', '单位', 'ឯកតា', 'መለኪያ'],
        'price' => [
            'Unit price',
            'Price',
            'Prix unitaire',
            'Цена',
            'سعر الوحدة',
            'السعر',
            'इकाई मूल्य',
            '单价',
            'តម្លៃឯកតា',
            'តម្លៃ',
            'የአንዱ ዋጋ',
            'ዋጋ',
            'Rate',
            'Prix',
            'New price',
            'Nouveau prix',
        ],
        'amount' => ['Amount', 'Montant', 'Сумма', 'المبلغ', 'राशि', '金额', 'ចំនួនទឹកប្រាក់', 'መጠን'],
        'ordered' => ['Ordered', 'Commandé', 'Заказано', 'المطلوب', 'आदेशित', '订购数量', 'បានបញ្ជាទិញ', 'የታዘዘ'],
        'delivered' => ['Delivered', 'Livré', 'Доставлено', 'المسلَّم', 'प्राप्त', '实送数量', 'បានដឹកជញ្ជូន', 'የቀረበ'],
    ],

    // Characters between a label and its value; Chinese and Arabic forms can use the wide one.
    'colons' => ':：',

    // A line in two writing directions, as a PDF gives it: "الرقم / SF-2024-0107 :.No". Parts: label, value, second label
    'two_directions' => '#^(\D{2,40}?)\s*/\s*(\S*\d.*?)\s*:\s*\.?([^:\d]{2,40})$#u',

    // A price without a table: "Scaffolding rental | 47.60 VCR / day". Parts: price, unit
    'price_per_unit' => '#^([^/]*\d[^/]*)/\s*(\D{1,30})$#u',

    // Signs for "number", which would be lost when labels are compared, and signs that are left out
    'signs' => ['№' => 'numero', 'N°' => 'numero', 'N º' => 'numero', 'No.' => 'numero', '%' => ''],

    // The beginning of a clause: "1. ", "Article 2", "第三条", "Статья 4", "المادة ٥". {digits} stands for the digits of all scripts.
    'clause' =>
        '/^(?:[{digits}]{1,2}(?:\.\d{1,2})?[.)។]\s|(?:Article|Art\.|Section|Clause|Статья|المادة|अनुच्छेद|មាត្រា|አንቀጽ)\s*[{digits}]+|第[一二三四五六七八九十百\d]+条)/u',
    // A clause about the time for which a contract, rule or price list is valid
    'validity' =>
        '/valid from|is valid|runs from|apply to orders|begins? on|starts? on|in force since|conclu du|valable du|entre en vigueur|commence le|à compter du|à partir du|s’appliquent?|действует с|действуют для|начинается|вступает|يسري|ساري|يبدأ|من تاريخ|वैध|मान्य|शुरू|प्रभावी|有效|起至|适用于|自.{0,12}起|止|生效|自\s*\d|សុពលភាព|ចាប់ផ្តើម|ይጸናል|ጸንቶ|የሚጀምረው|ይጀምራል/iu',
    'draft' => '/\bdraft\b|\bbrouillon\b|черновик|проект договора|مسودة|मसौदा|草稿|សេចក្តីព្រាង|ረቂቅ/iu',
    'draft_file' => '/draft/i',
    'version' => '/(?:Version|Версия|الإصدار|संस्करण|版本|កំណែ|ስሪት)\s*([\d.]+)/iu',
];

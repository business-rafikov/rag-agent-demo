<?php

/**
 * Words used on business forms, in eight languages. The import uses them to find values.
 * To support another form, add its words here. Comparison ignores case, accents and punctuation.
 */
return [
    'labels' => [
        'number' => ['No.', 'Number', 'Invoice number', 'Note number', 'N°', 'Numéro', '№', 'Номер', 'رقم', 'संख्या', '编号', '号码', 'លេខ', 'ቁጥር'],
        'date' => ['Date', 'Invoice date', 'Дата', 'التاريخ', 'दिनांक', '日期', '开票日期', 'កាលបរិច្ឆេទ', 'ቀን'],
        'due' => ['Due date', 'Payment due', 'Échéance', 'Оплатить до', 'Срок оплаты', 'تاريخ الاستحقاق', 'भुगतान की अंतिम तिथि', '付款期限', 'ថ្ងៃផុតកំណត់បង់ប្រាក់', 'የክፍያ ቀነ ገደብ'],
        'supplier' => ['Supplier', 'Seller', 'Fournisseur', 'Поставщик', 'المورّد', 'आपूर्तिकर्ता', '供应商', 'អ្នកផ្គត់ផ្គង់', 'አቅራቢ'],
        'customer' => ['Customer', 'Buyer', 'Client', 'Покупатель', 'العميل', 'ग्राहक', '客户', 'អតិថិជន', 'ደንበኛ'],
        'tax' => ['Tax number', 'Tax no.', 'N° fiscal', 'Налоговый номер', 'الرقم الضريبي', 'कर संख्या', '税号', 'លេខអត្តសញ្ញាណពន្ធ', 'የግብር መለያ ቁጥር'],
        'order' => ['Order', 'Purchase order', 'Commande', 'Заказ', 'أمر الشراء', 'आदेश', '订单', 'ការបញ្ជាទិញ', 'ትዕዛዝ'],
        'note' => ['Delivery note', 'Bon de livraison', 'Накладная', 'إشعار التسليم', 'सुपुर्दगी पर्ची', '送货单', 'ប័ណ្ណដឹកជញ្ជូន', 'የማስረከቢያ ሰነድ'],
        'period' => ['Service period', 'Période de service', 'Период услуг', 'فترة الخدمة', 'सेवा अवधि', '服务期间', 'រយៈពេលសេវាកម្ម', 'የአገልግሎት ጊዜ'],
        'subtotal' => ['Subtotal', 'Net total', 'Total HT', 'Итого без НДС', 'المجموع قبل الضريبة', 'उप-योग', '小计', 'សរុបរង', 'ንዑስ ድምር'],
        'vat' => ['VAT 10%', 'TVA 10 %', 'НДС 10%', 'ضريبة القيمة المضافة 10%', 'वैट 10%', '增值税 10%', 'អាករលើតម្លៃបន្ថែម 10%', 'ተጨማሪ እሴት ታክስ 10%'],
        'total' => ['Total to pay', 'Total', 'Amount due', 'Total à payer', 'Всего к оплате', 'المبلغ المستحق', 'कुल देय राशि', '应付总额', 'សរុបត្រូវបង់', 'ጠቅላላ ክፍያ'],
        'valid_from' => ['Valid from', 'Valable à partir du', 'Действует с', 'ساري من', 'मान्य तिथि', '生效日期', 'មានសុពលភាពពី', 'የሚጸናው ከ'],
    ],

    // Headings of table columns
    'columns' => [
        'description' => ['Description', 'Item', 'Product', 'Désignation', 'Наименование', 'البيان', 'विवरण', '品名', 'បរិយាយ', 'መግለጫ'],
        'quantity' => ['Quantity', 'Qty', 'Quantité', 'Количество', 'الكمية', 'मात्रा', '数量', 'បរិមាណ', 'ብዛት'],
        'unit' => ['Unit', 'Unité', 'Ед.', 'الوحدة', 'इकाई', '单位', 'ឯកតា', 'መለኪያ'],
        'price' => ['Unit price', 'Price', 'Prix unitaire', 'Цена', 'سعر الوحدة', 'السعر', 'इकाई मूल्य', '单价', 'តម្លៃឯកតា', 'តម្លៃ', 'የአንዱ ዋጋ', 'ዋጋ', 'Rate', 'Prix', 'New price', 'Nouveau prix'],
        'amount' => ['Amount', 'Montant', 'Сумма', 'المبلغ', 'राशि', '金额', 'ចំនួនទឹកប្រាក់', 'መጠን'],
        'ordered' => ['Ordered', 'Commandé', 'Заказано', 'المطلوب', 'आदेशित', '订购数量', 'បានបញ្ជាទិញ', 'የታዘዘ'],
        'delivered' => ['Delivered', 'Livré', 'Доставлено', 'المسلَّم', 'प्राप्त', '实送数量', 'បានដឹកជញ្ជូន', 'የቀረበ'],
    ],

    // A clause about the time for which a contract, rule or price list is valid
    'validity' => '/valid from|is valid|runs from|begins? on|starts? on|in force since|conclu du|entre en vigueur|commence le|à compter du|à partir du|s’applique|действует с|начинается|вступает|يسري|ساري|يبدأ|من تاريخ|वैध|मान्य|शुरू|प्रभावी|有效|起至|自.{0,12}起|止|生效|自\s*\d|សុពលភាព|ចាប់ផ្តើម|ይጸናል|ጸንቶ|የሚጀምረው|ይጀምራል/iu',
    'draft' => '/\bdraft\b|\bbrouillon\b|черновик|проект договора|مسودة|मसौदा|草稿|សេចក្តីព្រាង|ረቂቅ/iu',
    'version' => '/(?:Version|Версия|الإصدار|संस्करण|版本|កំណែ|ስሪት)\s*([\d.]+)/iu',
];

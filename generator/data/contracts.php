<?php

declare(strict_types=1);

/**
 * Individually written contract texts. {placeholders} are filled by code; the clause text '{prices}' becomes the price table.
 * Bilingual contracts have a second column under 'en'. Not checked by native speakers.
 */
return [
    'supply_en_goods' => [
        'title' => 'Supply Contract',
        'clauses' => [
            [
                '1. Parties',
                '{supplier}, tax number {supplier_tax} (the Supplier), and {company} (the Customer) agree on the supply of building materials.',
            ],
            ['2. Prices', '{prices}'],
            [
                '3. Term',
                'This contract is valid from {start} to {end}. The prices are fixed for the whole term and do not include VAT.',
            ],
            [
                '4. Price changes',
                'Any change of price requires a written amendment signed by both parties. An invoice above the agreed price may be returned unpaid.',
            ],
            [
                '5. Delivery',
                'Each delivery comes with a delivery note. The Customer signs for the quantity actually received and pays only for that quantity.',
            ],
            ['6. Payment', 'Invoices are due 30 days after the invoice date.'],
        ],
    ],
    'supply_en_service' => [
        'title' => 'Agreement for Skip Hire and Waste Disposal',
        'clauses' => [
            [
                '1. Parties',
                '{supplier}, tax number {supplier_tax} (the Contractor), collects construction waste for {company} (the Customer).',
            ],
            [
                '2. Service',
                'The Contractor places skips at the Customer’s sites, collects them when full and disposes of the waste lawfully. One lift is one collected skip.',
            ],
            ['3. Charges', '{prices}'],
            ['4. Term', 'The agreement runs from {start} to {end}.'],
            [
                '5. Invoicing',
                'The Contractor invoices once a month for the lifts of that month. The number of lifts can be the same in different months. Payment is due within 30 days.',
            ],
            ['6. Changes', 'Charges can be changed only by an amendment signed by both parties.'],
        ],
    ],
    'supply_fr' => [
        'title' => 'Contrat de fourniture',
        'clauses' => [
            [
                'Article 1 – Parties',
                '{supplier}, numéro fiscal {supplier_tax} (le Fournisseur), s’engage à livrer du ciment et du mortier à {company} (le Client).',
            ],
            ['Article 2 – Prix', '{prices}'],
            ['Article 3 – Durée', 'Le contrat est conclu du {start} au {end}. Les prix s’entendent hors taxes.'],
            [
                'Article 4 – Révision des prix',
                'Toute modification de prix fait l’objet d’un avenant écrit, signé par les deux parties. À défaut, le prix du présent contrat reste applicable.',
            ],
            [
                'Article 5 – Livraison',
                'Chaque livraison est accompagnée d’un bon de livraison. Le Client signe pour la quantité réellement reçue.',
            ],
            [
                'Article 6 – Paiement',
                'Les factures sont payables à 30 jours. Une même livraison ne peut être facturée qu’une seule fois.',
            ],
        ],
    ],
    'amendment_fr' => [
        'title' => 'Avenant n° 1 au contrat de fourniture',
        'clauses' => [
            [
                'Article 1 – Objet',
                'Le présent avenant modifie le contrat {contract_ref} conclu entre {supplier} et {company}.',
            ],
            ['Article 2 – Nouveaux prix', '{prices}'],
            [
                'Article 3 – Entrée en vigueur',
                'Les nouveaux prix s’appliquent aux commandes passées à partir du {start}. Les autres articles du contrat restent inchangés.',
            ],
            [
                'Article 4 – Motif',
                'La hausse résulte de l’augmentation du coût de l’énergie du four, justifiée par le Fournisseur.',
            ],
        ],
    ],
    'supply_ru' => [
        'title' => 'Договор поставки',
        'clauses' => [
            [
                '1. Стороны',
                '{supplier}, налоговый номер {supplier_tax} (Поставщик), поставляет металлопрокат для {company} (Покупатель).',
            ],
            ['2. Цены', '{prices}'],
            [
                '3. Срок действия',
                'Договор действует с {start} по {end}. Цены указаны без НДС и не меняются в течение всего срока.',
            ],
            [
                '4. Изменение цен',
                'Цена может быть изменена только письменным дополнительным соглашением, которое подписали обе стороны.',
            ],
            [
                '5. Поставка',
                'Количество проверяется при разгрузке и указывается в накладной. Покупатель оплачивает только фактически доставленный товар.',
            ],
            ['6. Оплата', 'Срок оплаты — 30 дней с даты счёта.'],
        ],
    ],
    'supply_zh' => [
        'title' => '建材供应合同',
        'clauses' => [
            ['第一条 双方', '供方：{supplier}，税号 {supplier_tax}。需方：{company}。供方向需方供应地砖和室内门。'],
            ['第二条 价格', '{prices}'],
            ['第三条 期限', '本合同自{start}起至{end}止有效。以上价格不含增值税，合同期内保持不变。'],
            ['第四条 价格变更', '任何价格变更必须由双方签署书面补充协议。电话或电子邮件约定无效。'],
            ['第五条 交货', '每次交货须附送货单。需方按实际收到的数量签收并付款。'],
            ['第六条 付款', '需方应在发票日期后30天内付款。'],
        ],
    ],
    'draft_zh' => [
        'title' => '建材供应合同（草稿，未签署）',
        'clauses' => [
            ['第一条 双方', '供方：{supplier}。需方：{company}。'],
            ['第二条 价格', '{prices}'],
            ['第三条 期限', '自{start}起至{end}止。'],
            ['第四条 说明', '本文件为谈判草稿，仅供讨论，以双方签署的正式合同为准。'],
        ],
    ],
    'supply_km' => [
        'title' => 'កិច្ចសន្យាជួលរន្ទា',
        'title_en' => 'Scaffolding Rental Contract',
        'clauses' => [
            [
                '១. ភាគី',
                '{supplier} លេខពន្ធ {supplier_tax} (អ្នកជួល) ជួលរន្ទាឱ្យ {company} (អតិថិជន)។',
                '1. Parties',
                '{supplier_latin}, tax number {supplier_tax} (the Lessor), rents scaffolding to {company} (the Customer).',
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
                'តម្លៃអាចផ្លាស់ប្តូរបាន លុះត្រាតែភាគីទាំងពីរចុះហត្ថលេខាលើឧបសម្ព័ន្ធជាលាយលក្ខណ៍អក្សរ។',
                '4. Price changes',
                'Prices change only by a written amendment signed by both parties.',
            ],
            ['៥. ការទូទាត់', 'វិក្កយបត្រត្រូវបង់ក្នុងរយៈពេល ៣០ ថ្ងៃ។', '5. Payment', 'Invoices are payable within 30 days.'],
        ],
    ],
    'employment_hi' => [
        'title' => 'रोज़गार अनुबंध',
        'title_en' => 'Employment Contract',
        'clauses' => [
            [
                '1. पक्ष',
                'नियोक्ता: {company}। कर्मचारी: {worker}।',
                '1. Parties',
                'Employer: {company}. Worker: {worker_latin}, {role}.',
            ],
            ['2. आरंभ', 'काम {start} से शुरू होता है।', '2. Start', 'Work starts on {start_en}.'],
            [
                '3. मज़दूरी',
                'प्रति घंटा दर {rate} VCR है। अतिरिक्त समय का भुगतान 1.5 गुना दर पर होता है।',
                '3. Pay',
                'The hourly rate is {rate} VCR. Overtime is paid at 1.5 times this rate.',
            ],
            [
                '4. कार्य समय',
                'सामान्य कार्य समय सोमवार से शुक्रवार, प्रतिदिन 8 घंटे है।',
                '4. Working time',
                'Normal working time is 8 hours per day, Monday to Friday.',
            ],
            [
                '5. भुगतान',
                'मज़दूरी अगले महीने की 5 तारीख़ तक बैंक खाते में दी जाती है।',
                '5. Payment',
                'Wages are paid to the bank account by the 5th day of the following month.',
            ],
            [
                '6. कटौती',
                'आयकर के अलावा कोई भी कटौती केवल लिखित सहमति से होगी।',
                '6. Deductions',
                'Apart from income tax, deductions need written consent.',
            ],
        ],
    ],
    'employment_am' => [
        'title' => 'የሥራ ውል',
        'title_en' => 'Employment Contract',
        'clauses' => [
            [
                '1. ተዋዋዮች',
                'አሠሪ፦ {company}። ሠራተኛ፦ {worker}።',
                '1. Parties',
                'Employer: {company}. Worker: {worker_latin}, {role}.',
            ],
            ['2. መጀመሪያ', 'ሥራው የሚጀምረው {start} ነው።', '2. Start', 'Work starts on {start_en}.'],
            [
                '3. ደመወዝ',
                'የሰዓት ክፍያው {rate} VCR ነው። የትርፍ ሰዓት ሥራ በ1.5 እጥፍ ይከፈላል።',
                '3. Pay',
                'The hourly rate is {rate} VCR. Overtime is paid at 1.5 times this rate.',
            ],
            [
                '4. የሥራ ሰዓት',
                'መደበኛ የሥራ ሰዓት ከሰኞ እስከ ዓርብ በቀን 8 ሰዓት ነው።',
                '4. Working time',
                'Normal working time is 8 hours per day, Monday to Friday.',
            ],
            [
                '5. ክፍያ',
                'ደመወዝ እስከ ሚቀጥለው ወር 5ኛ ቀን ድረስ በባንክ ይከፈላል።',
                '5. Payment',
                'Wages are paid to the bank account by the 5th day of the following month.',
            ],
        ],
    ],
    'lease_ar' => [
        'title' => 'عقد إيجار شقة',
        'clauses' => [
            ['١. الطرفان', 'المؤجر: {company}. المستأجر: {tenant}.'],
            ['٢. الشقة', 'الشقة رقم {unit} في {property}، {address}.'],
            ['٣. الإيجار', 'الإيجار الشهري {rent} كرونة فالدورية (VCR)، ويُدفع في الأيام الخمسة الأولى من كل شهر.'],
            ['٤. المدة', 'يبدأ العقد في {start} ولمدة غير محددة.'],
            ['٥. التأمين', 'يدفع المستأجر تأميناً يساوي إيجار شهر واحد: {rent} كرونة.'],
            ['٦. الإيصالات', 'يسلّم المؤجر إيصالاً عن كل دفعة نقدية. ولا يجوز رفع الإيجار إلا بملحق يوقّعه الطرفان.'],
        ],
    ],
    'lease_fr' => [
        'title' => 'Contrat de bail',
        'clauses' => [
            ['Article 1 – Parties', 'Bailleur : {company}. Locataire : {tenant}.'],
            ['Article 2 – Logement', 'Appartement {unit}, {property}, {address}.'],
            ['Article 3 – Loyer', 'Le loyer mensuel est de {rent} VCR, payable au plus tard le 5 du mois.'],
            ['Article 4 – Durée', 'Le bail commence le {start} pour une durée indéterminée.'],
            ['Article 5 – Dépôt de garantie', 'Le locataire verse un dépôt égal à un mois de loyer, soit {rent} VCR.'],
            ['Article 6 – Quittances', 'Le bailleur remet une quittance pour chaque paiement en espèces.'],
        ],
    ],
    'sale_ru' => [
        'title' => 'Договор купли-продажи квартиры',
        'clauses' => [
            ['1. Стороны', 'Продавец: {company}. Покупатель: {buyer}.'],
            ['2. Предмет договора', 'Квартира № {unit}, {property}, {address}, площадь {area} м².'],
            ['3. Цена', 'Полная цена квартиры составляет {price} VCR.'],
            ['4. Оплата', 'Покупатель перечисляет всю сумму на банковский счёт продавца до {start}.'],
            ['5. Передача', 'Ключи передаются после поступления полной оплаты.'],
        ],
    ],
    'sale_en' => [
        'title' => 'Apartment Sale Contract',
        'clauses' => [
            ['1. Parties', 'Seller: {company}. Buyer: {buyer}.'],
            ['2. Property', 'Apartment {unit}, {property}, {address}, floor area {area} m².'],
            ['3. Price', 'The full purchase price is {price} VCR.'],
            ['4. Payment', 'The buyer transfers the full price to the seller’s bank account by {start}.'],
            ['5. Handover', 'The keys are handed over after the full price has been received.'],
        ],
    ],
];

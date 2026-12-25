<?php

declare(strict_types=1);

/** More company rules, in the form of ../rules.php. The safety rules exist in the languages of the workers. */
$rule = fn(string $file, string $date, string $format, string $title, array $sections, string $lang = 'en') => [
    'file' => $file,
    'version' => '1.0',
    'date' => $date,
    'format' => $format,
    'title' => $title,
    'sections' => $sections,
    'lang' => $lang,
];

return [
    $rule('personnel_rules', '2024-01-02', 'pdf', 'Personnel Rules', [
        ['1. Contract first', 'Nobody starts work without a signed contract in a language the person understands.'],
        ['2. Time records', 'The site manager enters the hours of each worker on the same day. Hours above eight are overtime.'],
        ['3. Pay day', 'Wages are transferred by the 5th day of the following month. The Finance Manager reports every delay to the Managing Director.'],
        ['4. Complaints', 'Workers may complain in any language. The HR Officer answers within 10 working days.'],
    ]),
    $rule('rental_rules', '2024-01-02', 'docx', 'Rental Rules', [
        ['1. Lease', 'Every tenant signs a lease before the keys are handed over.'],
        ['2. Rent', 'The Rental Officer collects exactly the rent of the lease. A higher rent needs an amendment signed by the tenant.'],
        ['3. Cash', 'For cash the tenant receives a numbered receipt at once.'],
        ['4. Deposit', 'The deposit is one monthly rent and is returned within 30 days after the apartment is handed back.'],
    ]),
    $rule('sales_rules', '2024-02-01', 'pdf', 'Rules for Selling Apartments', [
        ['1. Price', 'The contract names the full price. Side agreements are prohibited.'],
        ['2. Discounts', 'A discount needs a written reason in the sales file and the consent of the Finance Manager.'],
        ['3. Payment', 'The price is paid by bank transfer only.'],
    ]),
    $rule('archive_rules', '2024-03-01', 'docx', 'Archive Rules', [
        ['1. What is kept', 'Invoices, delivery notes, contracts, amendments, receipts, time records and wage records.'],
        ['2. How long', 'The periods of the law apply: 8 years for accounting records and 6 years for personnel records.'],
        ['3. Changes', 'A filed document is never replaced. A corrected version is added with its own date.'],
    ]),
    $rule('safety_rules_km', '2024-01-15', 'pdf', 'វិធានសុវត្ថិភាពការដ្ឋាន', [
        ['១. ការបណ្តុះបណ្តាល', 'កម្មករគ្រប់រូបត្រូវរៀនវគ្គសុវត្ថិភាពមុនថ្ងៃធ្វើការដំបូង និងរៀនឡើងវិញរៀងរាល់ 12 ខែ។'],
        ['២. មួកសុវត្ថិភាព', 'ត្រូវពាក់មួកសុវត្ថិភាពជានិច្ចនៅលើការដ្ឋាន។'],
        ['៣. រន្ទា', 'កុំឡើងរន្ទាដែលមិនទាន់បានពិនិត្យ។'],
    ], 'km'),
    $rule('safety_rules_hi', '2024-01-15', 'pdf', 'निर्माण स्थल के सुरक्षा नियम', [
        ['1. प्रशिक्षण', 'हर कर्मचारी पहले कार्य दिवस से पहले और फिर हर 12 महीने में सुरक्षा प्रशिक्षण लेता है।'],
        ['2. हेलमेट', 'निर्माण स्थल पर हमेशा सुरक्षा हेलमेट पहनें।'],
        ['3. मचान', 'बिना जाँचे मचान पर न चढ़ें।'],
    ], 'hi'),
    $rule('safety_rules_am', '2024-01-15', 'docx', 'የግንባታ ቦታ የደህንነት ደንቦች', [
        ['1. ሥልጠና', 'እያንዳንዱ ሠራተኛ ከመጀመሪያው የሥራ ቀን በፊት እና በየ12 ወሩ የደህንነት ሥልጠና ይወስዳል።'],
        ['2. የራስ ቁር', 'በግንባታ ቦታ ሁልጊዜ የደህንነት የራስ ቁር ያድርጉ።'],
        ['3. መወጣጫ', 'ያልተመረመረ መወጣጫ ላይ አይውጡ።'],
    ], 'am'),
    $rule('safety_rules_ar', '2024-01-15', 'pdf', 'قواعد السلامة في موقع البناء', [
        ['1. التدريب', 'يتلقى كل عامل تدريب السلامة قبل يوم العمل الأول، ثم كل 12 شهراً.'],
        ['2. الخوذة', 'يجب ارتداء خوذة السلامة دائماً في الموقع.'],
        ['3. السقالات', 'لا تصعد على سقالة لم يتم فحصها.'],
    ], 'ar'),
];

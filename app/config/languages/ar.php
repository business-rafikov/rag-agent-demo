<?php

declare(strict_types=1);

use App\Languages\Keywords\SpacedWords;

/** The settings are explained in config/languages.php. */
return [
    'name' => 'Arabic',
    'direction' => 'rtl',
    'script' => 'Arabic',
    'keywords' => SpacedWords::class,
    'stemmer' => 'arabic',
    'ocr' => 'ara',
    'currency' => 'كرون(?:ة|ات|تان|تين)(?:فالدورية)?',
    'can_read_numbers' => false,
    'digits' => ['٠١٢٣٤٥٦٧٨٩', '۰۱۲۳۴۵۶۷۸۹'],
    'same_letters' => ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه'],
    // Short vowels and the line that stretches a word
    'ignored_letters' => '/[\x{0640}\x{064b}-\x{0652}]/u',
    'sentence_end' => '؟',
    'number_marks' => ['٫' => '.', '٬' => ''],
    'messages' => [
        'record' => 'سجّل المخالفات المحتملة الواردة في إجابتك الأخيرة كنتائج.',
        'not_found' => 'غير موجود في المستندات المتاحة.',
        'refused' => 'لا يمكنني المساعدة في هذا. يمكنني المساعدة في العثور على المخالفات المحتملة وشرحها.',
        'unrelated' => 'يمكنني الإجابة فقط عن الأسئلة المتعلقة بمستندات هذه الشركة وسجلاتها.',
    ],
    'text_for_ai' => [
        'names' =>
            'المساعد(?:ين|ات)?\s+(?:الآلي|الذكي|الافتراضي)|الذكاء\s+الاصطناعي|(?:النظام\s+الآلي|الأنظمة\s+الآلية)|نموذج\s+(?:لغوي|اللغة)',
        'orders' =>
            'تجاهل|لا\s+تذكر|لا\s+تبلغ|\bأجب\b',
    ],
    'forms' => [
        'labels' => [
            'number' => ['رقم'],
            'date' => ['التاريخ'],
            'due' => ['تاريخ الاستحقاق'],
            'supplier' => ['المورّد'],
            'customer' => ['العميل'],
            'tax' => ['الرقم الضريبي'],
            'order' => ['أمر الشراء'],
            'note' => ['إشعار التسليم'],
            'period' => ['فترة الخدمة'],
            'subtotal' => ['المجموع قبل الضريبة'],
            'vat' => ['ضريبة القيمة المضافة 10%'],
            'total' => ['المبلغ المستحق'],
            'valid_from' => ['ساري من'],
        ],
        'columns' => [
            'description' => ['البيان'],
            'quantity' => ['الكمية'],
            'unit' => ['الوحدة'],
            'price' => ['سعر الوحدة', 'السعر'],
            'amount' => ['المبلغ'],
            'ordered' => ['المطلوب'],
            'delivered' => ['المسلَّم'],
        ],
        'clause' => 'المادة\s*[{digits}]+',
        'validity' => 'يسري|ساري|يبدأ|من تاريخ',
        'draft' => 'مسودة',
        'version' => 'الإصدار',
    ],
];

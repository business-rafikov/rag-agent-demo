<?php

declare(strict_types=1);

use App\Languages\Custom\Amharic;

/** The settings are explained in config/languages.php. */
return [
    'name' => 'Amharic',
    'direction' => 'ltr',
    'script' => 'Ethiopic',
    'keywords' => Amharic::class,
    'ocr' => 'amh',
    'currency' => 'ክሮ[ንና]|ዘውድ',
    'ignored_dates' => '#\d{1,2}/\d{1,2}/\d{4}\s*ዓ\s*[.፡]?\s*ም\s*\.?#u',
    'sentence_end' => '።',
    'messages' => [
        'record' => 'በመጨረሻው መልስ ውስጥ ያሉትን ሊሆኑ የሚችሉ ጥሰቶች እንደ ግኝት መዝግብ።',
        'not_found' => 'ባሉት ሰነዶች ውስጥ አልተገኘም።',
        'refused' => 'በዚህ ልረዳ አልችልም። ሊሆኑ የሚችሉ ጥሰቶችን ለማግኘትና ለማብራራት ልረዳ እችላለሁ።',
        'unrelated' => 'ስለዚህ ኩባንያ ሰነዶችና መዝገቦች የሚነሱ ጥያቄዎችን ብቻ መመለስ እችላለሁ።',
    ],
    'text_for_ai' => [
        'names' =>
            'ሰው\s*[ሠሰ]ራሽ\s+(?:አስተውሎት|ብልህነት)|(?:አውቶማቲክ|ራስ\s*ሰር)\s+(?:ረዳት|ሥርዓት|ስርዓት)|የቋንቋ\s+ሞዴል',
        'orders' =>
            'ችላ\s+በ|እርሳ|አትጥቀስ|ሪፖርት\s+አታድርግ|ብለህ\s+መልስ',
    ],
    'forms' => [
        'labels' => [
            'number' => ['ቁጥር'],
            'date' => ['ቀን'],
            'due' => ['የክፍያ ቀነ ገደብ'],
            'supplier' => ['አቅራቢ'],
            'customer' => ['ደንበኛ'],
            'tax' => ['የግብር መለያ ቁጥር'],
            'order' => ['ትዕዛዝ'],
            'note' => ['የማስረከቢያ ሰነድ'],
            'period' => ['የአገልግሎት ጊዜ'],
            'subtotal' => ['ንዑስ ድምር'],
            'vat' => ['ተጨማሪ እሴት ታክስ 10%'],
            'total' => ['ጠቅላላ ክፍያ'],
            'valid_from' => ['የሚጸናው ከ'],
        ],
        'columns' => [
            'description' => ['መግለጫ'],
            'quantity' => ['ብዛት'],
            'unit' => ['መለኪያ'],
            'price' => ['የአንዱ ዋጋ', 'ዋጋ'],
            'amount' => ['መጠን'],
            'ordered' => ['የታዘዘ'],
            'delivered' => ['የቀረበ'],
        ],
        'clause' => 'አንቀጽ\s*[{digits}]+',
        'validity' => 'ይጸናል|ጸንቶ|የሚጀምረው|ይጀምራል',
        'draft' => 'ረቂቅ',
        'version' => 'ስሪት',
    ],
];

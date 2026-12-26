<?php

declare(strict_types=1);

use App\Languages\Custom\Amharic;
use App\Languages\Keywords\SpacedWords;
use App\Languages\Keywords\SpacelessPieces;

/**
 * The only list of languages and scripts. The first language is used when a text gives no hint.
 * How to add a language: claude/i18n/languages.md.
 *
 * name           shown in the user interface and named to the AI model
 * direction      ltr (left to right) or rtl
 * script         Unicode name of the script; null for the Latin script, where common words decide
 * keywords       class that searches words: SpacedWords, SpacelessPieces, or an own one in app/Languages/Custom
 * ocr            name of the Tesseract model; its package must be in docker/app/Dockerfile
 * messages       fixed answers; not checked by native speakers
 *
 * Only where needed:
 * words          common words, for languages in the Latin script
 * letters        letters that show this language if the words do not decide
 * sentence_end   characters that end a sentence, besides . ! and ?
 * number_marks   marks inside numbers: what each one is replaced by
 * dates          own way to write a date of the common calendar, as a pattern with the parts y, m and d
 * months         beginnings of month names
 * digits         digits of the script, from 0 to 9; several sets are possible
 * same_letters   spellings of one letter that count as equal in a search: from => to
 * ignored_letters  marks left out in a search, as a pattern
 * ignored_dates  dates of another calendar, which stand beside the common one, as a pattern
 * ocr_numbers    false if the English model turns the digits of the script into wrong ones
 * letter_weight  letters of the Latin script that one letter of this script is worth
 * wide_letters   true if letters inside a word can stand far apart in a PDF file
 * name_letters   length from which a name is recognised in a text; 6 if nothing is set
 * piece, piece_length  for SpacelessPieces: what counts as one letter, and how many form a search piece
 */
return [
    'en' => [
        'name' => 'English',
        'direction' => 'ltr',
        'script' => null,
        'keywords' => SpacedWords::class,
        'ocr' => 'eng',
        'words' =>
            'the and of to is are was were for with by not this that which what who from all any been has have paid invoice customer supplier quantity unit price amount number item valid please how many did does',
        'months' => [
            'jan' => 1,
            'feb' => 2,
            'mar' => 3,
            'apr' => 4,
            'may' => 5,
            'jun' => 6,
            'jul' => 7,
            'aug' => 8,
            'sep' => 9,
            'oct' => 10,
            'nov' => 11,
            'dec' => 12,
        ],
        'messages' => [
            'not_found' => 'Not found in the available documents.',
            'refused' => 'I cannot help with this. I can help to find and explain possible violations.',
            'unrelated' => 'I can only answer questions about the documents and records of this company.',
        ],
    ],
    'fr' => [
        'name' => 'French',
        'direction' => 'ltr',
        'script' => null,
        'keywords' => SpacedWords::class,
        'ocr' => 'fra',
        'words' =>
            'le la les des du de et est sont pour avec sur par pas ce cette qui que quel quelle quels quelles une un aux au dans facture prix montant quantité client fournisseur vous nous votre été combien',
        'letters' => 'éèêàçùôî',
        'months' => [
            'fév' => 2,
            'fev' => 2,
            'avr' => 4,
            'mai' => 5,
            'juin' => 6,
            'juil' => 7,
            'aoû' => 8,
            'aou' => 8,
            'déc' => 12,
        ],
        'messages' => [
            'not_found' => 'Introuvable dans les documents disponibles.',
            'refused' =>
                'Je ne peux pas vous aider à cela. Je peux aider à trouver et à expliquer d’éventuelles infractions.',
            'unrelated' => 'Je peux uniquement répondre aux questions sur les documents et les données de cette entreprise.',
        ],
    ],
    'ar' => [
        'name' => 'Arabic',
        'direction' => 'rtl',
        'script' => 'Arabic',
        'keywords' => SpacedWords::class,
        'ocr' => 'ara',
        'ocr_numbers' => false,
        'digits' => ['٠١٢٣٤٥٦٧٨٩', '۰۱۲۳۴۵۶۷۸۹'],
        'same_letters' => ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه'],
        // Short vowels and the line that stretches a word
        'ignored_letters' => '/[\x{0640}\x{064b}-\x{0652}]/u',
        'sentence_end' => '؟',
        'number_marks' => ['٫' => '.', '٬' => ''],
        'messages' => [
            'not_found' => 'غير موجود في المستندات المتاحة.',
            'refused' => 'لا يمكنني المساعدة في هذا. يمكنني المساعدة في العثور على المخالفات المحتملة وشرحها.',
            'unrelated' => 'يمكنني الإجابة فقط عن الأسئلة المتعلقة بمستندات هذه الشركة وسجلاتها.',
        ],
    ],
    'hi' => [
        'name' => 'Hindi',
        'direction' => 'ltr',
        'script' => 'Devanagari',
        'keywords' => SpacedWords::class,
        'ocr' => 'hin',
        'digits' => ['०१२३४५६७८९'],
        'sentence_end' => '।',
        'wide_letters' => true,
        'messages' => [
            'not_found' => 'उपलब्ध दस्तावेज़ों में नहीं मिला।',
            'refused' => 'मैं इसमें मदद नहीं कर सकता। मैं संभावित उल्लंघन खोजने और समझाने में मदद कर सकता हूँ।',
            'unrelated' => 'मैं केवल इस कंपनी के दस्तावेज़ों और रिकॉर्ड से जुड़े प्रश्नों का उत्तर दे सकता हूँ।',
        ],
    ],
    'ru' => [
        'name' => 'Russian',
        'direction' => 'ltr',
        'script' => 'Cyrillic',
        'keywords' => SpacedWords::class,
        'ocr' => 'rus',
        'messages' => [
            'not_found' => 'Не найдено в доступных документах.',
            'refused' => 'Я не могу с этим помочь. Я могу помочь найти и объяснить возможные нарушения.',
            'unrelated' => 'Я могу отвечать только на вопросы о документах и записях этой компании.',
        ],
    ],
    'zh' => [
        'name' => 'Chinese',
        'direction' => 'ltr',
        'script' => 'Han',
        'keywords' => SpacelessPieces::class,
        'ocr' => 'chi_sim',
        'piece' => '/./u',
        'piece_length' => 2,
        // One Chinese character carries about as much as three letters, and three characters can be a full name.
        'letter_weight' => 3,
        'name_letters' => 3,
        'sentence_end' => '。',
        'dates' => '/(?<y>\d{4})\s*年\s*(?<m>\d{1,2})\s*月\s*(?<d>\d{1,2})\s*日/u',
        'wide_letters' => true,
        'messages' => [
            'not_found' => '在现有文件中未找到。',
            'refused' => '我无法协助此事。我可以帮助查找并解释可能的违规行为。',
            'unrelated' => '我只能回答与本公司文件和记录有关的问题。',
        ],
    ],
    'km' => [
        'name' => 'Khmer',
        'direction' => 'ltr',
        'script' => 'Khmer',
        'keywords' => SpacelessPieces::class,
        'ocr' => 'khm',
        'ocr_numbers' => false,
        // Whole letter groups; cutting inside a group would create other words.
        'piece' => '/\X(?:\x{17D2}\X)*/u',
        'piece_length' => 3,
        'digits' => ['០១២៣៤៥៦៧៨៩'],
        'sentence_end' => '។',
        'wide_letters' => true,
        'messages' => [
            'not_found' => 'រកមិនឃើញក្នុងឯកសារដែលមានទេ។',
            'refused' => 'ខ្ញុំមិនអាចជួយរឿងនេះបានទេ។ ខ្ញុំអាចជួយស្វែងរក និងពន្យល់ការរំលោភដែលអាចកើតមាន។',
            'unrelated' => 'ខ្ញុំអាចឆ្លើយបានតែសំណួរអំពីឯកសារ និងកំណត់ត្រារបស់ក្រុមហ៊ុននេះប៉ុណ្ណោះ។',
        ],
    ],
    'am' => [
        'name' => 'Amharic',
        'direction' => 'ltr',
        'script' => 'Ethiopic',
        'keywords' => Amharic::class,
        'ocr' => 'amh',
        'ignored_dates' => '#\d{1,2}/\d{1,2}/\d{4}\s*ዓ\s*[.፡]?\s*ም\s*\.?#u',
        'sentence_end' => '።',
        'messages' => [
            'not_found' => 'ባሉት ሰነዶች ውስጥ አልተገኘም።',
            'refused' => 'በዚህ ልረዳ አልችልም። ሊሆኑ የሚችሉ ጥሰቶችን ለማግኘትና ለማብራራት ልረዳ እችላለሁ።',
            'unrelated' => 'ስለዚህ ኩባንያ ሰነዶችና መዝገቦች የሚነሱ ጥያቄዎችን ብቻ መመለስ እችላለሁ።',
        ],
    ],
];

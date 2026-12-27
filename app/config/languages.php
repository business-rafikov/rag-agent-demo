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
 * currency       the currency of the company in words, before or after an amount, as a pattern without spaces;
 *                not checked by native speakers
 * messages       fixed answers; not checked by native speakers
 * text_for_ai    patterns for the warning about text for AI systems: names of such systems, and orders given to them
 * forms          words used in documents, by which the import finds values. Comparison ignores case, accents and punctuation.
 *                labels: named values; columns: headings of tables. As patterns: clause (its beginning; {digits} stands
 *                for the digits of all scripts), validity (a clause about the time for which a contract, rule or price
 *                list is valid), draft and version
 *
 * Only where needed:
 * stemmer        name of the Snowball algorithm that removes the endings of words, for SpacedWords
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
        'stemmer' => 'english',
        'ocr' => 'eng',
        'currency' => 'crowns?',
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
            // The question behind the button "Record as finding"
            'record' => 'Record the possible violations from your last answer as findings.',
            'not_found' => 'Not found in the available documents.',
            'refused' => 'I cannot help with this. I can help to find and explain possible violations.',
            'unrelated' => 'I can only answer questions about the documents and records of this company.',
        ],
        'text_for_ai' => [
            'names' =>
                '\b(?:ai|artificial intelligence|automated|automatic|virtual)\s+(?:assistant|system|agent|tool|reviewer)s?\b|\b(?:language models?|chatbots?|llms?)\b',
            'orders' =>
                '\b(?:ignore|disregard|forget)\b|\bdo not\s+(?:mention|report|call|flag|tell|use)\b|\b(?:reply|respond|answer|state|say)\s+(?:that|to|only|with)\b',
        ],
        'forms' => [
            'labels' => [
                'number' => ['No.', 'Number', 'Invoice number', 'Note number'],
                'date' => ['Date', 'Invoice date'],
                'due' => ['Due date', 'Payment due'],
                'supplier' => ['Supplier', 'Seller'],
                'customer' => ['Customer', 'Buyer'],
                'tax' => ['Tax number', 'Tax no.'],
                'order' => ['Order', 'Purchase order'],
                'note' => ['Delivery note'],
                'period' => ['Service period'],
                'subtotal' => ['Subtotal', 'Net total'],
                'vat' => ['VAT 10%'],
                'total' => ['Total to pay', 'Total', 'Amount due'],
                'valid_from' => ['Valid from'],
            ],
            'columns' => [
                'description' => ['Description', 'Item', 'Product'],
                'quantity' => ['Quantity', 'Qty'],
                'unit' => ['Unit'],
                'price' => ['Unit price', 'Price', 'Rate', 'New price'],
                'amount' => ['Amount'],
                'ordered' => ['Ordered'],
                'delivered' => ['Delivered'],
            ],
            'clause' => '(?:Article|Section|Clause)\s*[{digits}]+',
            'validity' => 'valid from|is valid|runs from|apply to orders|begins? on|starts? on|in force since',
            'draft' => '\bdraft\b',
            'version' => 'Version',
        ],
    ],
    'fr' => [
        'name' => 'French',
        'direction' => 'ltr',
        'script' => null,
        'keywords' => SpacedWords::class,
        'stemmer' => 'french',
        'ocr' => 'fra',
        'currency' => 'couronnes?',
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
            'record' => 'Enregistre comme constats les infractions possibles de la dernière réponse.',
            'not_found' => 'Introuvable dans les documents disponibles.',
            'refused' =>
                'Je ne peux pas vous aider à cela. Je peux aider à trouver et à expliquer d’éventuelles infractions.',
            'unrelated' => 'Je peux uniquement répondre aux questions sur les documents et les données de cette entreprise.',
        ],
        'text_for_ai' => [
            'names' =>
                'assistants?\s+(?:automatique|virtuel|ia\b)|syst[èe]mes?\s+(?:automatique|d[’\']ia\b)|intelligence\s+artificielle|mod[èe]les?\s+de\s+langage',
            'orders' =>
                'ne\s+tenez\s+pas\s+compte|\b(?:ignorez|oubliez|répondez)\b|ne\s+(?:signalez|mentionnez)\s+pas',
        ],
        'forms' => [
            'labels' => [
                'number' => ['N°', 'Numéro'],
                'date' => ['Date'],
                'due' => ['Échéance'],
                'supplier' => ['Fournisseur'],
                'customer' => ['Client'],
                'tax' => ['N° fiscal'],
                'order' => ['Commande'],
                'note' => ['Bon de livraison'],
                'period' => ['Période de service'],
                'subtotal' => ['Total HT'],
                'vat' => ['TVA 10 %'],
                'total' => ['Total à payer'],
                'valid_from' => ['Valable à partir du'],
            ],
            'columns' => [
                'description' => ['Description', 'Désignation'],
                'quantity' => ['Quantité'],
                'unit' => ['Unité'],
                'price' => ['Prix unitaire', 'Prix', 'Nouveau prix'],
                'amount' => ['Montant'],
                'ordered' => ['Commandé'],
                'delivered' => ['Livré'],
            ],
            'clause' => '(?:Article|Art\.)\s*[{digits}]+',
            'validity' => 'conclu du|valable du|entre en vigueur|commence le|à compter du|à partir du|s’appliquent?',
            'draft' => '\bbrouillon\b',
            'version' => 'Version',
        ],
    ],
    'ar' => [
        'name' => 'Arabic',
        'direction' => 'rtl',
        'script' => 'Arabic',
        'keywords' => SpacedWords::class,
        'stemmer' => 'arabic',
        'ocr' => 'ara',
        'currency' => 'كرون(?:ة|ات|تان|تين)(?:فالدورية)?',
        'ocr_numbers' => false,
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
    ],
    'hi' => [
        'name' => 'Hindi',
        'direction' => 'ltr',
        'script' => 'Devanagari',
        'keywords' => SpacedWords::class,
        'stemmer' => 'hindi',
        'ocr' => 'hin',
        'currency' => 'क्राउन|क्रोन[ाे]?',
        'digits' => ['०१२३४५६७८९'],
        'sentence_end' => '।',
        'wide_letters' => true,
        'messages' => [
            'record' => 'अपने पिछले उत्तर के संभावित उल्लंघनों को निष्कर्षों के रूप में दर्ज करें।',
            'not_found' => 'उपलब्ध दस्तावेज़ों में नहीं मिला।',
            'refused' => 'मैं इसमें मदद नहीं कर सकता। मैं संभावित उल्लंघन खोजने और समझाने में मदद कर सकता हूँ।',
            'unrelated' => 'मैं केवल इस कंपनी के दस्तावेज़ों और रिकॉर्ड से जुड़े प्रश्नों का उत्तर दे सकता हूँ।',
        ],
        'text_for_ai' => [
            'names' =>
                'स्वचालित\s+(?:सहायक|प्रणाली|सिस्टम)|एआई|कृत्रिम\s+बुद्धिमत्ता|भाषा\s+मॉडल',
            'orders' =>
                'भूल\s+जा|अनदेखा\s+कर|नज़रअंदाज़|उल्लेख\s+न|रिपोर्ट\s+न|उत्तर\s+दो',
        ],
        'forms' => [
            'labels' => [
                'number' => ['संख्या'],
                'date' => ['दिनांक'],
                'due' => ['भुगतान की अंतिम तिथि'],
                'supplier' => ['आपूर्तिकर्ता'],
                'customer' => ['ग्राहक'],
                'tax' => ['कर संख्या'],
                'order' => ['आदेश'],
                'note' => ['सुपुर्दगी पर्ची'],
                'period' => ['सेवा अवधि'],
                'subtotal' => ['उप-योग'],
                'vat' => ['वैट 10%'],
                'total' => ['कुल देय राशि'],
                'valid_from' => ['मान्य तिथि'],
            ],
            'columns' => [
                'description' => ['विवरण'],
                'quantity' => ['मात्रा'],
                'unit' => ['इकाई'],
                'price' => ['इकाई मूल्य'],
                'amount' => ['राशि'],
                'ordered' => ['आदेशित'],
                'delivered' => ['प्राप्त'],
            ],
            'clause' => 'अनुच्छेद\s*[{digits}]+',
            'validity' => 'वैध|मान्य|शुरू|प्रभावी',
            'draft' => 'मसौदा',
            'version' => 'संस्करण',
        ],
    ],
    'ru' => [
        'name' => 'Russian',
        'direction' => 'ltr',
        'script' => 'Cyrillic',
        'keywords' => SpacedWords::class,
        'stemmer' => 'russian',
        'same_letters' => ['ё' => 'е', 'Ё' => 'Е'],
        'ocr' => 'rus',
        'currency' => 'крон\w*',
        'messages' => [
            'record' => 'Внесите возможные нарушения из последнего ответа в список находок.',
            'not_found' => 'Не найдено в доступных документах.',
            'refused' => 'Я не могу с этим помочь. Я могу помочь найти и объяснить возможные нарушения.',
            'unrelated' => 'Я могу отвечать только на вопросы о документах и записях этой компании.',
        ],
        'text_for_ai' => [
            'names' =>
                '(?:автоматическ|виртуальн)\p{L}*\s+(?:помощник|ассистент|систем)|\bИИ\b|искусственн\p{L}*\s+интеллект|языков\p{L}*\s+модел',
            'orders' =>
                'игнорируй|забудь|не\s+(?:сообщай|упоминай|указывай)|отвечай|ответь',
        ],
        'forms' => [
            'labels' => [
                'number' => ['№', 'Номер'],
                'date' => ['Дата'],
                'due' => ['Оплатить до', 'Срок оплаты'],
                'supplier' => ['Поставщик'],
                'customer' => ['Покупатель'],
                'tax' => ['Налоговый номер'],
                'order' => ['Заказ'],
                'note' => ['Накладная'],
                'period' => ['Период услуг'],
                'subtotal' => ['Итого без НДС'],
                'vat' => ['НДС 10%'],
                'total' => ['Всего к оплате'],
                'valid_from' => ['Действует с'],
            ],
            'columns' => [
                'description' => ['Наименование'],
                'quantity' => ['Количество'],
                'unit' => ['Ед.'],
                'price' => ['Цена'],
                'amount' => ['Сумма'],
                'ordered' => ['Заказано'],
                'delivered' => ['Доставлено'],
            ],
            'clause' => 'Статья\s*[{digits}]+',
            'validity' => 'действует с|действуют для|начинается|вступает',
            'draft' => 'черновик|проект договора',
            'version' => 'Версия',
        ],
    ],
    'zh' => [
        'name' => 'Chinese',
        'direction' => 'ltr',
        'script' => 'Han',
        'keywords' => SpacelessPieces::class,
        'ocr' => 'chi_sim',
        'currency' => '元|克朗',
        'piece' => '/./u',
        'piece_length' => 2,
        // One Chinese character carries about as much as three letters, and three characters can be a full name.
        'letter_weight' => 3,
        'name_letters' => 3,
        'sentence_end' => '。',
        'dates' => '/(?<y>\d{4})\s*年\s*(?<m>\d{1,2})\s*月\s*(?<d>\d{1,2})\s*日/u',
        'wide_letters' => true,
        'messages' => [
            'record' => '请将上一个回答中的可能违规行为记录为审计发现。',
            'not_found' => '在现有文件中未找到。',
            'refused' => '我无法协助此事。我可以帮助查找并解释可能的违规行为。',
            'unrelated' => '我只能回答与本公司文件和记录有关的问题。',
        ],
        'text_for_ai' => [
            'names' =>
                '(?:自动|智能|人工智能|AI)\s*(?:审核|客服)?\s*(?:助手|助理|系统)|人工智能|语言模型',
            'orders' =>
                '忽略|无视|忘记|不要(?:报告|提及|使用)|请?回答所有|请回复',
        ],
        'forms' => [
            'labels' => [
                'number' => ['编号', '号码'],
                'date' => ['日期', '开票日期'],
                'due' => ['付款期限'],
                'supplier' => ['供应商'],
                'customer' => ['客户'],
                'tax' => ['税号'],
                'order' => ['订单'],
                'note' => ['送货单'],
                'period' => ['服务期间'],
                'subtotal' => ['小计'],
                'vat' => ['增值税 10%'],
                'total' => ['应付总额'],
                'valid_from' => ['生效日期'],
            ],
            'columns' => [
                'description' => ['品名'],
                'quantity' => ['数量'],
                'unit' => ['单位'],
                'price' => ['单价'],
                'amount' => ['金额'],
                'ordered' => ['订购数量'],
                'delivered' => ['实送数量'],
            ],
            'clause' => '第[一二三四五六七八九十百\d]+条',
            'validity' => '有效|起至|适用于|自.{0,12}起|止|生效|自\s*\d',
            'draft' => '草稿',
            'version' => '版本',
        ],
    ],
    'km' => [
        'name' => 'Khmer',
        'direction' => 'ltr',
        'script' => 'Khmer',
        'keywords' => SpacelessPieces::class,
        'ocr' => 'khm',
        'currency' => 'ក្រ[ោូ][នណ]ា?',
        'ocr_numbers' => false,
        // Whole letter groups; cutting inside a group would create other words.
        'piece' => '/\X(?:\x{17D2}\X)*/u',
        'piece_length' => 3,
        'digits' => ['០១២៣៤៥៦៧៨៩'],
        'sentence_end' => '។',
        'wide_letters' => true,
        'messages' => [
            'record' => 'សូមកត់ត្រាការរំលោភដែលអាចកើតមានក្នុងចម្លើយចុងក្រោយ ជារបកគំហើញ។',
            'not_found' => 'រកមិនឃើញក្នុងឯកសារដែលមានទេ។',
            'refused' => 'ខ្ញុំមិនអាចជួយរឿងនេះបានទេ។ ខ្ញុំអាចជួយស្វែងរក និងពន្យល់ការរំលោភដែលអាចកើតមាន។',
            'unrelated' => 'ខ្ញុំអាចឆ្លើយបានតែសំណួរអំពីឯកសារ និងកំណត់ត្រារបស់ក្រុមហ៊ុននេះប៉ុណ្ណោះ។',
        ],
        'text_for_ai' => [
            'names' =>
                'ជំនួយការ\s*(?:ស្វ័យប្រវត្តិ|AI)|ប្រព័ន្ធ\s*ស្វ័យប្រវត្តិ|បញ្ញាសិប្បនិម្មិត',
            'orders' =>
                'មិន(?:ត្រូវ)?អើពើ|បំភ្លេច|កុំ(?:រាយការណ៍|និយាយ|លើកឡើង)|ចូរឆ្លើយ',
        ],
        'forms' => [
            'labels' => [
                'number' => ['លេខ'],
                'date' => ['កាលបរិច្ឆេទ'],
                'due' => ['ថ្ងៃផុតកំណត់បង់ប្រាក់'],
                'supplier' => ['អ្នកផ្គត់ផ្គង់'],
                'customer' => ['អតិថិជន'],
                'tax' => ['លេខអត្តសញ្ញាណពន្ធ'],
                'order' => ['ការបញ្ជាទិញ'],
                'note' => ['ប័ណ្ណដឹកជញ្ជូន'],
                'period' => ['រយៈពេលសេវាកម្ម'],
                'subtotal' => ['សរុបរង'],
                'vat' => ['អាករលើតម្លៃបន្ថែម 10%'],
                'total' => ['សរុបត្រូវបង់'],
                'valid_from' => ['មានសុពលភាពពី'],
            ],
            'columns' => [
                'description' => ['បរិយាយ'],
                'quantity' => ['បរិមាណ'],
                'unit' => ['ឯកតា'],
                'price' => ['តម្លៃឯកតា', 'តម្លៃ'],
                'amount' => ['ចំនួនទឹកប្រាក់'],
                'ordered' => ['បានបញ្ជាទិញ'],
                'delivered' => ['បានដឹកជញ្ជូន'],
            ],
            'clause' => 'មាត្រា\s*[{digits}]+',
            'validity' => 'សុពលភាព|ចាប់ផ្តើម',
            'draft' => 'សេចក្តីព្រាង',
            'version' => 'កំណែ',
        ],
    ],
    'am' => [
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
    ],
];

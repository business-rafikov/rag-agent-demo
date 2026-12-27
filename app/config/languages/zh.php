<?php

declare(strict_types=1);

use App\Languages\Keywords\SpacelessPieces;

/** The settings are explained in config/languages.php. */
return [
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
    'has_wide_letters' => true,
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
];

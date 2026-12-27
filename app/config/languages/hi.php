<?php

declare(strict_types=1);

use App\Languages\Keywords\SpacedWords;

/** The settings are explained in config/languages.php. */
return [
    'name' => 'Hindi',
    'direction' => 'ltr',
    'script' => 'Devanagari',
    'keywords' => SpacedWords::class,
    'stemmer' => 'hindi',
    'ocr' => 'hin',
    'currency' => 'क्राउन|क्रोन[ाे]?',
    'digits' => ['०१२३४५६७८९'],
    'sentence_end' => '।',
    'has_wide_letters' => true,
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
];

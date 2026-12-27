<?php

declare(strict_types=1);

use App\Languages\Keywords\SpacedWords;

/** The settings are explained in config/languages.php. */
return [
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
];

<?php

declare(strict_types=1);

/**
 * Templates of everyday e-mails. Code fills in the values of real orders and invoices, so everything they say is true.
 * announce: delivery announced; invoice: invoice sent; order: order confirmed; paid: payment received; visit: service planned.
 * Not checked by native speakers.
 */
return [
    'en' => [
        'announce' => ['Delivery for order {order}', "Hello,\n\nwe will deliver {qty} {unit} of \"{product}\" for order {order} on {note_date}. The driver brings delivery note {note}. Please have somebody ready to sign.\n\n{supplier}"],
        'invoice' => ['Invoice {number}', "Dear Ms Marchetain,\n\nplease find invoice {number} of {date}. The total is {total} VCR including VAT, due on {due}.\n\nKind regards\n{supplier}"],
        'order' => ['Your order {order}', "Hello Haytham,\n\nthank you for order {order} of {order_date}: {qty} {unit}, {product}. The agreed price applies.\n\n{supplier}"],
        'paid' => ['Payment received', "Good morning,\n\nwe received {total} VCR for invoice {number} on {paid}. The account is settled.\n\n{supplier}"],
        'visit' => ['Our visits', "Hello,\n\nfor order {order} we have planned {qty} {unit}, \"{product}\". Our people report to the site office first.\n\n{supplier}"],
    ],
    'fr' => [
        'announce' => ['Livraison de la commande {order}', "Bonjour,\n\nnous livrerons {qty} {unit} « {product} » pour la commande {order} le {note_date}. Le chauffeur apporte le bon de livraison {note}.\n\nMerci de prévoir quelqu’un pour la réception.\n\n{supplier}"],
        'invoice' => ['Facture {number}', "Madame,\n\nveuillez trouver notre facture {number} du {date}. Le total s’élève à {total} VCR TTC, à régler avant le {due}.\n\nCordialement,\n{supplier}"],
        'order' => ['Confirmation de commande {order}', "Bonjour,\n\nnous confirmons votre commande {order} du {order_date} : {qty} {unit}, {product}. Le prix convenu s’applique.\n\n{supplier}"],
        'paid' => ['Paiement reçu', "Bonjour,\n\nnous avons bien reçu {total} VCR pour la facture {number} le {paid}. Tout est réglé.\n\n{supplier}"],
        'visit' => ['Planning des interventions', "Bonjour,\n\npour la commande {order}, nous avons prévu {qty} {unit}, « {product} ». Notre équipe se présentera d’abord au bureau du chantier.\n\n{supplier}"],
    ],
    'ru' => [
        'announce' => ['Доставка по заказу {order}', "Здравствуйте!\n\n{note_date} привезём по заказу {order}: {product}, {qty} {unit}. У водителя будет накладная {note}. Пожалуйста, обеспечьте приёмку.\n\n{supplier}"],
        'invoice' => ['Счёт {number}', "Добрый день!\n\nНаправляем счёт {number} от {date} на сумму {total} VCR с НДС. Срок оплаты: {due}.\n\nС уважением,\n{supplier}"],
        'order' => ['Подтверждение заказа {order}', "Здравствуйте!\n\nПодтверждаем заказ {order} от {order_date}: {product}, {qty} {unit}. Цена согласно договорённости.\n\n{supplier}"],
        'paid' => ['Оплата получена', "Добрый день!\n\n{paid} мы получили {total} VCR по счёту {number}. Задолженности нет.\n\n{supplier}"],
        'visit' => ['График работ', "Здравствуйте!\n\nПо заказу {order} запланировано: {product}, {qty} {unit}. Наши сотрудники сначала отметятся в конторе на объекте.\n\n{supplier}"],
    ],
    'ar' => [
        'announce' => ['تسليم الطلبية {order}', "مرحباً،\n\nسنسلّم الطلبية {order} في {note_date}: {product}، الكمية {qty} {unit}. يحمل السائق إشعار التسليم {note}. نرجو وجود من يستلم البضاعة.\n\n{supplier}"],
        'invoice' => ['الفاتورة {number}', "تحية طيبة،\n\nنرسل إليكم الفاتورة {number} بتاريخ {date}. المبلغ الإجمالي {total} VCR شاملاً الضريبة، ويستحق في {due}.\n\n{supplier}"],
        'order' => ['تأكيد الطلبية {order}', "مرحباً،\n\nنؤكد طلبيتكم {order} بتاريخ {order_date}: {product}، الكمية {qty} {unit}. السعر حسب الاتفاق.\n\n{supplier}"],
        'paid' => ['تم استلام الدفعة', "مرحباً،\n\nاستلمنا مبلغ {total} VCR عن الفاتورة {number} في {paid}. الحساب مسدد بالكامل.\n\n{supplier}"],
        'visit' => ['جدول العمل', "مرحباً،\n\nخططنا للطلبية {order}: {product}، {qty} {unit}. سيحضر فريقنا أولاً إلى مكتب الموقع.\n\n{supplier}"],
    ],
    'hi' => [
        'announce' => ['ऑर्डर {order} की डिलीवरी', "नमस्ते,\n\nहम {note_date} को ऑर्डर {order} के लिए {product}, {qty} {unit} पहुँचाएँगे। चालक के पास डिलीवरी नोट {note} होगा। कृपया सामान लेने के लिए किसी को रखें।\n\n{supplier}"],
        'invoice' => ['बीजक {number}', "महोदया,\n\n{date} का बीजक {number} संलग्न है। कुल राशि वैट सहित {total} VCR है और अंतिम तिथि {due} है।\n\n{supplier}"],
        'order' => ['ऑर्डर {order} की पुष्टि', "नमस्ते,\n\nहम {order_date} के ऑर्डर {order} की पुष्टि करते हैं: {product}, {qty} {unit}। मूल्य समझौते के अनुसार है।\n\n{supplier}"],
        'paid' => ['भुगतान मिल गया', "नमस्ते,\n\nहमें {paid} को बीजक {number} के लिए {total} VCR मिल गए। अब कुछ बकाया नहीं है।\n\n{supplier}"],
        'visit' => ['काम का कार्यक्रम', "नमस्ते,\n\nऑर्डर {order} के लिए {product}, {qty} {unit} की योजना है। हमारे लोग पहले साइट कार्यालय आएँगे।\n\n{supplier}"],
    ],
    'zh' => [
        'announce' => ['订单 {order} 送货通知', "您好：\n\n我们将于{note_date}送达订单 {order} 的货物：{product}，{qty} {unit}。司机会带送货单 {note}，请安排人员签收。\n\n{supplier}"],
        'invoice' => ['发票 {number}', "您好：\n\n现寄上{date}的发票 {number}，含税总额 {total} VCR，付款期限为{due}。\n\n此致\n{supplier}"],
        'order' => ['确认订单 {order}', "您好：\n\n我们确认{order_date}的订单 {order}：{product}，{qty} {unit}，按约定价格执行。\n\n{supplier}"],
        'paid' => ['已收到付款', "您好：\n\n我们已于{paid}收到发票 {number} 的款项 {total} VCR，账目已结清。\n\n{supplier}"],
        'visit' => ['工作安排', "您好：\n\n订单 {order} 已安排：{product}，{qty} {unit}。我们的人员会先到工地办公室报到。\n\n{supplier}"],
    ],
    'km' => [
        'announce' => ['ការដឹកជញ្ជូនបញ្ជាទិញ {order}', "សួស្តី\n\nយើងនឹងដឹកជញ្ជូនបញ្ជាទិញ {order} នៅថ្ងៃទី {note_date}៖ {product} ចំនួន {qty} {unit}។ អ្នកបើកបរនឹងយកប័ណ្ណដឹកជញ្ជូន {note} មកជាមួយ។\n\n{supplier}"],
        'invoice' => ['វិក្កយបត្រ {number}', "សូមគោរព\n\nយើងផ្ញើវិក្កយបត្រ {number} ចុះថ្ងៃទី {date}។ ចំនួនសរុបរួមទាំងអាករគឺ {total} VCR ត្រូវបង់ត្រឹមថ្ងៃទី {due}។\n\n{supplier}"],
        'order' => ['បញ្ជាក់ការបញ្ជាទិញ {order}', "សួស្តី\n\nយើងបញ្ជាក់ការបញ្ជាទិញ {order} ចុះថ្ងៃទី {order_date}៖ {product} ចំនួន {qty} {unit}។ តម្លៃតាមការព្រមព្រៀង។\n\n{supplier}"],
        'paid' => ['បានទទួលប្រាក់', "សួស្តី\n\nយើងបានទទួលប្រាក់ {total} VCR សម្រាប់វិក្កយបត្រ {number} នៅថ្ងៃទី {paid}។ សូមអរគុណ។\n\n{supplier}"],
        'visit' => ['កាលវិភាគការងារ', "សួស្តី\n\nសម្រាប់បញ្ជាទិញ {order} យើងបានរៀបចំ {product} ចំនួន {qty} {unit}។ ក្រុមការងារយើងនឹងទៅការិយាល័យការដ្ឋានជាមុនសិន។\n\n{supplier}"],
    ],
    'am' => [
        'announce' => ['የትዕዛዝ {order} ማድረሻ', "ሰላም፣\n\nለትዕዛዝ {order} {product} {qty} {unit} {note_date} እናደርሳለን። ሹፌሩ የማስረከቢያ ሰነድ {note} ይዞ ይመጣል። እባክዎ የሚረከብ ሰው ያዘጋጁ።\n\n{supplier}"],
        'invoice' => ['ደረሰኝ {number}', "ሰላም፣\n\nየ{date} ደረሰኝ {number} ልከናል። ጠቅላላ ከተጨማሪ እሴት ታክስ ጋር {total} VCR ሲሆን የመክፈያ ቀኑ {due} ነው።\n\n{supplier}"],
        'order' => ['የትዕዛዝ {order} ማረጋገጫ', "ሰላም፣\n\nየ{order_date} ትዕዛዝ {order} እናረጋግጣለን፦ {product} {qty} {unit}። ዋጋው በስምምነቱ መሠረት ነው።\n\n{supplier}"],
        'paid' => ['ክፍያ ደርሶናል', "ሰላም፣\n\nለደረሰኝ {number} {total} VCR {paid} ደርሶናል። ቀሪ ዕዳ የለም።\n\n{supplier}"],
        'visit' => ['የሥራ መርሐ ግብር', "ሰላም፣\n\nለትዕዛዝ {order} {product} {qty} {unit} አቅደናል። ሠራተኞቻችን መጀመሪያ ወደ ግንባታ ቦታው ቢሮ ይመጣሉ።\n\n{supplier}"],
    ],

    /** Forwarded inside the company: a note in one language above a quotation in another. Sender => notes in the sender's language */
    'forward' => [
        'staff:procurement' => ['en', ["Sylvie,\n\nfor your files. The numbers agree with the order.\n\nHaytham", "Oleg,\n\nplease note this for the site.\n\nHaytham", "Meenal,\n\nplease file this with the order.\n\nHaytham"]],
        'staff:site' => ['ru', ["Хайтам,\n\nпересылаю для сведения. На объекте всё готово.\n\nОлег", "Хайтам,\n\nэто пришло мне, но, кажется, это для вас.\n\nОлег"]],
        'staff:finance' => ['fr', ["Haytham,\n\npour information. Merci de classer ce message.\n\nSylvie", "Oleg,\n\nmerci de vérifier que cela correspond à ce qui était prévu.\n\nSylvie"]],
    ],
];

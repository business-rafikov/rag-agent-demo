<?php

declare(strict_types=1);

/**
 * The example questions with answers prepared during development from the sample documents, not by an AI call.
 * They are shown when the AI system is off or its budget is used up. A test checks every quote and every record.
 */
return [
    [
        'lang' => 'en',
        'question' => 'Which invoices charge more than the contract price?',
        'answer' => <<<'A'
        Four invoices in the sample charge a higher unit price than the valid contract. No signed amendment was found for any of them, so each is a **possible violation** of article 12 of the Accounting and Cash Act: <cite file="laws/accounting_and_cash_act.pdf"><q>A price above the contract or the valid price list is payable only after both parties have signed a written amendment.</q></cite>

        | Invoice | Product | Contract | Invoiced | Too much, without VAT |
        |---|---|---|---|---|
        | BA-2024-0273 | Washed sand 0-4 mm | 21.00 | 22.53 | 61.20 |
        | СМ-2024-0120 | Steel rebar 12 mm | 707.82 | 755.95 | 1,058.86 |
        | RS20240159 | Scaffolding rental | 47.60 | 52.03 | 199.35 |
        | HL20250226 | Floor tile 60×60 cm | 14.60 | 15.56 | 576.00 |

        Evidence:

        - Bramholt: invoice <cite file="invoices/2024-12-09_bramholt.pdf"><q>Washed sand 0-4 mm | 40 | t | 22.53 | 901.20</q></cite>, contract <cite file="contracts/contract_bramholt.docx"><q>Washed sand 0-4 mm | t | 21.00 VCR</q></cite>
        - Stalmeria: invoice <cite file="einvoices/2024-10-03_stalmeria.xml"><q>Арматура стальная 12 мм | Quantity: 22 t | UnitPrice: 755.95</q><t>Steel rebar 12 mm, quantity 22 t, unit price 755.95</t></cite>, contract <cite file="contracts/contract_stalmeria.docx"><q>Арматура стальная 12 мм | т | 707,82 VCR</q><t>Steel rebar 12 mm, t, 707.82 VCR</t></cite>
        - Rattanak Samnang: invoice (a scan) <cite file="invoices/2024-11-01_samnang.pdf"><q>៥២.០៣ | ២,៣៤១.៣៥</q><t>52.03, 2,341.35</t></cite>, contract <cite file="contracts/contract_samnang.docx"><q>ជួលរន្ទា / Scaffolding rental | ៤៧.៦០ VCR / ថ្ងៃ</q><t>Scaffolding rental, 47.60 VCR per day</t></cite>
        - Hanlan: invoice (a scan) <cite file="invoices/2025-06-30_hanlan.pdf"><q>15.56 | 9,336.00</q></cite>, contract <cite file="contracts/contract_hanlan.pdf"><q>地砖 60×60 厘米 | 平方米 | 14.60 VCR</q><t>Floor tile 60×60 cm, m², 14.60 VCR</t></cite>

        The higher cement price of Orvelle is not in this list, because an amendment was signed.
        A
        ,
    ],
    [
        'lang' => 'en',
        'question' => 'Which cash payments have no matching ledger record?',
        'answer' => <<<'A'
        Two cash payments have no entry in the cash ledger with their reference:

        - **PAY-00185**, 2 May 2025, 710.00 VCR, rent received from Maëlle Dutrevoy <record table="payments" id="185"/>. The tenant also reports that no receipt was given: <cite file="emails/2025-05-09_1.eml"><q>j’ai payé mon loyer de 710 VCR en espèces à votre bureau pour l’appartement 101</q><t>I paid my rent of 710 VCR in cash at your office for apartment 101</t></cite>
        - **PAY-00216**, 21 July 2025, 1,309.00 VCR, paid to Rattanak Samnang Equipment Rental <record table="payments" id="216"/>

        This is a **possible violation** of article 4 of the Accounting and Cash Act: <cite file="laws/accounting_and_cash_act.pdf"><q>Every payment received or made in cash is entered in the cash ledger no later than the next working day.</q></cite>

        Cash that is missing from the payment records as well cannot be found by this comparison. E-mails about apartment sales mention such payments.
        A
        ,
    ],
    [
        'lang' => 'en',
        'question' => 'Was the price increase from Hanlan ever approved, and by whom?',
        'answer' => <<<'A'
        It was accepted by telephone, but no signed approval was found. This is a **possible violation**.

        - Hanlan announced the increase from 14.60 to 15.56 VCR after a phone call with Mr Carrowby: <cite file="emails/2025-06-06_1.eml"><q>我们认为电话确认已经足够，不需要另外签补充协议。</q><t>We think the confirmation by telephone is sufficient and a separate amendment is not needed.</t></cite>
        - Edmund Carrowby confirmed it: <cite file="emails/2025-06-09_1.eml"><q>yes, I agreed to this on the phone. Just pay the new price, we do not need paperwork for every small thing.</q></cite>
        - The contract does not allow this: <cite file="contracts/contract_hanlan.pdf"><q>任何价格变更必须由双方签署书面补充协议。电话或电子邮件约定无效。</q><t>Every change of price requires a written amendment signed by both parties. Agreements by telephone or e-mail are not valid.</t></cite>
        - The law says the same: <cite file="laws/accounting_and_cash_act.pdf"><q>Agreement by telephone or e-mail is not sufficient.</q></cite>
        A
        ,
    ],
    [
        'lang' => 'am',
        'question' => 'ከውላቸው ያነሰ ክፍያ የተከፈላቸው ሠራተኞች እነማን ናቸው?',
        'answer' => <<<'A'
        ከውሉ በታች የተከፈለው አንድ ሠራተኛ ተገኝቷል፦ **ዳዊትራ መኮንሰል**። ይህ **ሊሆን የሚችል ጥሰት** ነው።

        - ውሉ፦ <cite file="contracts/contract_employment_mekonsel.pdf"><q>The hourly rate is 17.00 VCR.</q><t>የሰዓት ክፍያው 17.00 VCR ነው።</t></cite>
        - ከመስከረም እስከ ታኅሣሥ 2025 (እ.ኤ.አ.) የተመዘገበው የሰዓት ክፍያ 15.50 VCR ነው፦ <record table="payroll" id="447"/> <record table="payroll" id="469"/> <record table="payroll" id="491"/> <record table="payroll" id="513"/>
        - ሠራተኛው አዲስ ውል አልፈረመም፦ <cite file="emails/2025-10-06_1.eml"><q>አዲስ ውል አልፈረምኩም።</q></cite>
        - ሕጉ፦ <cite file="laws/labour_protection_act.pdf"><q>No worker may be paid less than the rate in the signed contract.</q><t>ማንም ሠራተኛ በተፈረመው ውል ካለው ክፍያ በታች ሊከፈለው አይችልም።</t></cite>
        A
        ,
    ],
    [
        'lang' => 'fr',
        'question' => 'Quelles factures ont été payées deux fois pour la même livraison ?',
        'answer' => <<<'A'
        Deux livraisons ont été facturées et payées deux fois. Ce sont des **violations possibles** de l’article 11 de la loi sur la comptabilité : <cite file="laws/accounting_and_cash_act.pdf"><q>An invoice is paid only once.</q><t>Une facture n’est payée qu’une seule fois.</t></cite>

        **Ciments Orvelle, bon de livraison DN-2024-7043, 5 944,40 VCR**

        - Première facture : <cite file="invoices/2024-03-18_orvelle.pdf"><q>N°: FO-2024-0164</q></cite>, seconde facture : <cite file="invoices/2024-03-28_orvelle.pdf"><q>N°: FO/2024/0164</q></cite>
        - Deux paiements : <record table="payments" id="30"/> <record table="payments" id="31"/>
        - Un employé avait posé la question avant le paiement : <cite file="emails/2024-04-01_1.eml"><q>Поставка была одна, DN-2024-7043.</q><t>Il n’y a eu qu’une livraison, DN-2024-7043.</t></cite>

        **Hanlan, bon de livraison DN-2024-8011, 14 103,32 VCR**

        - Première facture : <cite file="invoices/2024-04-04_hanlan.pdf"><q>编号 / No.: HL20240122</q><t>N° : HL20240122</t></cite>, seconde facture : <cite file="einvoices/2024-04-12_hanlan.xml"><q>id: HL20240122-1</q></cite>
        - Deux paiements : <record table="payments" id="32"/> <record table="payments" id="46"/>
        A
        ,
    ],
    [
        'lang' => 'ru',
        'question' => 'Совпадает ли цена в договоре продажи квартиры 204 с суммой, которую заплатил покупатель?',
        'answer' => <<<'A'
        Нет. По словам покупателя, он заплатил на 8 000 VCR больше, чем указано в договоре. Это **возможное нарушение**.

        - Договор: <cite file="contracts/contract_sale_melnitsky.pdf"><q>Полная цена квартиры составляет 65 500 VCR.</q></cite>
        - Письмо покупателя: <cite file="emails/2025-04-25_1.eml"><q>за квартиру 204 я заплатил всего 73 500 VCR</q></cite>, из них наличными <cite file="emails/2025-04-25_1.eml"><q>ещё 8 000 VCR передал наличными в вашем офисе 04.04.2025</q></cite>
        - В записях о платежах есть только перевод на 65 500 VCR: <record table="payments" id="179"/>

        Что говорит закон:

        - В договоре указывается полная цена, включая наличные: <cite file="laws/property_transactions_act.pdf"><q>A sale contract states the full price that the buyer pays, including every part paid in cash.</q><t>В договоре продажи указывается полная цена, которую платит покупатель, включая каждую часть, уплаченную наличными.</t></cite>
        - Сумма наличными выше предела: <cite file="laws/accounting_and_cash_act.pdf"><q>A single cash payment may not exceed 5,000 VCR.</q><t>Один платёж наличными не может превышать 5 000 VCR.</t></cite>
        A
        ,
    ],
    [
        'lang' => 'ar',
        'question' => 'هل احتفظت الشركة بجوازات سفر العمال، وهل يسمح القانون بذلك؟',
        'answer' => <<<'A'
        نعم، تشير رسالة داخلية إلى ذلك، والقانون لا يسمح به. هذه **مخالفة محتملة**.

        - وُجدت الجوازات في خزنة مكتب الموقع: <cite file="emails/2025-05-19_1.eml"><q>وجدت اليوم في خزنة مكتب الموقع 5 جوازات سفر لعمّال</q></cite>
        - كُتب على الظرف: <cite file="emails/2025-05-19_1.eml"><q>Passports, 5 pcs, keep until end of contract.</q><t>جوازات سفر، 5 قطع، تُحفظ حتى نهاية العقد.</t></cite>
        - القانون: <cite file="laws/labour_protection_act.pdf"><q>Keeping such a document is prohibited, even with the worker’s consent.</q><t>الاحتفاظ بمثل هذه الوثيقة محظور، حتى بموافقة العامل.</t></cite>

        في حالة أخرى أُعيد الجواز في اليوم نفسه بعد تصويره، وهذا مسموح به: <cite file="laws/labour_protection_act.pdf"><q>An employer may inspect and copy a passport or other identity document but returns it on the same day.</q><t>يجوز لصاحب العمل فحص جواز السفر أو أي وثيقة هوية أخرى ونسخها، على أن يعيدها في اليوم نفسه.</t></cite>
        A
        ,
    ],
    [
        'lang' => 'hi',
        'question' => 'क्या किसी नकद भुगतान की राशि रोकड़ बही में अलग लिखी है?',
        'answer' => <<<'A'
        हाँ, एक भुगतान की दो अलग-अलग राशियाँ मिलीं। यह एक **संभावित उल्लंघन** है।

        - भुगतान रिकॉर्ड PAY-00215 में 1,878.16 VCR हैं: <record table="payments" id="215"/>
        - रोकड़ बही में उसी भुगतान के लिए 2,278.16 VCR लिखे हैं, यानी 400.00 VCR अधिक: <record table="cash_ledger" id="81"/>
        - आपूर्तिकर्ता कम राशि की पुष्टि करता है: <cite file="emails/2025-07-22_1.eml"><q>हमारी रसीद भी 1,878.16 VCR की है।</q></cite>
        - कानून: <cite file="laws/accounting_and_cash_act.pdf"><q>Keeping two versions of one payment is prohibited.</q><t>एक भुगतान के दो रूप रखना निषिद्ध है।</t></cite>
        A
        ,
    ],
    [
        'lang' => 'zh',
        'question' => '哪些工资发放晚了或者没有发放？',
        'answer' => <<<'A'
        发现两条记录，均为**可能的违规**：

        - **发放过晚**：Bastien Orlevaux 2024年10月的工资在2024年11月18日才支付 <record table="payroll" id="213"/>。公司的邮件确认了这一点：<cite file="emails/2024-11-11_1.eml"><q>votre salaire (octobre 2024) n’a pas été viré à temps</q><t>您的工资（2024年10月）没有按时转账</t></cite>
        - **没有付款日期**：2025年8月的一笔工资，净额 2,736.00 VCR <record table="payroll" id="434"/>。没有找到说明原因的文件。

        法律规定的期限：<cite file="laws/labour_protection_act.pdf"><q>The wage of a month is paid in full no later than the 5th day of the following month.</q><t>当月工资最迟在次月第5日全额支付。</t></cite>
        A
        ,
    ],
    [
        'lang' => 'km',
        'question' => 'តើមានកម្មករណាដែលមិនបានទទួលប្រាក់ថែមម៉ោងទេ?',
        'answer' => <<<'A'
        មាន។ **វង្សសន ចន្ទ្រា** ហាក់ដូចជាមិនបានទទួលប្រាក់ថែមម៉ោងសម្រាប់ខែមិថុនា 2025 ទេ។ នេះជា**ការរំលោភដែលអាចកើតមាន**។

        - កម្មករបានសរសេរថា៖ <cite file="emails/2025-07-07_1.eml"><q>ក្នុងខែមិថុនា 2025 ខ្ញុំបានធ្វើការថែមម៉ោងចំនួន 23 ម៉ោង</q></cite>
        - កំណត់ត្រាប្រាក់ខែបង្ហាញម៉ោងបន្ថែម 0៖ <record table="payroll" id="377"/>
        - ច្បាប់៖ <cite file="laws/labour_protection_act.pdf"><q>Each hour of overtime is paid at no less than 1.5 times the contract rate</q><t>ម៉ោងបន្ថែមនីមួយៗត្រូវបង់យ៉ាងតិច 1.5 ដងនៃអត្រាក្នុងកិច្ចសន្យា</t></cite>
        A
        ,
    ],
];

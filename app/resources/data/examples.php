<?php

declare(strict_types=1);

/**
 * The example questions with answers prepared during development, not by an AI call.
 * They are shown when the AI system is off or its budget is used up. A test checks every quote and every record.
 */
return [
    [
        'lang' => 'en',
        'question' => 'Which invoices charge more than the contract price?',
        'answer' => <<<'A'
        18 invoices charge a higher unit price than the valid contract or price list. No signed amendment was found for any of them, so each is a **possible violation** of article 12 of the Accounting and Cash Act: <cite file="laws/accounting_and_cash_act.pdf"><q>A price above the contract or the valid price list is payable only after both parties have signed a written amendment.</q></cite>

        | Invoice | Product | Agreed | Invoiced | Too much, without VAT | Record |
        |---|---|---|---|---|---|
        | СМ-2024-0120 | Steel rebar 12 mm | 707.82 | 755.95 | 1,058.86 | <record table="invoice_lines" id="14"/> |
        | RS20240159 | Scaffolding rental | 47.60 | 52.03 | 199.35 | <record table="invoice_lines" id="33"/> |
        | BA-2024-0273 | Washed sand 0-4 mm | 21.00 | 22.53 | 61.20 | <record table="invoice_lines" id="4"/> |
        | HL20250226 | Floor tile 60×60 cm | 14.60 | 15.56 | 576.00 | <record table="invoice_lines" id="27"/> |
        | SL20240110 | Water pipe PP-R 25 mm | 6.05 | 6.42 | 129.50 | <record table="invoice_lines" id="1415"/> |
        | BE-2024-0305 | Corridor LED lamp 24 W | 24.42 | 27.06 | 343.20 | <record table="invoice_lines" id="1805"/> |
        | APH20240492 | Mobile crane with operator | 492.64 | 525.65 | 132.04 | <record table="invoice_lines" id="183"/> |
        | КР-2024-0519 | Mobile crane with operator | 536.99 | 608.41 | 285.68 | <record table="invoice_lines" id="798"/> |
        | PS20240334 | Wall paint white, 10 l bucket | 51.75 | 57.70 | 446.25 | <record table="invoice_lines" id="408"/> |
        | ГТ-2024-0408 | Water pipe PP-R 25 mm | 5.84 | 6.16 | 48.00 | <record table="invoice_lines" id="627"/> |
        | AK20240534 | Clay facing brick | 0.69 | 0.75 | 510.00 | <record table="invoice_lines" id="1624"/> |
        | TC-2025-0868 | Cleaning by the hour | 20.44 | 21.79 | 148.50 | <record table="invoice_lines" id="1905"/> |
        | TB-2025-0793 | Portable toilet, hire and service | 6.48 | 7.08 | 45.00 | <record table="invoice_lines" id="340"/> |
        | SV20250867 | Scaffolding rental | 46.77 | 51.03 | 170.40 | <record table="invoice_lines" id="1704"/> |
        | DL/20251035 | Laundry of work clothes, per item | 2.58 | 2.86 | 22.40 | <record table="invoice_lines" id="1319"/> |
        | EV-2025-0975 | Garden maintenance | 21.71 | 24.73 | 108.72 | <record table="invoice_lines" id="535"/> |
        | NH-2025-0735 | Corridor LED lamp 24 W | 17.63 | 18.95 | 171.60 | <record table="invoice_lines" id="870"/> |
        | MC-2025-0806 | Double-glazed window 120×140 cm | 186.70 | 198.84 | 242.80 | <record table="invoice_lines" id="470"/> |

        Evidence from the documents for the first four:

        - Bramholt: invoice <cite file="invoices/2024-12-09_bramholt.pdf"><q>Washed sand 0-4 mm | 40 | t | 22.53 | 901.20</q></cite>, contract <cite file="contracts/contract_bramholt.docx"><q>Washed sand 0-4 mm | t | 21.00 VCR</q></cite>
        - Stalmeria: invoice <cite file="einvoices/2024-10-03_stalmeria.xml"><q>Арматура стальная 12 мм | Quantity: 22 t | UnitPrice: 755.95</q><t>Steel rebar 12 mm, quantity 22 t, unit price 755.95</t></cite>, contract <cite file="contracts/contract_stalmeria.docx"><q>Арматура стальная 12 мм | т | 707,82 VCR</q><t>Steel rebar 12 mm, t, 707.82 VCR</t></cite>
        - Rattanak Samnang: invoice (a scan) <cite file="invoices/2024-11-01_samnang.pdf"><q>៥២.០៣ | ២,៣៤១.៣៥</q><t>52.03, 2,341.35</t></cite>, contract <cite file="contracts/contract_samnang.docx"><q>ជួលរន្ទា / Scaffolding rental | ៤៧.៦០ VCR / ថ្ងៃ</q><t>Scaffolding rental, 47.60 VCR per day</t></cite>
        - Hanlan: invoice (a scan) <cite file="invoices/2025-06-30_hanlan.pdf"><q>15.56 | 9,336.00</q></cite>, contract <cite file="contracts/contract_hanlan.pdf"><q>地砖 60×60 厘米 | 平方米 | 14.60 VCR</q><t>Floor tile 60×60 cm, m², 14.60 VCR</t></cite>

        Orvelle, Kelstrand, Orrinfield, Valtombe, Lesomirsk and Yunqiao also raised a price. They are not in this list, because an amendment was signed.
        A
        ,
    ],
    [
        'lang' => 'en',
        'question' => 'Which cash payments have no matching ledger record?',
        'answer' => <<<'A'
        Nine cash payments have no entry in the cash ledger with their reference:

        - **PAY-00185**, 2 May 2025, 710.00 VCR, rent received from Maëlle Dutrevoy <record table="payments" id="185"/>. The tenant also reports that no receipt was given: <cite file="emails/2025-05-09_1.eml"><q>j’ai payé mon loyer de 710 VCR en espèces à votre bureau pour l’appartement 101</q><t>I paid my rent of 710 VCR in cash at your office for apartment 101</t></cite>
        - **PAY-00216**, 21 July 2025, 1,309.00 VCR, paid to Rattanak Samnang Equipment Rental <record table="payments" id="216"/>
        - **PAY-00502**, 14 May 2024, 475.73 VCR, paid to Phkarathna Gardens <record table="payments" id="502"/>
        - **PAY-00607**, 18 June 2024, 3,465.00 VCR, paid to Zebenyaw Guards <record table="payments" id="607"/>
        - **PAY-00743**, 8 August 2024, 878.68 VCR, paid to Dunmarrow Safety Supplies <record table="payments" id="743"/>
        - **PAY-01248**, 3 February 2025, 660.00 VCR, rent received from Jasper Kettlewood <record table="payments" id="1248"/>
        - **PAY-01261**, 5 February 2025, 1,014.35 VCR, paid to Dajiang Machinery Rental Co. <record table="payments" id="1261"/>
        - **PAY-01741**, 28 July 2025, 4,070.00 VCR, paid to Eentvahini Suppliers <record table="payments" id="1741"/>
        - **PAY-01943**, 3 October 2025, 1,100.00 VCR, rent received from Artemy Polozhentsev <record table="payments" id="1943"/>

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
        ከውላቸው በታች የተከፈላቸው ሦስት ሠራተኞች ተገኝተዋል። ይህ **ሊሆን የሚችል ጥሰት** ነው።

        | ሠራተኛ | በውሉ | የተከፈለው | ወራት | መዝገብ |
        |---|---|---|---|---|
        | ዳዊትራ መኮንሰል | 17.00 VCR | 15.50 VCR | 09-12/2025 | <record table="payroll" id="447"/> |
        | Ratanavy Chhimsuor | 16.00 VCR | 15.00 VCR | 02-05/2025 | <record table="payroll" id="968"/> |
        | Maïwenne Trégastin | 20.00 VCR | 18.50 VCR | 08-11/2025 | <record table="payroll" id="1226"/> |

        ስለ ዳዊትራ መኮንሰል ማስረጃ፦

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
        Sept livraisons ont été facturées et payées deux fois. Ce sont des **violations possibles** de l’article 11 de la loi sur la comptabilité : <cite file="laws/accounting_and_cash_act.pdf"><q>An invoice is paid only once.</q><t>Une facture n’est payée qu’une seule fois.</t></cite>

        **Ciments Orvelle, bon de livraison DN-2024-7043, 5 944,40 VCR**

        - Première facture : <cite file="invoices/2024-03-18_orvelle.pdf"><q>N°: FO-2024-0164</q></cite>, seconde facture : <cite file="invoices/2024-03-28_orvelle.pdf"><q>N°: FO/2024/0164</q></cite>
        - Deux paiements : <record table="payments" id="30"/> <record table="payments" id="31"/>
        - Un employé avait posé la question avant le paiement : <cite file="emails/2024-04-01_1.eml"><q>Поставка была одна, DN-2024-7043.</q><t>Il n’y a eu qu’une livraison, DN-2024-7043.</t></cite>

        **Hanlan, bon de livraison DN-2024-8011, 14 103,32 VCR**

        - Première facture : <cite file="invoices/2024-04-04_hanlan.pdf"><q>编号 / No.: HL20240122</q><t>N° : HL20240122</t></cite>, seconde facture : <cite file="einvoices/2024-04-12_hanlan.xml"><q>id: HL20240122-1</q></cite>
        - Deux paiements : <record table="payments" id="32"/> <record table="payments" id="46"/>

        **Cinq autres cas**

        | Fournisseur | Factures | Montant VCR | Paiements |
        |---|---|---|---|
        | Yunqiao | YQ20240433, YQ20240433-1 | 5 629,91 | <record table="payments" id="790"/> <record table="payments" id="842"/> |
        | Luzarchet | IL/20240349, IL/20240349-1 | 5 473,38 | <record table="payments" id="1031"/> <record table="payments" id="1020"/> |
        | Kirpichedar | КД-2025-0702, КД/2025/0702 | 8 514,00 | <record table="payments" id="1238"/> <record table="payments" id="1292"/> |
        | Kelstrand | KT-2025-0656, KT/2025/0656 | 3 771,06 | <record table="payments" id="1545"/> <record table="payments" id="1569"/> |
        | Dingayta | DM-2025-0939, DM/2025/0939 | 5 958,04 | <record table="payments" id="1836"/> <record table="payments" id="1883"/> |
        A
        ,
    ],
    [
        'lang' => 'ru',
        'question' => 'Совпадает ли цена в договоре продажи квартиры 204 в Résidence Aubelle с суммой, которую заплатил покупатель?',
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
        हाँ, चार भुगतानों की दो अलग-अलग राशियाँ मिलीं। ये **संभावित उल्लंघन** हैं।

        | भुगतान | भुगतान रिकॉर्ड | रोकड़ बही | अंतर | रिकॉर्ड |
        |---|---|---|---|---|
        | PAY-00215 | 1,878.16 | 2,278.16 | 400.00 | <record table="payments" id="215"/> <record table="cash_ledger" id="81"/> |
        | PAY-00792 | 3,607.56 | 4,307.56 | 700.00 | <record table="payments" id="792"/> <record table="cash_ledger" id="277"/> |
        | PAY-01044 | 1,848.00 | 2,548.00 | 700.00 | <record table="payments" id="1044"/> <record table="cash_ledger" id="368"/> |
        | PAY-01504 | 2,021.91 | 2,621.91 | 600.00 | <record table="payments" id="1504"/> <record table="cash_ledger" id="541"/> |

        पहले भुगतान के बारे में:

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
        发现七条记录，均为**可能的违规**：

        | 工人 | 月份 | 支付日期 | 净额 VCR | 记录 |
        |---|---|---|---|---|
        | Bastien Orlevaux | 2024-10 | 2024-11-18 | 3,496.50 | <record table="payroll" id="213"/> |
        | Imogen Hartwhistle | 2024-12 | 2025-01-20 | 2,685.60 | <record table="payroll" id="925"/> |
        | Tejinder Mokhalia | 2025-01 | 2025-02-20 | 2,416.50 | <record table="payroll" id="935"/> |
        | 孟起越 | 2025-07 | 2025-08-20 | 3,326.40 | <record table="payroll" id="1183"/> |
        | Corwin Haddlesey | 2025-08 | 无 | 2,736.00 | <record table="payroll" id="434"/> |
        | Malyneth Tepvong | 2025-06 | 无 | 2,407.72 | <record table="payroll" id="1122"/> |
        | Prokhor Tikhobereg | 2025-09 | 无 | 2,081.47 | <record table="payroll" id="1254"/> |

        - **发放过晚**：公司的邮件确认 Bastien Orlevaux 的工资晚发：<cite file="emails/2024-11-11_1.eml"><q>votre salaire (octobre 2024) n’a pas été viré à temps</q><t>您的工资（2024年10月）没有按时转账</t></cite>
        - **没有付款日期**：没有找到说明原因的文件。

        法律规定的期限：<cite file="laws/labour_protection_act.pdf"><q>The wage of a month is paid in full no later than the 5th day of the following month.</q><t>当月工资最迟在次月第5日全额支付。</t></cite>
        A
        ,
    ],
    [
        'lang' => 'km',
        'question' => 'តើមានកម្មករណាដែលមិនបានទទួលប្រាក់ថែមម៉ោងទេ?',
        'answer' => <<<'A'
        មាន។ កម្មករបួននាក់ហាក់ដូចជាមិនបានទទួលប្រាក់ថែមម៉ោងទេ។ នេះជា**ការរំលោភដែលអាចកើតមាន**។

        | កម្មករ | ខែ | ម៉ោងបន្ថែម | កំណត់ត្រាប្រាក់ខែ |
        |---|---|---|---|
        | វង្សសន ចន្ទ្រា | 2025-06 | 23 | <record table="payroll" id="377"/> |
        | Marta Sinegorova | 2025-03 | 21 | <record table="payroll" id="1027"/> |
        | Meazina Tolerasa | 2025-05 | 17 | <record table="payroll" id="1091"/> |
        | Rufus Pendlecott | 2024-11 | 19 | <record table="payroll" id="888"/> |

        អំពី វង្សសន ចន្ទ្រា៖

        - កម្មករបានសរសេរថា៖ <cite file="emails/2025-07-07_1.eml"><q>ក្នុងខែមិថុនា 2025 ខ្ញុំបានធ្វើការថែមម៉ោងចំនួន 23 ម៉ោង</q></cite>
        - កំណត់ត្រាប្រាក់ខែបង្ហាញម៉ោងបន្ថែម 0៖ <record table="payroll" id="377"/>
        - ច្បាប់៖ <cite file="laws/labour_protection_act.pdf"><q>Each hour of overtime is paid at no less than 1.5 times the contract rate</q><t>ម៉ោងបន្ថែមនីមួយៗត្រូវបង់យ៉ាងតិច 1.5 ដងនៃអត្រាក្នុងកិច្ចសន្យា</t></cite>
        A
        ,
    ],
];

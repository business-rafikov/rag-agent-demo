<?php

declare(strict_types=1);

/**
 * The order of the languages. Each one is described in its own file in the folder languages/, which Laravel adds here.
 * The first language is used when a text gives no hint. How to add a language: claude/i18n/languages.md.
 *
 * Settings of a language:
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
 * can_read_numbers  false if the English OCR model turns the digits of the script into wrong ones
 * letter_weight  letters of the Latin script that one letter of this script is worth
 * has_wide_letters  true if letters inside a word can stand far apart in a PDF file
 * name_letters   length from which a name is recognised in a text; 6 if nothing is set
 * piece, piece_length  for SpacelessPieces: what counts as one letter, and how many form a search piece
 */
return array_fill_keys(['en', 'fr', 'ar', 'hi', 'ru', 'zh', 'km', 'am'], []);

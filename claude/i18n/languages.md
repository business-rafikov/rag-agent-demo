# Adding a language

Each language has its own file in `app/config/languages/`. `app/config/languages.php` contains their order and explains every setting. The AI model is told to ignore all languages that are not in this list, so a new entry also allows the language there. `messages` also contains the question behind the button "Record as finding" (`record`).

1. Add the code to the list in `languages.php` and create the file, for example `languages/th.php`: name, script, direction, OCR model, currency in words, class for keyword search and the three fixed messages ("not found", "refused", "unrelated").
2. Choose the class for keyword search (`keywords`):
   - `SpacedWords`: words are separated by spaces. This fits most languages. Set `stemmer` if Snowball knows the language.
   - `SpacelessPieces`: no spaces between words, as in Chinese, Khmer or Thai.
   - A class of its own, as for Amharic, if no library exists. Write it in `app/app/Languages/Custom/`, let it extend `KeywordSearch`, name it in the file, and add its columns to the table `search_text` in a migration.
3. In the same file, add the words for the warning about text for AI systems (`text_for_ai`). Add the words used on forms (`forms`). Without them the documents can be searched, but numbers and totals are not read.
4. Install the OCR model: add `tesseract-ocr-…` to `docker/app/Dockerfile`.
5. Add the font to `app/frontend/src/main.js` and `style.css`, if Noto Sans does not contain the script.
6. Increase `version` in `app/config/import.php`, so that all documents are read again.

The dataset generator is a separate program with its own list: `generator/data/languages.php`.

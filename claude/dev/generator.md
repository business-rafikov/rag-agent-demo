# Dataset generator

Development only. Build the image once, then create the files. This replaces `dataset/` and the generated files in `evaluation/`.

```bash
docker build -t rag-generator docker/generator
```

```bash
docker run --rm -v "$PWD:/project" -w /project/generator rag-generator sh -c "composer install && php bin/generate.php /project"
```

- Takes about 10 minutes. The optional second argument is the size: `full` (default, 3,063 files) or `sample` (103 files).
- The full dataset contains the sample unchanged. Its records come first in the database, so they keep their IDs, and answers about them stay valid. Code and texts of the rest are in `generator/src/Full/` and `generator/data/full/`.
- The same seed gives the same files, byte for byte, with the same image. The seed is an optional third argument.
- Order: clean history, planted errors, cash ledger, documents, answer key. Numbers, dates and errors come from code; the texts are in `generator/data/` with placeholders.
- Behind a proxy with its own certificate, add `--network=host`, the `HTTPS_PROXY` build argument and `--secret id=proxy_ca,src=<file>`.

## Check

`generator/tests/verify.php` loads the database into an empty MariaDB server and searches for violations with SQL that knows only the fictional laws. It must find exactly the planted ones. It also checks files, languages and the answer key.

```bash
php generator/tests/verify.php . "mysql:host=127.0.0.1;port=3306;charset=utf8mb4" root
```

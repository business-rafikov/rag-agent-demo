# Dataset generator

Development only. Build the image once, then create the files. This replaces `dataset/` and the generated files in `evaluation/`.

```bash
docker build -t rag-generator docker/generator
```

```bash
docker run --rm -v "$PWD:/project" -w /project/generator rag-generator sh -c "composer install && php bin/generate.php /project"
```

- The same seed gives the same files, byte for byte, with the same image. The seed is an optional second argument of `generate.php`.
- Order: clean history, planted errors, cash ledger, documents, answer key. Numbers, dates and errors come from code; the texts are in `generator/data/` with placeholders.
- Behind a proxy with its own certificate, add `--network=host`, the `HTTPS_PROXY` build argument and `--secret id=proxy_ca,src=<file>`.

## Check

`generator/tests/verify.php` loads the database into an empty MariaDB server and searches for violations with SQL that knows only the fictional laws. It must find exactly the planted ones. It also checks files, languages and the answer key.

```bash
php generator/tests/verify.php . "mysql:host=127.0.0.1;port=3306;charset=utf8mb4" root
```

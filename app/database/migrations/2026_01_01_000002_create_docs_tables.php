<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'CREATE TABLE docs.documents (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                path VARCHAR(300) NOT NULL UNIQUE,
                hash CHAR(64) NOT NULL,
                reader_version SMALLINT UNSIGNED NOT NULL,
                status ENUM("ready","failed") NOT NULL,
                error TEXT,
                type VARCHAR(20) NOT NULL,
                format VARCHAR(10) NOT NULL,
                title VARCHAR(300),
                doc_number VARCHAR(60),
                doc_date DATE,
                valid_from DATE,
                valid_to DATE,
                version VARCHAR(20),
                is_draft TINYINT(1) NOT NULL DEFAULT 0,
                languages VARCHAR(60) NOT NULL DEFAULT "",
                supplier_id INT UNSIGNED,
                property_id INT UNSIGNED,
                employee_id INT UNSIGNED,
                pages SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                ocr_confidence DECIMAL(4,1),
                imported_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY (type, doc_date), KEY (supplier_id), KEY (property_id), KEY (employee_id), KEY (doc_number)
            )',
            'CREATE TABLE docs.pages (
                document_id INT UNSIGNED NOT NULL,
                number SMALLINT UNSIGNED NOT NULL,
                text MEDIUMTEXT NOT NULL,
                width DECIMAL(8,2), height DECIMAL(8,2),
                words MEDIUMTEXT COMMENT "JSON: [start, length, left, top, right, bottom] for each word",
                PRIMARY KEY (document_id, number),
                FOREIGN KEY (document_id) REFERENCES docs.documents (id) ON DELETE CASCADE
            )',
            'CREATE TABLE docs.chunks (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                document_id INT UNSIGNED NOT NULL,
                page SMALLINT UNSIGNED NOT NULL,
                position SMALLINT UNSIGNED NOT NULL,
                kind ENUM("clause","table","email","text") NOT NULL,
                text MEDIUMTEXT NOT NULL,
                start_char INT UNSIGNED NOT NULL,
                content_hash CHAR(64) NOT NULL,
                UNIQUE (document_id, position),
                FOREIGN KEY (document_id) REFERENCES docs.documents (id) ON DELETE CASCADE
            )',
            'CREATE TABLE docs.search_text (
                chunk_id INT UNSIGNED PRIMARY KEY,
                body MEDIUMTEXT NOT NULL,
                amharic_exact MEDIUMTEXT,
                amharic_loose MEDIUMTEXT,
                rules_version SMALLINT UNSIGNED NOT NULL,
                FULLTEXT ft_body (body), FULLTEXT ft_exact (amharic_exact), FULLTEXT ft_loose (amharic_loose),
                FOREIGN KEY (chunk_id) REFERENCES docs.chunks (id) ON DELETE CASCADE
            )',
            "CREATE TABLE docs.search_asian_spaceless (
                chunk_id INT UNSIGNED PRIMARY KEY,
                body MEDIUMTEXT NOT NULL,
                FULLTEXT ft_body (body) COMMENT 'tokenizer \"TokenBigramSplitSymbolAlphaDigit\"'
            ) ENGINE=Mroonga DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            // No foreign key: rows deleted through one stay in the vector index of MariaDB 12.3, and searches then find nothing.
            'CREATE TABLE docs.embeddings_bge_m3 (
                chunk_id INT UNSIGNED PRIMARY KEY,
                content_hash CHAR(64) NOT NULL,
                embedding VECTOR(1024) NOT NULL,
                VECTOR INDEX (embedding) DISTANCE=cosine
            )',
            'CREATE TABLE docs.doc_parties (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                document_id INT UNSIGNED NOT NULL,
                page SMALLINT UNSIGNED NOT NULL,
                role VARCHAR(20) NOT NULL,
                name VARCHAR(200) NOT NULL,
                tax_number VARCHAR(40),
                method ENUM("code","ocr") NOT NULL,
                uncertain TINYINT(1) NOT NULL,
                FOREIGN KEY (document_id) REFERENCES docs.documents (id) ON DELETE CASCADE
            )',
            'CREATE TABLE docs.doc_lines (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                document_id INT UNSIGNED NOT NULL,
                page SMALLINT UNSIGNED NOT NULL,
                position SMALLINT UNSIGNED NOT NULL,
                description VARCHAR(300) NOT NULL,
                product_id INT UNSIGNED,
                unit VARCHAR(40),
                quantity_ordered DECIMAL(14,3),
                quantity DECIMAL(14,3),
                unit_price DECIMAL(14,4),
                amount DECIMAL(14,2),
                method ENUM("code","ocr") NOT NULL,
                uncertain TINYINT(1) NOT NULL,
                KEY (product_id),
                FOREIGN KEY (document_id) REFERENCES docs.documents (id) ON DELETE CASCADE
            )',
            'CREATE TABLE docs.doc_totals (
                document_id INT UNSIGNED PRIMARY KEY,
                page SMALLINT UNSIGNED NOT NULL,
                order_number VARCHAR(60),
                delivery_note_number VARCHAR(60),
                service_from DATE,
                service_to DATE,
                subtotal DECIMAL(14,2),
                vat DECIMAL(14,2),
                total DECIMAL(14,2),
                method ENUM("code","ocr") NOT NULL,
                uncertain TINYINT(1) NOT NULL,
                FOREIGN KEY (document_id) REFERENCES docs.documents (id) ON DELETE CASCADE
            )',
            'CREATE TABLE docs.import_state (name VARCHAR(60) PRIMARY KEY, value VARCHAR(200) NOT NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)',
        ] as $sql) {
            DB::unprepared($sql);
        }
    }
};

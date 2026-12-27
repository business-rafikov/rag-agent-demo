<?php

declare(strict_types=1);

use App\Enums\DocumentStatus;
use App\Enums\PassageKind;
use App\Enums\ReadMethod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('docs.documents', function (Blueprint $t): void {
            $t->increments('id');
            $t->string('path', 300)->unique();
            $t->char('hash', 64);
            $t->unsignedSmallInteger('reader_version');
            $t->enum('status', DocumentStatus::getValues());
            $t->text('error')->nullable();
            $t->string('type', 20);
            $t->string('format', 10);
            $t->string('title', 300)->nullable();
            $t->string('doc_number', 60)->nullable()->index();
            $t->date('doc_date')->nullable();
            $t->date('valid_from')->nullable();
            $t->date('valid_to')->nullable();
            $t->string('version', 20)->nullable();
            $t->boolean('is_draft')->default(false);
            $t->string('languages', 60)->default('');
            $t->unsignedInteger('supplier_id')->nullable()->index();
            $t->unsignedInteger('property_id')->nullable()->index();
            $t->unsignedInteger('employee_id')->nullable()->index();
            $t->unsignedSmallInteger('pages')->default(0);
            $t->decimal('ocr_confidence', 4, 1)->nullable();
            $t->timestamp('imported_at')->useCurrent();
            $t->index(['type', 'doc_date']);
        });
        Schema::create('docs.pages', function (Blueprint $t): void {
            $this->addDocumentColumn($t);
            $t->unsignedSmallInteger('number');
            $t->mediumText('text');
            $t->decimal('width', 8, 2)->nullable();
            $t->decimal('height', 8, 2)->nullable();
            $t->mediumText('words')
                ->nullable()
                ->comment('JSON: [start, length, left, top, right, bottom] for each word');
            $t->primary(['document_id', 'number']);
        });
        Schema::create('docs.chunks', function (Blueprint $t): void {
            $t->increments('id');
            $this->addDocumentColumn($t);
            $t->unsignedSmallInteger('page');
            $t->unsignedSmallInteger('position');
            $t->enum('kind', PassageKind::getValues());
            $t->mediumText('text');
            $t->unsignedInteger('start_char');
            $t->char('content_hash', 64);
            $t->unique(['document_id', 'position']);
        });

        Schema::create('docs.search_text', function (Blueprint $t): void {
            $t->unsignedInteger('chunk_id')->primary();
            $t->mediumText('body')->fulltext();
            // Columns of the languages in app/Languages/Custom
            $t->mediumText('amharic_exact')->nullable()->fulltext();
            $t->mediumText('amharic_loose')->nullable()->fulltext();
            $t->unsignedSmallInteger('rules_version');
            $t->foreign('chunk_id')->references('id')->on('docs.chunks')->cascadeOnDelete();
        });
        Schema::create('docs.search_asian_spaceless', function (Blueprint $t): void {
            $t->engine('Mroonga');
            $t->charset('utf8mb4');
            $t->collation('utf8mb4_general_ci');
            $t->unsignedInteger('chunk_id')->primary();
            $t->mediumText('body');
        });
        // Laravel has no method to choose the tokenizer of Mroonga, which decides how text is cut into search words.
        DB::statement(
            'ALTER TABLE docs.search_asian_spaceless ADD FULLTEXT ft_body (body) COMMENT \'tokenizer "TokenBigramSplitSymbolAlphaDigit"\'',
        );
        // No vector index: it missed right passages among many similar ones; comparing all takes 17 ms (claude/decisions/001-database.md).
        Schema::create('docs.embeddings_bge_m3', function (Blueprint $t): void {
            $t->unsignedInteger('chunk_id')->primary();
            $t->char('content_hash', 64);
            $t->vector('embedding', 1024);
        });

        Schema::create('docs.doc_parties', function (Blueprint $t): void {
            $t->increments('id');
            $this->addDocumentColumn($t);
            $t->unsignedSmallInteger('page');
            $t->string('role', 20);
            $t->string('name', 200);
            $t->string('tax_number', 40)->nullable();
            $this->addReadingColumns($t);
        });
        Schema::create('docs.doc_lines', function (Blueprint $t): void {
            $t->increments('id');
            $this->addDocumentColumn($t);
            $t->unsignedSmallInteger('page');
            $t->unsignedSmallInteger('position');
            $t->string('description', 300);
            $t->unsignedInteger('product_id')->nullable()->index();
            $t->string('unit', 40)->nullable();
            $t->decimal('quantity_ordered', 14, 3)->nullable();
            $t->decimal('quantity', 14, 3)->nullable();
            $t->decimal('unit_price', 14, 4)->nullable();
            $t->decimal('amount', 14, 2)->nullable();
            $this->addReadingColumns($t);
        });
        Schema::create('docs.doc_totals', function (Blueprint $t): void {
            $this->addDocumentColumn($t)->primary();
            $t->unsignedSmallInteger('page');
            $t->string('order_number', 60)->nullable();
            $t->string('delivery_note_number', 60)->nullable();
            $t->date('service_from')->nullable();
            $t->date('service_to')->nullable();
            $t->decimal('subtotal', 14, 2)->nullable();
            $t->decimal('vat', 14, 2)->nullable();
            $t->decimal('total', 14, 2)->nullable();
            $this->addReadingColumns($t);
        });

        Schema::create('docs.import_state', function (Blueprint $t): void {
            $t->string('name', 60)->primary();
            $t->string('value', 200);
            $t->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    /** The document to which a row belongs. The row is deleted together with it. */
    private function addDocumentColumn(Blueprint $t): ColumnDefinition
    {
        $t->foreign('document_id')->references('id')->on('docs.documents')->cascadeOnDelete();

        return $t->unsignedInteger('document_id');
    }

    /** How a value was read, and whether the reading is doubtful. */
    private function addReadingColumns(Blueprint $t): void
    {
        $t->enum('method', ReadMethod::getValues());
        $t->boolean('uncertain');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** Filled by the next import: Index::refreshRules. */
    public function up(): void
    {
        Schema::table('docs.search_text', function (Blueprint $t): void {
            $t->mediumText('russian_stems')->nullable()->after('amharic_loose')->fulltext();
        });
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** The views of the agent are made again at every start: demo:prepare. */
    public function up(): void
    {
        Schema::table('messages', fn(Blueprint $t) => $t->renameColumn('simulated', 'is_simulated'));
        foreach (['doc_parties', 'doc_lines', 'doc_totals'] as $table) {
            Schema::table("docs.$table", fn(Blueprint $t) => $t->renameColumn('uncertain', 'is_uncertain'));
        }
    }
};

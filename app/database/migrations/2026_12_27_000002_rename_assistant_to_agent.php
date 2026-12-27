<?php

declare(strict_types=1);

use App\Enums\MessageRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** The old value stays allowed until all messages are changed. */
    public function up(): void
    {
        $this->allowRoles([...MessageRole::getValues(), 'assistant']);
        DB::table('messages')->where('role', 'assistant')->update(['role' => MessageRole::Agent]);
        $this->allowRoles(MessageRole::getValues());
    }

    private function allowRoles(array $roles): void
    {
        Schema::table('messages', fn(Blueprint $t) => $t->enum('role', $roles)->change());
    }
};

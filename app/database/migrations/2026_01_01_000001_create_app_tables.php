<?php

declare(strict_types=1);

use App\Enums\AnswerStatus;
use App\Enums\ExportStatus;
use App\Enums\FindingStatus;
use App\Enums\MessageRole;
use App\Enums\ReservationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t): void {
            $t->id();
            $t->string('name', 60)->unique();
            $t->string('password');
            $t->boolean('is_admin')->default(false);
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('sessions', function (Blueprint $t): void {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
        Schema::create('cache', function (Blueprint $t): void {
            $t->string('key')->primary();
            $t->mediumText('value');
            $t->integer('expiration')->index();
        });
        Schema::create('cache_locks', function (Blueprint $t): void {
            $t->string('key')->primary();
            $t->string('owner');
            $t->integer('expiration')->index();
        });
        Schema::create('jobs', function (Blueprint $t): void {
            $t->id();
            $t->string('queue')->index();
            $t->longText('payload');
            $t->unsignedTinyInteger('attempts');
            $t->unsignedInteger('reserved_at')->nullable();
            $t->unsignedInteger('available_at');
            $t->unsignedInteger('created_at');
        });

        Schema::create('conversations', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title', 200);
            $t->timestamps();
        });
        Schema::create('messages', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->enum('role', MessageRole::getValues());
            $t->mediumText('content');
            $t->string('lang', 5)->nullable();
            $t->json('filters')->nullable();
            $t->string('status', 20)->default(AnswerStatus::Complete);
            $t->boolean('simulated')->default(false);
            $t->timestamps();
        });
        Schema::create('citations', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('message_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('number');
            $t->unsignedBigInteger('chunk_id')->nullable();
            $t->unsignedBigInteger('document_id')->nullable();
            // The path stays the same after a new installation, the numbers do not.
            $t->string('document_path', 300)->nullable();
            $t->text('quote')->nullable();
            $t->text('translation')->nullable();
            $t->string('record_table', 40)->nullable();
            $t->unsignedInteger('record_id')->nullable();
        });
        Schema::create('agent_runs', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('conversation_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('message_id')->nullable()->constrained()->nullOnDelete();
            $t->text('question');
            $t->string('provider', 40);
            $t->string('model', 120);
            $t->string('status', 20)->default(AnswerStatus::Running);
            $t->unsignedInteger('input_tokens')->default(0);
            $t->unsignedInteger('output_tokens')->default(0);
            $t->decimal('cost', 12, 6)->default(0);
            $t->unsignedInteger('milliseconds')->default(0);
            $t->unsignedSmallInteger('citations_rejected')->default(0);
            $t->text('error')->nullable();
            $t->timestamps();
            $t->index('created_at');
        });
        Schema::create('agent_steps', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('agent_run_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('number');
            // App\Enums\StepKind
            $t->string('kind', 40);
            $t->json('input')->nullable();
            $t->text('summary')->nullable();
            $t->json('documents')->nullable();
            $t->unsignedInteger('input_tokens')->nullable();
            $t->unsignedInteger('output_tokens')->nullable();
            $t->decimal('cost', 12, 6)->nullable();
            $t->unsignedInteger('milliseconds')->default(0);
            $t->text('error')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('budget_periods', function (Blueprint $t): void {
            // "2026-01-15" for a day, "2026-01" for a month
            $t->string('period', 10)->primary();
            $t->decimal('spent', 12, 6)->default(0);
            $t->decimal('reserved', 12, 6)->default(0);
        });
        Schema::create('budget_reservations', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('agent_run_id')->constrained()->cascadeOnDelete();
            $t->string('day', 10);
            $t->string('month', 7);
            $t->decimal('amount', 12, 6);
            $t->decimal('actual', 12, 6)->nullable();
            $t->string('status', 10)->default(ReservationStatus::Open);
            $t->timestamps();
        });
        Schema::create('usage_counters', function (Blueprint $t): void {
            // for example "user:5:2026-01-15T10:32"
            $t->string('counter', 100)->primary();
            $t->unsignedInteger('requests')->default(0);
            $t->timestamp('expires_at')->index();
        });

        Schema::create('findings', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('agent_run_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('message_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title', 300);
            $t->string('type', 60);
            $t->text('explanation');
            $t->string('law', 200)->nullable();
            $t->decimal('amount', 14, 2)->nullable();
            $t->enum('status', FindingStatus::getValues())->default(FindingStatus::Proposed);
            $t->text('comment')->nullable();
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
        });
        Schema::create('finding_evidence', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('finding_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('chunk_id')->nullable();
            $t->unsignedBigInteger('document_id')->nullable();
            $t->string('document_path', 300)->nullable();
            $t->text('quote')->nullable();
            $t->string('record_table', 40)->nullable();
            $t->unsignedInteger('record_id')->nullable();
        });
        Schema::create('exports', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('status', 10)->default(ExportStatus::Waiting);
            $t->string('file', 200)->nullable();
            $t->timestamps();
        });
    }
};

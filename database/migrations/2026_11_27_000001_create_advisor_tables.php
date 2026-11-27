<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The package advisor (/advisor): a user's saved chats, the messages they sent
 * (the daily and per-chat limits count these), and the model spend ledger the
 * monthly cap reads.
 *
 * The conversation itself lives in fancy-chat-php's thread log and Prism
 * Harness's thread tables; these rows only say who owns which thread and what
 * it cost.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advisor_chats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('thread_id', 64)->unique();
            $table->string('title', 120)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'updated_at']);
        });

        Schema::create('advisor_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('advisor_chat_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('advisor_spend', function (Blueprint $table) {
            $table->id();
            $table->string('call_id', 64)->unique();
            $table->string('month', 7)->index();
            $table->string('provider', 40);
            $table->string('model', 80);
            $table->decimal('reserved_usd', 12, 6);
            $table->decimal('charged_usd', 12, 6)->nullable();
            $table->string('outcome', 20)->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advisor_spend');
        Schema::dropIfExists('advisor_messages');
        Schema::dropIfExists('advisor_chats');
    }
};

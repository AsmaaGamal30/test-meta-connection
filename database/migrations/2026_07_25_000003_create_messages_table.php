<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_page_id')->constrained()->cascadeOnDelete();
            $table->string('platform');
            $table->string('mid')->unique()->comment('Meta message id');
            $table->string('sender_id');
            $table->string('sender_name')->nullable();
            $table->string('receiver_id');
            $table->string('receiver_name')->nullable();
            $table->string('type')->default('text');
            $table->text('body')->nullable();
            $table->string('reaction')->nullable()->comment('Emoji/reaction key, null if none');
            $table->boolean('is_read')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};

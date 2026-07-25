<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->string('mid')->nullable()->change();

            $table->string('status')->default('sent')->after('type');
            $table->string('template_type')->nullable()->after('body')
                ->comment('generic, button, media, receipt, product, customer_feedback');
            $table->json('payload')->nullable()->after('template_type')
                ->comment('The exact Meta message payload, kept so the thread can render it');
            $table->text('error_message')->nullable()->after('payload');

            $table->index(['conversation_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex(['conversation_id', 'status']);
            $table->dropColumn(['status', 'template_type', 'payload', 'error_message']);
        });
    }
};

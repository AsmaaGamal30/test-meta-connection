<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('social_pages', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();

            $table->dropUnique(['platform', 'page_id']);
            $table->unique(['user_id', 'platform', 'page_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('social_pages', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'platform', 'page_id']);
            $table->unique(['platform', 'page_id']);

            $table->dropConstrainedForeignId('user_id');
        });
    }
};

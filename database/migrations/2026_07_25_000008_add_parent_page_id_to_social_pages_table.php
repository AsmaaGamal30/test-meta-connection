<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_pages', function (Blueprint $table) {
            // Instagram accounts connected through Facebook Login are managed
            // by a Facebook Page, and Meta's Send API is addressed by that
            // Page rather than by the Instagram account itself.
            $table->string('parent_page_id')->nullable()->after('page_id')
                ->comment('For Instagram: the Facebook Page the account is managed through');
        });
    }

    public function down(): void
    {
        Schema::table('social_pages', function (Blueprint $table) {
            $table->dropColumn('parent_page_id');
        });
    }
};

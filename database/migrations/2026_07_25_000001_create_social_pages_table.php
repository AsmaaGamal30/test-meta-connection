<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('social_pages', function (Blueprint $table) {
            $table->id();
            $table->string('platform');
            $table->string('page_id')->comment('Meta Page ID or IG Business Account ID');
            $table->string('name')->nullable();
            $table->text('access_token');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['platform', 'page_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_pages');
    }
};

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
        Schema::table('seo_pages', function (Blueprint $table) {
            $table->unsignedTinyInteger('seo_score')
                ->nullable()
                ->after('priority')
                ->comment('Score da análise de SEO (0-100)');

            $table->json('seo_analysis')
                ->nullable()
                ->after('seo_score')
                ->comment('Resultado da análise de SEO');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seo_pages', function (Blueprint $table) {
            $table->dropColumn(['seo_score', 'seo_analysis']);
        });
    }
};

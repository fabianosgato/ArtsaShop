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
        // Redirecionamentos de URLs
        Schema::create('seo_redirects', function (Blueprint $table) {
            $table->comment('Redirecionamentos de URLs do site');
            $table->increments('redirect_id');
            $table->string('from_path')->unique('UNQ_SEO_REDIRECT_FROM')->comment('Caminho de origem');
            $table->string('to_path')->comment('Caminho de destino');
            $table->smallInteger('status_code')->default(301)->comment('301 (permanente) ou 302 (temporário)');
            $table->boolean('is_active')->default(true)->index('idx_redirect_active');
            $table->timestamps();
        });

        // URLs não encontradas (404)
        Schema::create('seo_404_log', function (Blueprint $table) {
            $table->comment('Registro de URLs não encontradas no site');
            $table->increments('log_id');
            $table->string('path')->unique('UNQ_SEO_404_PATH');
            $table->unsignedInteger('hits')->default(1)->comment('Quantidade de acessos');
            $table->timestamp('last_seen_at')->nullable()->useCurrent()->useCurrentOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seo_404_log');
        Schema::dropIfExists('seo_redirects');
    }
};

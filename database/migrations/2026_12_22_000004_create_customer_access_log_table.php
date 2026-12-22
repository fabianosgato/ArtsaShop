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
        // Trilha de auditoria de acesso a dados pessoais (LGPD)
        Schema::create('customer_access_log', function (Blueprint $table) {
            $table->comment('Auditoria de acesso aos dados de clientes');
            $table->integer('log_id', true);
            $table->integer('user_id')->index('idx_access_log_user')->comment('Usuário do admin');
            $table->integer('customer_id')->index('idx_access_log_customer')->comment('Cliente acessado');
            $table->string('action', 50)->comment('Ação: view, export, anonymize');
            $table->string('ip', 45)->nullable()->comment('IP de origem');
            $table->timestamp('created_at')->nullable()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_access_log');
    }
};

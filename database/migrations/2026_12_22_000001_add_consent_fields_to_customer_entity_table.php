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
        Schema::table('customer_entity', function (Blueprint $table) {
            $table->timestamp('terms_accepted_at')
                ->nullable()
                ->after('customer_passwd')
                ->comment('Aceite dos Termos de Uso (LGPD)');

            $table->timestamp('privacy_accepted_at')
                ->nullable()
                ->after('terms_accepted_at')
                ->comment('Aceite da Política de Privacidade (LGPD)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customer_entity', function (Blueprint $table) {
            $table->dropColumn(['terms_accepted_at', 'privacy_accepted_at']);
        });
    }
};

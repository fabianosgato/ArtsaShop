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
            $table->unique('customer_email', 'UNQ_CUSTOMER_ENTITY_EMAIL');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customer_entity', function (Blueprint $table) {
            $table->dropUnique('UNQ_CUSTOMER_ENTITY_EMAIL');
        });
    }
};

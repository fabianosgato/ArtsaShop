<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sales_discount_rule_target', function (Blueprint $table) {
            $table->comment('Alvos das regras de desconto (categoria, grupo de atributos)');
            $table->integer('target_id', true);
            $table->integer('rule_id')->index('idx_rule_target_rule')->comment('ID da regra de desconto');
            $table->enum('target_type', ['category', 'attribute_set'])->comment('Tipo do alvo da regra');
            $table->integer('entity_id')->comment('ID da categoria ou do grupo de atributos');
            $table->boolean('include_children')->default(true)->comment('Aplica também nas subcategorias');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->nullable()->useCurrent();

            $table->unique(['rule_id', 'target_type', 'entity_id'], 'uniq_rule_target');
            $table->index(['target_type', 'entity_id'], 'idx_target_entity');
            $table->foreign(['rule_id'], 'FK_RULE_TARGET_RULE')
                ->references(['rule_id'])
                ->on('sales_discount_rule')
                ->onUpdate('cascade')
                ->onDelete('cascade');
        });

        // Adiciona o tipo "catalog" (regras automáticas de catálogo) ao enum
        DB::statement("ALTER TABLE sales_discount_rule MODIFY rule_type ENUM('coupon','payment','catalog') NOT NULL DEFAULT 'coupon' COMMENT 'Tipo de desconto a ser aplicado'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Volta as regras de catálogo para cupom antes de remover o valor do enum
        DB::table('sales_discount_rule')
            ->where('rule_type', 'catalog')
            ->update(['rule_type' => 'coupon']);

        DB::statement("ALTER TABLE sales_discount_rule MODIFY rule_type ENUM('coupon','payment') NOT NULL DEFAULT 'coupon' COMMENT 'Tipo de desconto a ser aplicado'");

        Schema::dropIfExists('sales_discount_rule_target');
    }
};

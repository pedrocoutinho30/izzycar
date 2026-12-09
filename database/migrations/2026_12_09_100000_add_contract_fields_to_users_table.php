<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dados do perfil que o contrato de angariação e parceria comercial usa.
 * NIF/NIPC, morada, IBAN, telefone e comissão reutilizam colunas existentes.
 * Sem ENUMs: os valores fechados vivem em app/Enums e em config/angariadores.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('entity_type', 20)->default('singular');
            $table->string('collaboration_type', 20)->default('angariador');
            $table->string('legal_name')->nullable();
            $table->string('trade_name')->nullable();
            $table->string('legal_representative')->nullable();
            $table->string('website')->nullable();
            // Null = ainda não configurado; o contrato não assume IVA incluído nem excluído.
            $table->string('commission_vat_treatment', 20)->nullable();
            $table->unsignedSmallInteger('commission_payment_hours')->default(48);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'entity_type', 'collaboration_type', 'legal_name', 'trade_name',
                'legal_representative', 'website', 'commission_vat_treatment', 'commission_payment_hours',
            ]);
        });
    }
};

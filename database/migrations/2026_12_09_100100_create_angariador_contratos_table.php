<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Histórico dos contratos de angariação/parceria gerados: o PDF emitido, a versão
 * do template e as condições comerciais (snapshot) no momento da geração.
 * Gerar não é assinar: assinado_em só se preenche quando o contrato assinado é carregado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('angariador_contratos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users', 'id', 'ang_contratos_user_fk')->cascadeOnDelete();
            $table->string('template_versao', 20);
            $table->json('condicoes');
            $table->string('condicoes_hash', 40);
            $table->string('pdf_path');
            $table->foreignId('gerado_por')->nullable()->constrained('users', 'id', 'ang_contratos_por_fk')->nullOnDelete();
            $table->timestamp('assinado_em')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at'], 'ang_contratos_user_data_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('angariador_contratos');
    }
};

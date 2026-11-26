<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Pedidos do formulário público de legalização (/formulario-legalizacao).
return new class extends Migration {
    public function up(): void
    {
        Schema::create('legalization_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique('legreq_reference_uq');
            // Lead criada ou reaproveitada a partir do pedido (a fusão de clientes redireciona esta coluna)
            $table->foreignId('client_id')->nullable()->constrained('clients', 'id', 'legreq_client_fk')->nullOnDelete();
            // Contacto
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30);
            // Veículo
            $table->string('brand', 100);
            $table->string('model', 100);
            $table->date('first_registration_date');
            $table->string('origin_country', 100);
            $table->string('fuel', 50);
            // Situação
            $table->boolean('in_portugal')->default(false);
            $table->date('entry_date')->nullable();
            $table->string('has_coc', 10);              // sim | nao | nao_sei
            $table->string('inspection_done', 10);      // sim | nao
            $table->string('isv_regime', 40);           // nao | nao_sei | transferencia_residencia | deficiencia | familia_numerosa | eletrico_hibrido | outro
            // Anexos (caminhos no disco privado) e observações
            $table->json('documents')->nullable();
            $table->text('message')->nullable();
            $table->boolean('data_processing_consent')->default(false);
            // Gestão (texto, não ENUM: os estados mudam sem migration)
            $table->string('status', 30)->default('novo')->index('legreq_status_idx');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legalization_requests');
    }
};

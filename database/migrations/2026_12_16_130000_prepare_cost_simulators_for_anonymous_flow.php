<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Simulador de custos sem identificação obrigatória.
 *
 * Só aditiva: nenhum registo existente é alterado, apagado ou convertido.
 * - client_id passa a aceitar NULL (simulação anónima).
 * - flow_version marca o fluxo: NULL = legado (identificação obrigatória), 'v2' = fluxo anónimo.
 *   Serve para comparar, no futuro, a conversão antes e depois (GROUP BY flow_version).
 * - estado_viatura e tipo_medicao passam a ser guardados (eram entradas do cálculo e perdiam-se).
 * - Contadores e dados dos pedidos opcionais (email, PDF, pedido de acompanhamento).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cost_simulators', function (Blueprint $table) {
            $table->unsignedBigInteger('client_id')->nullable()->change();
        });

        Schema::table('cost_simulators', function (Blueprint $table) {
            $table->string('flow_version', 10)->nullable();
            $table->string('estado_viatura', 20)->nullable();
            $table->string('tipo_medicao', 20)->nullable();
            $table->string('shared_email', 255)->nullable();
            $table->timestamp('email_sent_at')->nullable();
            $table->unsignedInteger('email_requests')->default(0);
            $table->unsignedInteger('pdf_downloads')->default(0);
            $table->unsignedInteger('contact_clicks')->default(0);
            $table->timestamp('lead_requested_at')->nullable();
            $table->string('lead_situacao', 30)->nullable();
            $table->string('lead_prazo', 30)->nullable();
            $table->text('lead_observacoes')->nullable();

            $table->index('flow_version', 'cost_sim_flow_idx');
            $table->index('client_id', 'cost_sim_client_idx');
        });
    }

    public function down(): void
    {
        Schema::table('cost_simulators', function (Blueprint $table) {
            $table->dropIndex('cost_sim_flow_idx');
            $table->dropIndex('cost_sim_client_idx');
            $table->dropColumn([
                'flow_version', 'estado_viatura', 'tipo_medicao', 'shared_email', 'email_sent_at',
                'email_requests', 'pdf_downloads', 'contact_clicks',
                'lead_requested_at', 'lead_situacao', 'lead_prazo', 'lead_observacoes',
            ]);
        });

        // Só volta a NOT NULL se não houver simulações anónimas (não apagamos dados para o conseguir).
        if (! \Illuminate\Support\Facades\DB::table('cost_simulators')->whereNull('client_id')->exists()) {
            Schema::table('cost_simulators', function (Blueprint $table) {
                $table->unsignedBigInteger('client_id')->nullable(false)->change();
            });
        }
    }
};

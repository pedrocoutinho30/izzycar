<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Origem de cada simulação (UTM, gclid/fbclid, primeira página, referrer).
 * Guarda-se na simulação e não no cliente: um cliente repetido pode voltar por outro canal.
 * Todos os campos são opcionais; sem campanha identificada ficam a NULL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cost_simulators', function (Blueprint $table) {
            // Última origem identificada antes da conversão
            $table->string('utm_source', 150)->nullable();
            $table->string('utm_medium', 150)->nullable();
            $table->string('utm_campaign', 150)->nullable();
            $table->string('utm_content', 150)->nullable();
            $table->string('utm_term', 150)->nullable();
            $table->string('gclid', 150)->nullable();
            $table->string('fbclid', 150)->nullable();
            // Primeira origem conhecida
            $table->string('first_utm_source', 150)->nullable();
            $table->string('first_utm_medium', 150)->nullable();
            $table->string('first_utm_campaign', 150)->nullable();
            $table->string('first_utm_content', 150)->nullable();
            $table->string('first_utm_term', 150)->nullable();
            $table->string('landing_page', 500)->nullable();
            $table->string('referrer', 500)->nullable();
            $table->timestamp('first_touch_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cost_simulators', function (Blueprint $table) {
            $table->dropColumn([
                'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid', 'fbclid',
                'first_utm_source', 'first_utm_medium', 'first_utm_campaign', 'first_utm_content', 'first_utm_term',
                'landing_page', 'referrer', 'first_touch_at',
            ]);
        });
    }
};

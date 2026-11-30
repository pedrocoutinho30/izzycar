<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Modalidade escolhida no pedido de legalização (standard ou completa), vinda dos cartões de preços do site. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('legalization_requests', function (Blueprint $table) {
            // Texto curto em vez de ENUM: novas modalidades não exigem nova migration. Nulo = pedido sem modalidade.
            $table->string('service_plan', 20)->nullable()->after('isv_regime');
        });
    }

    public function down(): void
    {
        Schema::table('legalization_requests', function (Blueprint $table) {
            $table->dropColumn('service_plan');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Motivo do cancelamento de uma cotação convertida (processo). É obrigatório ao cancelar
 * e fica visível ao angariador. Os processos já cancelados ficam sem motivo registado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('converted_proposals', function (Blueprint $table) {
            $table->text('motivo_cancelamento')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('converted_proposals', function (Blueprint $table) {
            $table->dropColumn('motivo_cancelamento');
        });
    }
};

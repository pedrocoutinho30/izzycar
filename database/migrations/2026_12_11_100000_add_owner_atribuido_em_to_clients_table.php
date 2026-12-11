<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data em que o cliente foi atribuído ao parceiro/angariador (owner_id).
 * A atribuição vale 12 meses (config angariadores.atribuicao_meses); depois
 * disso o cliente pode ser atribuído a outro parceiro numa nova referência.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->timestamp('owner_atribuido_em')->nullable()->after('owner_id');
        });

        // Clientes já atribuídos: a contagem dos 12 meses parte da criação do registo.
        DB::table('clients')->whereNotNull('owner_id')->update(['owner_atribuido_em' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('owner_atribuido_em');
        });
    }
};

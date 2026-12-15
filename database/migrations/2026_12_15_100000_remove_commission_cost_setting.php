<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * O honorário do simulador deixou de vir da definição `commission_cost` (passa a ser calculado:
 * ver App\Services\ImportFeeCalculator e Configurações → Honorários). Remove a linha obsoleta.
 * Só apaga dados de `settings`; simulações e cotações já guardadas não são tocadas.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->where('label', 'commission_cost')->delete();
    }

    public function down(): void
    {
        // Irreversível: o valor antigo não é guardado (já não era usado).
    }
};

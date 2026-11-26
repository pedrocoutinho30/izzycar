<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Um movimento pode ser associado a um fornecedor (além de um parceiro).
 * Coluna nova e opcional: os movimentos existentes ficam como estão.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->unsignedBigInteger('supplier_id')->nullable()->after('partner_id');
            $table->foreign('supplier_id', 'exp_supplier_fk')->references('id')->on('suppliers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign('exp_supplier_fk');
            $table->dropColumn('supplier_id');
        });
    }
};

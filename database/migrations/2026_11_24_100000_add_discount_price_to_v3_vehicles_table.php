<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Preço promocional: quando é inferior ao preço de venda, o site mostra o preço de venda riscado e este em destaque.
    public function up(): void
    {
        Schema::table('v3_vehicles', function (Blueprint $table) {
            $table->decimal('discount_price', 10, 2)->nullable()->after('asking_price');
        });
    }

    public function down(): void
    {
        Schema::table('v3_vehicles', function (Blueprint $table) {
            $table->dropColumn('discount_price');
        });
    }
};

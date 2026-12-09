<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ev_simulations', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 40)->unique('ev_sim_public_id_uq');
            // Colunas de filtro/estatística (cópia de campos de answers/results).
            $table->string('reason', 20);
            $table->string('fuel', 20)->nullable();
            $table->string('km_band', 20)->nullable();
            $table->string('home', 20);
            $table->string('work', 20);
            $table->string('segment', 20);
            $table->unsignedInteger('budget');
            $table->string('rating', 30);
            $table->decimal('annual_saving', 10, 2)->nullable();
            $table->json('answers');
            $table->json('assumptions');
            $table->json('overrides')->nullable();
            $table->json('results');
            $table->unsignedInteger('cta_clicks')->default(0);
            $table->unsignedInteger('pdf_downloads')->default(0);
            $table->unsignedInteger('shares')->default(0);
            $table->timestamps();
            $table->index('created_at', 'ev_sim_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ev_simulations');
    }
};

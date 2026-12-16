<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Oportunidades de Importação (viaturas identificadas no estrangeiro, análise manual).
 * Não confundir com `import_opportunities` (alternativas de um pedido de importação).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_deals', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique('import_deals_slug_uq');
            $table->string('status', 20)->default('rascunho');
            $table->boolean('featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            // Viatura
            $table->string('brand');
            $table->string('model');
            $table->string('version')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->date('first_registration')->nullable();
            $table->unsignedInteger('mileage')->nullable();
            $table->string('fuel', 50)->nullable();
            $table->unsignedSmallInteger('power')->nullable();
            $table->string('transmission', 50)->nullable();
            $table->string('origin_country', 80)->nullable();
            $table->string('color', 80)->nullable();
            $table->text('equipment')->nullable();

            // Anúncio original (uso interno)
            $table->string('source_url', 1000)->nullable();
            $table->string('source_platform', 100)->nullable();
            $table->string('seller_name')->nullable();
            $table->string('listing_ref', 100)->nullable();
            $table->date('analysed_at')->nullable();
            $table->text('internal_notes')->nullable();

            // Análise financeira: 'detailed' soma os custos; 'manual' usa turnkey_manual.
            $table->string('pricing_mode', 10)->default('detailed');
            $table->decimal('purchase_price', 10, 2)->nullable();
            $table->decimal('transport_cost', 10, 2)->nullable();
            $table->decimal('isv_cost', 10, 2)->nullable();
            $table->decimal('inspection_cost', 10, 2)->nullable();
            $table->decimal('legalization_cost', 10, 2)->nullable();
            $table->decimal('registration_cost', 10, 2)->nullable();
            $table->decimal('fees_cost', 10, 2)->nullable();
            $table->decimal('other_costs', 10, 2)->nullable();
            $table->decimal('turnkey_manual', 10, 2)->nullable();
            // Calculados ao gravar (ordenação e filtros em SQL).
            $table->decimal('turnkey_price', 10, 2)->nullable();
            $table->decimal('savings_amount', 10, 2)->nullable();
            $table->decimal('savings_percent', 5, 2)->nullable();

            // Referência de mercado nacional
            $table->decimal('reference_price', 10, 2)->nullable();
            $table->date('reference_date')->nullable();
            $table->text('reference_links')->nullable();
            $table->unsignedSmallInteger('reference_count')->nullable();
            $table->text('reference_notes')->nullable();

            // Conteúdo público
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->text('reasons')->nullable();
            $table->text('highlights')->nullable();
            $table->text('included')->nullable();
            $table->text('public_notes')->nullable();
            $table->boolean('photo_rights_confirmed')->default(false);

            // SEO
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->string('focus_keyword')->nullable();
            $table->string('og_image')->nullable();

            // Contadores (anónimos, sem cookies)
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('cta_clicks')->default(0);
            $table->unsignedInteger('share_clicks')->default(0);

            $table->foreignId('marketing_post_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users', 'id', 'import_deals_creator_fk')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'published_at'], 'import_deals_status_pub_idx');
        });

        Schema::create('import_deal_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_deal_id')->constrained('import_deals', 'id', 'import_deal_photos_deal_fk')->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_cover')->default(false);
            $table->timestamps();
        });

        // Eventos por origem (views, cta, share). Só contagens: sem IP nem identificadores.
        Schema::create('import_deal_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_deal_id')->constrained('import_deals', 'id', 'import_deal_events_deal_fk')->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('channel', 30)->default('direto');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['import_deal_id', 'type'], 'import_deal_events_deal_type_idx');
        });

        Schema::table('form_proposals', function (Blueprint $table) {
            $table->foreignId('import_deal_id')->nullable()->after('angariador_code')
                ->constrained('import_deals', 'id', 'form_proposals_deal_fk')->nullOnDelete();
            $table->string('origin_channel', 30)->nullable()->after('import_deal_id');
        });
    }

    public function down(): void
    {
        Schema::table('form_proposals', function (Blueprint $table) {
            $table->dropForeign('form_proposals_deal_fk');
            $table->dropColumn(['import_deal_id', 'origin_channel']);
        });
        Schema::dropIfExists('import_deal_events');
        Schema::dropIfExists('import_deal_photos');
        Schema::dropIfExists('import_deals');
    }
};

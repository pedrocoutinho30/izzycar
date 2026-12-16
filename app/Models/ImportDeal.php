<?php

namespace App\Models;

use App\Enums\ImportDealStatus;
use App\Services\ImportDealPricing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Oportunidade de Importação: viatura identificada no estrangeiro, análise manual.
 * Não é stock próprio nem uma oferta de venda. Não confundir com ImportOpportunity.
 */
class ImportDeal extends Model
{
    public const COST_FIELDS = ['transport_cost', 'isv_cost', 'inspection_cost', 'legalization_cost', 'registration_cost', 'fees_cost', 'other_costs'];

    protected $fillable = [
        'slug', 'status', 'featured', 'sort_order', 'published_at', 'expires_at',
        'brand', 'model', 'version', 'year', 'first_registration', 'mileage', 'fuel', 'power', 'transmission',
        'origin_country', 'color', 'equipment',
        'source_url', 'source_platform', 'seller_name', 'listing_ref', 'analysed_at', 'internal_notes',
        'pricing_mode', 'purchase_price', 'transport_cost', 'isv_cost', 'inspection_cost', 'legalization_cost',
        'registration_cost', 'fees_cost', 'other_costs', 'turnkey_manual',
        'reference_price', 'reference_date', 'reference_links', 'reference_count', 'reference_notes',
        'title', 'description', 'reasons', 'highlights', 'included', 'public_notes', 'photo_rights_confirmed',
        'meta_title', 'meta_description', 'focus_keyword', 'og_image', 'marketing_post_id', 'created_by',
    ];

    protected $casts = [
        'status' => ImportDealStatus::class,
        'featured' => 'boolean',
        'photo_rights_confirmed' => 'boolean',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
        'first_registration' => 'date',
        'analysed_at' => 'date',
        'reference_date' => 'date',
    ];

    protected static function booted(): void
    {
        // O sitemap em cache acompanha as oportunidades (como acontece com viaturas e notícias).
        $forget = static fn () => app(\App\Support\Sitemap\SitemapBuilder::class)->forget();
        static::saved($forget);
        static::deleted($forget);

        static::saving(function (ImportDeal $d) {
            ImportDealPricing::apply($d);
            if (blank($d->slug)) {
                $d->slug = static::uniqueSlug($d->defaultTitle(), $d->id);
            }
        });
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ImportDealPhoto::class)->orderByDesc('is_cover')->orderBy('position')->orderBy('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ImportDealEvent::class);
    }

    public function formProposals(): HasMany
    {
        return $this->hasMany(FormProposal::class);
    }

    public static function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = Str::slug($base) ?: 'oportunidade';
        $candidate = $slug;
        for ($i = 2; static::where('slug', $candidate)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists(); $i++) {
            $candidate = "{$slug}-{$i}";
        }

        return $candidate;
    }

    /** "Tesla Model 3 Long Range 2024": base do título e do slug por omissão. */
    public function defaultTitle(): string
    {
        return trim(implode(' ', array_filter([$this->brand, $this->model, $this->version, $this->year])));
    }

    public function displayTitle(): string
    {
        return filled($this->title) ? $this->title : $this->defaultTitle();
    }

    /** Estado real: agendada que já chegou à data = publicada; publicada/agendada passada a validade = expirada. */
    public function effectiveStatus(): ImportDealStatus
    {
        $s = $this->status;
        if ($s === ImportDealStatus::Agendada && $this->published_at && $this->published_at->lte(now())) {
            $s = ImportDealStatus::Publicada;
        }
        if ($s === ImportDealStatus::Publicada && $this->expires_at && $this->expires_at->lte(now())) {
            return ImportDealStatus::Expirada;
        }

        return $s;
    }

    public function isLive(): bool
    {
        return $this->effectiveStatus() === ImportDealStatus::Publicada;
    }

    /** Mostra a página com a mensagem "já não está disponível" (publicada antes, agora indisponível/expirada). */
    public function isClosed(): bool
    {
        return in_array($this->effectiveStatus(), [ImportDealStatus::Indisponivel, ImportDealStatus::Expirada, ImportDealStatus::Arquivada], true);
    }

    /** Visíveis na listagem: publicadas (ou agendadas já na data) e dentro da validade. */
    public function scopeLive(Builder $q): Builder
    {
        return $q->where(function ($w) {
            $w->where('status', ImportDealStatus::Publicada->value)
                ->orWhere(fn ($s) => $s->where('status', ImportDealStatus::Agendada->value)->where('published_at', '<=', now()));
        })->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** Têm página pública: ativas e as que ficaram indisponíveis/expiradas (não rascunho, agendada futura ou arquivada). */
    public function scopePageVisible(Builder $q): Builder
    {
        return $q->where(function ($w) {
            $w->where('status', ImportDealStatus::Indisponivel->value)
                ->orWhere('status', ImportDealStatus::Publicada->value)
                ->orWhere(fn ($s) => $s->where('status', ImportDealStatus::Arquivada->value)->whereNotNull('published_at'))
                ->orWhere(fn ($s) => $s->where('status', ImportDealStatus::Agendada->value)->where('published_at', '<=', now()));
        });
    }

    public function showSavings(): bool
    {
        return ImportDealPricing::savingsVisible($this);
    }

    /** Opções do backoffice para «Porque selecionámos» (guardadas como uma linha por item). */
    public const REASON_OPTIONS = [
        'Preço estimado abaixo da referência em Portugal', 'Baixa quilometragem para o ano', 'Equipamento completo',
        'Versão ou motorização pouco comum em Portugal', 'Primeiro proprietário', 'Histórico de manutenção documentado',
        'Excelente estado de conservação', 'Garantia de fabricante ainda válida', 'Sem acidentes reportados',
        'Cor e combinação raras', 'Boa relação preço / equipamento',
    ];

    /** Opções do backoffice para «Incluído na estimativa». */
    public const INCLUDED_OPTIONS = [
        'Aquisição da viatura', 'Transporte para Portugal', 'ISV', 'Inspeção', 'Legalização',
        'Matrícula e registo', 'Taxas e despesas administrativas', 'IUC do ano', 'Garantia',
    ];

    /** @return string[] */
    public function lines(?string $field): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $field))));
    }

    public function coverPhoto(): ?ImportDealPhoto
    {
        return $this->photos->first();
    }

    public function publicUrl(array $query = []): string
    {
        return route('frontend.import-deals.show', ['slug' => $this->slug] + $query);
    }
}

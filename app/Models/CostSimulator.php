<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CostSimulator extends Model
{

    public $fillable = [
        'token',
        'client_id',
        'brand',
        'model',
        'car_value',
        'commission_cost',
        'inspection_commission_cost',
        'transport',
        'ipo_cost',
        'imt_cost',
        'registration_cost',
        'plates_cost',
        'total_cost',
        'isv_cost',
        'isv_table',
        'read',
        'fuel',
        'year',
        'cc',
        'co2',
        'emissao_particulas',
        'tipo_veiculo',
        'autonomia',
        'pais_matricula',
        // Fluxo sem identificação obrigatória (ver migration prepare_cost_simulators_for_anonymous_flow)
        'flow_version', 'estado_viatura', 'tipo_medicao',
        'shared_email', 'email_sent_at', 'email_requests', 'pdf_downloads', 'contact_clicks',
        'lead_requested_at', 'lead_situacao', 'lead_prazo', 'lead_observacoes',
        // Origem do contacto (ver App\Support\AttributionData)
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid', 'fbclid',
        'first_utm_source', 'first_utm_medium', 'first_utm_campaign', 'first_utm_content', 'first_utm_term',
        'landing_page', 'referrer', 'first_touch_at',
    ];

    /**
     * Get the attributes that should be cast.
     */
    protected $casts = [
        'read' => 'boolean',
        'first_touch_at' => 'datetime',
        'email_sent_at' => 'datetime',
        'lead_requested_at' => 'datetime',
    ];

    /** Fluxo atual: simulação sem identificação obrigatória. NULL na BD = fluxo legado. */
    public const FLOW_ANONYMOUS = 'v2';

    public const ESTADO_LEGADO = 'legado';
    public const ESTADO_ANONIMA = 'anonima';
    public const ESTADO_EMAIL = 'email';
    public const ESTADO_LEAD = 'lead';

    public function isLegacy(): bool
    {
        return $this->flow_version === null;
    }

    /**
     * Estado de identificação, para a gestão:
     * lead (pediu acompanhamento) > legado (identificou-se no fluxo antigo) > email (só pediu o envio) > anónima.
     */
    public function identificationState(): string
    {
        return match (true) {
            $this->lead_requested_at !== null => self::ESTADO_LEAD,
            $this->isLegacy() => self::ESTADO_LEGADO,
            filled($this->shared_email) => self::ESTADO_EMAIL,
            default => self::ESTADO_ANONIMA,
        };
    }

    public static function estadoLabels(): array
    {
        return [
            self::ESTADO_ANONIMA => 'Anónima',
            self::ESTADO_EMAIL => 'Com email',
            self::ESTADO_LEAD => 'Com lead',
            self::ESTADO_LEGADO => 'Legado (com contacto)',
        ];
    }

    public function vehicleLabel(): string
    {
        return trim(($this->brand ?? '').' '.($this->model ?? ''));
    }

    /** Referência curta que aparece no PDF e no email (8 primeiros caracteres do token). */
    public function referencia(): ?string
    {
        return filled($this->token) ? strtoupper(substr($this->token, 0, 8)) : null;
    }

    /** Serviços = total − carro − ISV: reflete o que foi calculado na altura (o fixo já mudou de valor). */
    public function servicesTotal(): float
    {
        return round((float) $this->total_cost - (float) $this->car_value - (float) $this->isv_cost, 2);
    }

    /** Há alguma informação de origem (campanha, primeira página ou referrer)? */
    public function hasAttribution(): bool
    {
        foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid', 'fbclid', 'first_utm_source', 'landing_page', 'referrer'] as $campo) {
            if (filled($this->{$campo})) {
                return true;
            }
        }

        return false;
    }

    /** Origem numa linha para listas («facebook / social · grupo_bmw»); null se não há campanha identificada. */
    public function originLabel(): ?string
    {
        if (filled($this->utm_source) || filled($this->utm_medium)) {
            $label = collect([$this->utm_source, $this->utm_medium])->filter()->implode(' / ');

            return filled($this->utm_content) ? $label.' · '.$this->utm_content : $label;
        }

        return match (true) {
            filled($this->gclid) => 'Google (gclid)',
            filled($this->fbclid) => 'Facebook (fbclid)',
            default => null,
        };
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}

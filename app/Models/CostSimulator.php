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
    ];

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

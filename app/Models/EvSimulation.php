<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Simulação concluída do simulador de mobilidade elétrica (suporta partilha, PDF e estatísticas). */
class EvSimulation extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'answers' => 'array', 'assumptions' => 'array', 'overrides' => 'array', 'results' => 'array',
        'annual_saving' => 'float',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $s) {
            $s->public_id ??= Str::lower((string) Str::ulid()).Str::lower(Str::random(8));
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function isFirstCar(): bool
    {
        return $this->reason === 'first';
    }
}

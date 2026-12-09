<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Contrato de angariação/parceria gerado para um utilizador (PDF e condições congelados). */
class AngariadorContrato extends Model
{
    protected $table = 'angariador_contratos';

    protected $fillable = [
        'user_id', 'template_versao', 'condicoes', 'condicoes_hash', 'pdf_path', 'gerado_por', 'assinado_em',
    ];

    protected $casts = [
        'condicoes' => 'array',
        'assinado_em' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

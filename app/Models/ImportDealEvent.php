<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Evento anónimo de uma oportunidade: view, cta ou share, com o canal de origem. */
class ImportDealEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['import_deal_id', 'type', 'channel'];
}

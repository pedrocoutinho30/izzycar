<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportDealPhoto extends Model
{
    protected $fillable = ['import_deal_id', 'path', 'position', 'is_cover'];

    protected $casts = ['is_cover' => 'boolean'];

    public function deal(): BelongsTo
    {
        return $this->belongsTo(ImportDeal::class, 'import_deal_id');
    }

    public function url(): string
    {
        return asset('storage/' . $this->path);
    }
}

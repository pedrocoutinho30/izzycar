<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Integração de um parceiro na API (um site = uma chave). A chave só existe em claro
 * no momento da criação; na BD fica o sha256.
 */
class ApiClient extends Model
{
    protected $fillable = ['name', 'partner_id', 'key_hash', 'key_prefix', 'is_active', 'last_used_at', 'revoked_at'];

    protected $casts = ['is_active' => 'boolean', 'last_used_at' => 'datetime', 'revoked_at' => 'datetime'];

    protected $hidden = ['key_hash'];

    /** @return array{0: ApiClient, 1: string} [cliente, chave em claro] */
    public static function issue(string $name, User $partner): array
    {
        $plain = 'izzy_' . Str::random(48);
        $client = static::create([
            'name' => $name,
            'partner_id' => $partner->id,
            'key_hash' => hash('sha256', $plain),
            'key_prefix' => substr($plain, 0, 8),
            'is_active' => true,
        ]);

        return [$client, $plain];
    }

    public static function findByKey(string $plainKey): ?self
    {
        if ($plainKey === '') {
            return null;
        }

        return static::where('key_hash', hash('sha256', $plainKey))
            ->where('is_active', true)
            ->whereNull('revoked_at')
            ->first();
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'partner_id');
    }

    public function revoke(): void
    {
        $this->update(['is_active' => false, 'revoked_at' => now()]);
    }

    public function originLabel(): string
    {
        return "API · {$this->name} ({$this->partner->full_name})";
    }

    public function touchLastUsed(): void
    {
        if ($this->last_used_at === null || $this->last_used_at->lt(now()->subMinute())) {
            $this->forceFill(['last_used_at' => now()])->saveQuietly();
        }
    }
}

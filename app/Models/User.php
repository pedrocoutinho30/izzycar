<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles, HasFactory, Notifiable, HasPushSubscriptions;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'last_name', 'email', 'password', 'referral_code', 'commission_fixed_value',
        'phone', 'location', 'nif', 'iban', 'status',
        'contrato_assinado_path', 'contrato_assinado_em',
        'entity_type', 'collaboration_type', 'legal_name', 'trade_name', 'legal_representative', 'website',
        'commission_vat_treatment', 'commission_payment_hours',
        'documento_frente_path', 'documento_verso_path',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * Get the user's full name.
     *
     * @return string
     */
    public function getFullNameAttribute()
    {
        if (is_null($this->last_name)) {
            return "{$this->name}";
        }

        return "{$this->name} {$this->last_name}";
    }

    /**
     * Get the attributes that should be cast.
     *
     * Nota: a password NÃO tem mutator manual — o cast 'hashed' já encripta
     * automaticamente e não re-encripta um valor que já esteja encriptado
     * (ao contrário de um `bcrypt()` manual, que duplicaria o hash).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'commission_fixed_value' => 'decimal:2',
            'contrato_assinado_em' => 'datetime',
            'access_mobile' => 'boolean',
        ];
    }

    /**
     * Leads (Clients) de que este utilizador é o proprietário/angariador.
     */
    public function ownedLeads()
    {
        return $this->hasMany(Client::class, 'owner_id');
    }

    public function isApproved(): bool
    {
        return $this->status === 'aprovado';
    }

    public function isPending(): bool
    {
        return $this->status === 'pendente';
    }

    /**
     * Só tem o perfil angariador: usa o portal próprio (admin.angariador.*)
     * em vez do backoffice. Com outro perfil além deste, usa o backoffice.
     */
    public function isAngariadorOnly(): bool
    {
        $roles = $this->getRoleNames();

        return $roles->isNotEmpty() && $roles->every(fn ($role) => $role === 'angariador');
    }

    /**
     * Gera um código de angariador único a partir do nome (ex: "João Silva"
     * → "joaosilva"; se já existir, acrescenta um número: "joaosilva2").
     */
    public static function generateUniqueReferralCode(string $name, ?string $lastName = null): string
    {
        $base = Str::slug(trim($name . ' ' . ($lastName ?? '')), '');
        $base = $base !== '' ? $base : 'angariador';

        $code = $base;
        $suffix = 1;

        while (static::where('referral_code', $code)->exists()) {
            $suffix++;
            $code = $base . $suffix;
        }

        return $code;
    }
}

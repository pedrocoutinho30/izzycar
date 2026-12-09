<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Validation\Rules\Password as PasswordRule;
use App\Enums\TratamentoIvaComissao;
use App\Http\Controllers\Controller;
use App\Mail\SetPasswordMail;
use App\Models\AuditLog;
use App\Models\User;
use App\Permissions\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserV2Controller extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('roles');

        // Filtro de pesquisa
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('last_name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        // Filtro por role
        if ($request->filled('role')) {
            $query->role($request->role);
        }

        $users = $query->orderBy('name')->paginate(15)->withQueryString();

        // Roles para filtro
        $roles = Role::orderBy('name')->get();

        // Estatísticas
        $stats = [
            [
                'title' => 'Total de Utilizadores',
                'value' => User::count(),
                'color' => 'primary',
                'icon' => 'bi-people'
            ],
            [
                'title' => 'Administradores',
                'value' => User::role('admin')->count(),
                'color' => 'danger',
                'icon' => 'bi-shield-check'
            ],
            
        ];

        return view('admin.v2.users.index', compact('users', 'roles', 'stats'));
    }

    public function create()
    {
        $roles = Role::orderBy('name')->get();
        $canManageMobile = (bool) auth()->user()
            && app(PermissionService::class)->allows(auth()->user(), 'users', 'update');

        return view('admin.v2.users.form', compact('roles', 'canManageMobile'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'location' => 'nullable|string|max:255',
            'nif' => 'nullable|string|max:20',
            'iban' => 'nullable|string|max:40',
            'roles' => 'required|array|min:1',
            'roles.*' => 'exists:roles,name',
            'referral_code' => 'nullable|string|max:100|alpha_dash|unique:users,referral_code',
            'commission_fixed_value' => 'nullable|numeric|min:0',
            ...$this->contractRules(),
        ]);

        $this->ensureCanAssignRoles($validated['roles'], []);

        $user = User::create([
            'name' => $validated['name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'location' => $validated['location'] ?? null,
            'nif' => $validated['nif'] ?? null,
            'iban' => $validated['iban'] ?? null,
            // Password aleatória e desconhecida — o utilizador define a sua própria
            // através do link enviado por email (ver sendSetPasswordEmail abaixo).
            'password' => Str::random(40),
            'referral_code' => $this->resolveReferralCode($validated),
            'commission_fixed_value' => $this->resolveCommissionValue($validated),
        ] + $this->contractAttributes($validated));

        $user->syncRoles($validated['roles']);
        AuditLog::record('user_roles_updated', "Perfis de {$user->name} {$user->last_name}: " . implode(', ', $validated['roles']), $user, ['roles' => []], ['roles' => array_values($validated['roles'])]);
        $this->syncMobileAccess($user, $request);

        $this->sendSetPasswordEmail($user);

        return redirect()->route('admin.v2.users.index')
            ->with('success', 'Utilizador criado com sucesso! Foi enviado um email para definir a password.');
    }

    /**
     * Gera um token de "primeiro acesso" (broker próprio, com validade mais
     * longa que o "esqueci-me da password") e envia o email para o definir.
     */
    private function sendSetPasswordEmail(User $user): void
    {
        $token = Password::broker('setup')->createToken($user);
        $url = route('password.setup', ['token' => $token, 'email' => $user->email]);

        Mail::to($user->email)->send(new SetPasswordMail($user, $url));
    }

    /** Campos do perfil que alimentam o contrato de angariação e parceria comercial. */
    private function contractRules(): array
    {
        return [
            'entity_type' => ['nullable', Rule::in(['singular', 'coletiva'])],
            'collaboration_type' => ['nullable', Rule::in(['angariador', 'parceiro'])],
            'legal_name' => 'nullable|string|max:255',
            'trade_name' => 'nullable|string|max:255',
            'legal_representative' => 'nullable|string|max:255',
            'website' => 'nullable|string|max:255',
            'commission_vat_treatment' => ['nullable', Rule::in(TratamentoIvaComissao::values())],
            'commission_payment_hours' => 'nullable|integer|min:1|max:720',
        ];
    }

    /** Só aplica o que veio no pedido; sem valor, ficam os padrões (pessoa singular, angariador, 48 horas). */
    private function contractAttributes(array $validated): array
    {
        $attributes = [];
        foreach (['legal_name', 'trade_name', 'legal_representative', 'website', 'commission_vat_treatment'] as $campo) {
            if (array_key_exists($campo, $validated)) {
                $attributes[$campo] = $validated[$campo] ?: null;
            }
        }
        foreach (['entity_type' => 'singular', 'collaboration_type' => 'angariador'] as $campo => $padrao) {
            if (array_key_exists($campo, $validated)) {
                $attributes[$campo] = $validated[$campo] ?: $padrao;
            }
        }
        if (array_key_exists('commission_payment_hours', $validated)) {
            $attributes['commission_payment_hours'] = $validated['commission_payment_hours'] ?: config('angariadores.prazo_pagamento_horas');
        }

        return $attributes;
    }

    /**
     * Se o perfil for angariador e não for indicado um código, é gerado
     * automaticamente a partir do nome — todo o angariador precisa de um
     * código para o seu link pessoal funcionar.
     */
    private function resolveReferralCode(array $validated): ?string
    {
        if (!empty($validated['referral_code'])) {
            return $validated['referral_code'];
        }

        if (!in_array('angariador', $validated['roles'], true)) {
            return null;
        }

        return User::generateUniqueReferralCode($validated['name'], $validated['last_name']);
    }

    /**
     * Se o perfil for angariador e não for indicado um valor de comissão,
     * assume-se o valor por defeito de 100€.
     */
    private function resolveCommissionValue(array $validated): ?float
    {
        if (!in_array('angariador', $validated['roles'], true)) {
            return $validated['commission_fixed_value'] ?? null;
        }

        return $validated['commission_fixed_value'] ?? config('angariadores.comissao_padrao');
    }

    /**
     * Só um admin pode dar ou tirar o perfil admin — quem gere utilizadores
     * não se pode promover a si próprio.
     *
     * @param  list<string>  $newRoles
     * @param  list<string>  $oldRoles
     */
    private function ensureCanAssignRoles(array $newRoles, array $oldRoles): void
    {
        $touchesAdmin = in_array('admin', $newRoles, true) !== in_array('admin', $oldRoles, true);

        if ($touchesAdmin && !auth()->user()?->hasRole('admin')) {
            throw ValidationException::withMessages(['roles' => 'Só um administrador pode atribuir ou retirar o perfil admin.']);
        }
    }

    /** Quem não é admin não pode alterar nem eliminar administradores. */
    private function ensureCanManageUser(User $target): void
    {
        if ($target->hasRole('admin') && !auth()->user()?->hasRole('admin')) {
            abort(403, 'Só um administrador pode alterar ou eliminar administradores.');
        }
    }

    /** Só quem gere utilizadores altera o acesso mobile, e nunca o próprio (exceto admin). */
    private function canManageMobileAccess(User $target): bool
    {
        $actor = auth()->user();
        $permissions = app(PermissionService::class);

        if (!$actor || !$permissions->allows($actor, 'users', 'update')) {
            return false;
        }

        return $actor->id !== $target->id || $permissions->isAdmin($actor);
    }

    /** Grava o acesso mobile (se o ator puder) e regista auditoria quando o valor muda. */
    private function syncMobileAccess(User $user, Request $request): void
    {
        if (!$this->canManageMobileAccess($user)) {
            return;
        }

        $old = (bool) $user->access_mobile;
        $new = $request->boolean('access_mobile');

        if ($old === $new) {
            return;
        }

        $user->forceFill(['access_mobile' => $new])->save();

        AuditLog::record(
            'user_mobile_access_updated',
            "Acesso mobile de {$user->name} {$user->last_name}: " . ($old ? 'sim' : 'não') . ' → ' . ($new ? 'sim' : 'não'),
            $user,
            ['access_mobile' => $old],
            ['access_mobile' => $new]
        );
    }

    public function edit($id)
    {
        $user = User::with('roles')->findOrFail($id);
        $roles = Role::orderBy('name')->get();
        $canManageMobile = $this->canManageMobileAccess($user);

        return view('admin.v2.users.form', compact('user', 'roles', 'canManageMobile'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $this->ensureCanManageUser($user);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'phone' => 'nullable|string|max:30',
            'location' => 'nullable|string|max:255',
            'nif' => 'nullable|string|max:20',
            'iban' => 'nullable|string|max:40',
            'password' => ['nullable', 'string', PasswordRule::defaults(), 'confirmed'],
            'roles' => 'required|array|min:1',
            'roles.*' => 'exists:roles,name',
            'referral_code' => ['nullable', 'string', 'max:100', 'alpha_dash', Rule::unique('users', 'referral_code')->ignore($user->id)],
            'commission_fixed_value' => 'nullable|numeric|min:0',
            ...$this->contractRules(),
        ]);

        $user->name = $validated['name'];
        $user->last_name = $validated['last_name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;
        $user->location = $validated['location'] ?? null;
        $user->nif = $validated['nif'] ?? null;
        $user->iban = $validated['iban'] ?? null;
        $user->referral_code = $validated['referral_code'] ?? null;
        $user->commission_fixed_value = $validated['commission_fixed_value'] ?? null;
        $user->fill($this->contractAttributes($validated));

        if ($request->filled('password')) {
            $user->password = $validated['password'];
        }

        $oldRoles = $user->getRoleNames()->sort()->values()->all();
        $this->ensureCanAssignRoles($validated['roles'], $oldRoles);

        $user->save();
        $user->syncRoles($validated['roles']);
        $this->syncMobileAccess($user, $request);

        $newRoles = collect($validated['roles'])->sort()->values()->all();
        if ($oldRoles !== $newRoles) {
            AuditLog::record(
                'user_roles_updated',
                "Perfis de {$user->name} {$user->last_name} alterados: " . (implode(', ', $oldRoles) ?: '—') . ' → ' . implode(', ', $newRoles),
                $user,
                ['roles' => $oldRoles],
                ['roles' => $newRoles, 'added' => array_values(array_diff($newRoles, $oldRoles)), 'removed' => array_values(array_diff($oldRoles, $newRoles))]
            );
        }

        return redirect()->route('admin.v2.users.index')
            ->with('success', 'Utilizador atualizado com sucesso!');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $this->ensureCanManageUser($user);

        // Não permitir eliminar o próprio utilizador
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.v2.users.index')
                ->with('error', 'Não pode eliminar o seu próprio utilizador!');
        }

        $user->delete();

        return redirect()->route('admin.v2.users.index')
            ->with('success', 'Utilizador eliminado com sucesso!');
    }
}

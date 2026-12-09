<?php

namespace App\Services;

use App\Models\EvSimulation;
use App\Models\Setting;
use Illuminate\Validation\ValidationException;

/**
 * Motor do simulador de mobilidade elétrica. Único sítio com fórmulas e regras: usado pelo formulário,
 * pelo recálculo (AJAX), pela partilha e pelo PDF. Arredonda-se só na apresentação.
 */
class EvSimulatorService
{
    public const SETTING_LABEL = 'ev_simulator_config';

    /** Campos que a pessoa pode alterar na página de resultados (personalização + retorno do investimento). */
    public const OVERRIDE_KEYS = [
        'annual_km', 'fuel_consumption', 'fuel_price', 'ev_consumption', 'price_home', 'price_work', 'price_public',
        'mix_home', 'mix_work', 'mix_public', 'ev_price', 'alt_price', 'charger_cost', 'maintenance_saving',
    ];

    private const OWNER_ONLY = ['annual_km', 'fuel_consumption', 'fuel_price', 'ev_price', 'alt_price', 'maintenance_saving'];

    // ---------------------------------------------------------------- configuração

    /** Setting do backoffice por cima dos valores por omissão. */
    public function settings(): array
    {
        $stored = json_decode((string) Setting::where('label', self::SETTING_LABEL)->value('value'), true);

        return array_replace_recursive(config('ev_simulator'), is_array($stored) ? $stored : []);
    }

    public function settingsUpdatedAt(): ?\Carbon\CarbonInterface
    {
        return Setting::where('label', self::SETTING_LABEL)->first()?->updated_at;
    }

    public function saveSettings(array $values): void
    {
        $row = Setting::firstOrNew(['label' => self::SETTING_LABEL]);
        $row->title = 'Simulador de mobilidade elétrica';
        $row->type = 'json';
        $row->value = json_encode(array_replace_recursive($this->settings(), $values));
        $row->save();
    }

    // ---------------------------------------------------------------- respostas

    /** Remove as respostas que deixam de se aplicar (situação inicial, carregamento). */
    public function normalizeAnswers(array $a): array
    {
        if (($a['reason'] ?? null) === 'first') {
            $a['fuel'] = $a['consumption'] = $a['km_band'] = null;
        }
        $homeOk = in_array($a['home'] ?? null, ['yes', 'install'], true);
        $workOk = ($a['work'] ?? null) === 'yes';
        if (! $homeOk) {
            $a['home_time'] = null;
        }
        if (! $workOk) {
            $a['work_time'] = null;
        }
        if ($homeOk || $workOk) {
            $a['public'] = null;
        }

        return $a;
    }

    /** Locais onde é possível carregar (público é sempre possível). "Ainda não sei" não bloqueia. */
    public function availability(array $answers): array
    {
        return [
            'home' => ($answers['home'] ?? null) !== 'no',
            'work' => ($answers['work'] ?? null) !== 'no',
            'public' => true,
        ];
    }

    public function profile(array $answers): string
    {
        $homeOk = in_array($answers['home'] ?? null, ['yes', 'install'], true);
        $workOk = ($answers['work'] ?? null) === 'yes';

        return match (true) {
            $homeOk && $workOk => 'home_work',
            $homeOk => 'home',
            $workOk => 'work',
            default => 'public',
        };
    }

    /** Valores de referência usados nesta simulação (cópia: não muda se os preços globais mudarem). */
    public function assumptions(array $answers, ?array $settings = null): array
    {
        $s = $settings ?? $this->settings();
        $first = $answers['reason'] === 'first';
        $profile = $this->profile($answers);

        return [
            'segment' => $answers['segment'],
            'fuel_type' => $first ? null : $answers['fuel'],
            'fuel_price' => $first ? null : (float) $s['fuel_prices'][$answers['fuel'] === 'diesel' ? 'diesel' : 'petrol'],
            'fuel_consumption' => $first ? null : (float) $answers['consumption'],
            'annual_km' => $first ? null : (float) $s['annual_km'][$answers['km_band']],
            'ev_consumption' => (float) ($s['consumption'][$answers['segment']] ?? $s['consumption']['unknown']),
            'prices' => array_map('floatval', $s['electricity']),
            'profile' => $profile,
            'mix' => array_map('floatval', $s['mix'][$profile]),
            'maintenance_saving' => (float) $s['maintenance_saving'],
            'charger_cost' => ($answers['home'] ?? null) === 'install' ? (float) $s['charger_cost'] : 0.0,
            'power' => array_map('floatval', $s['power']),
            'hours' => array_map('floatval', $s['hours']),
            'daily_km' => ($answers['daily_km'] ?? null) && isset($s['daily_km'][$answers['daily_km']]) ? (float) $s['daily_km'][$answers['daily_km']] : null,
            'budget' => (float) $answers['budget'],
        ];
    }

    // ---------------------------------------------------------------- personalização

    /** Valida e limpa as alterações da pessoa. Lança ValidationException se as percentagens estiverem erradas. */
    public function sanitizeOverrides(array $in, array $answers, array $assumptions): array
    {
        $first = $answers['reason'] === 'first';
        $out = [];
        foreach (self::OVERRIDE_KEYS as $k) {
            if (isset($in[$k]) && $in[$k] !== '' && is_numeric($in[$k]) && ! ($first && in_array($k, self::OWNER_ONLY, true))) {
                $out[$k] = (float) $in[$k];
            }
        }
        $mix = array_intersect_key($out, array_flip(['mix_home', 'mix_work', 'mix_public']));
        if ($mix) {
            $av = $this->availability($answers);
            $vals = ['home' => $out['mix_home'] ?? 0, 'work' => $out['mix_work'] ?? 0, 'public' => $out['mix_public'] ?? 0];
            foreach (['home', 'work'] as $p) {
                if (! $av[$p] && $vals[$p] > 0) {
                    throw ValidationException::withMessages(['mix_'.$p => __('ev_simulator.errors.mix_unavailable')]);
                }
            }
            if (abs(array_sum($vals) - 100) > 0.01) {
                throw ValidationException::withMessages(['mix_public' => __('ev_simulator.errors.mix_sum')]);
            }
            [$out['mix_home'], $out['mix_work'], $out['mix_public']] = array_values($vals);
        }

        // Valores iguais aos de referência não são alterações (o formulário envia tudo preenchido).
        $def = $this->flatDefaults($assumptions);
        foreach ($out as $k => $v) {
            if (isset($def[$k]) && abs($def[$k] - $v) < 1e-9 && ! str_starts_with($k, 'mix_')) {
                unset($out[$k]);
            }
        }
        if ($mix && abs($def['mix_home'] - $out['mix_home']) < 1e-9 && abs($def['mix_work'] - $out['mix_work']) < 1e-9 && abs($def['mix_public'] - $out['mix_public']) < 1e-9) {
            unset($out['mix_home'], $out['mix_work'], $out['mix_public']);
        }

        return $out;
    }

    private function flatDefaults(array $a): array
    {
        $d = [];
        foreach (['annual_km', 'fuel_consumption', 'fuel_price', 'ev_consumption', 'maintenance_saving', 'charger_cost'] as $k) {
            $d[$k] = $a[$k];
        }
        foreach (['home', 'work', 'public'] as $p) {
            $d['price_'.$p] = $a['prices'][$p];
            $d['mix_'.$p] = $a['mix'][$p];
        }
        $d['ev_price'] = $a['budget'];

        return array_filter($d, fn ($v) => $v !== null);
    }

    private function effective(array $a, array $o): array
    {
        foreach (['annual_km', 'fuel_consumption', 'fuel_price', 'ev_consumption', 'maintenance_saving', 'charger_cost'] as $k) {
            if (isset($o[$k])) {
                $a[$k] = $o[$k];
            }
        }
        foreach (['home', 'work', 'public'] as $p) {
            if (isset($o['price_'.$p])) {
                $a['prices'][$p] = $o['price_'.$p];
            }
        }
        if (isset($o['mix_home'])) {
            $a['mix'] = ['home' => $o['mix_home'], 'work' => $o['mix_work'], 'public' => $o['mix_public']];
        }

        return $a;
    }

    // ---------------------------------------------------------------- cálculo

    /** Custos e retorno do investimento. Primeiro carro: só custo de eletricidade por 100 km. */
    public function calculate(array $answers, array $assumptions, array $overrides = []): array
    {
        $a = $this->effective($assumptions, $overrides);
        $weighted = 0.0;
        foreach (['home', 'work', 'public'] as $p) {
            $weighted += $a['prices'][$p] * $a['mix'][$p] / 100;
        }
        $ev100 = $a['ev_consumption'] * $weighted;
        $costs = ['weighted_price' => $weighted, 'ev_100' => $ev100];
        $out = ['costs' => $costs, 'roi' => null, 'flags' => ['saving_negative' => false]];

        if ($answers['reason'] === 'first') {
            return $out;
        }

        $fuel100 = $a['fuel_consumption'] * $a['fuel_price'];
        $fuelAnnual = $a['annual_km'] / 100 * $fuel100;
        $evAnnual = $a['annual_km'] / 100 * $ev100;
        $saving = $fuelAnnual - $evAnnual;
        $out['costs'] += [
            'fuel_100' => $fuel100, 'fuel_annual' => $fuelAnnual, 'ev_annual' => $evAnnual,
            'saving_annual' => $saving, 'saving_monthly' => $saving / 12, 'saving_5y' => $saving * 5,
            'saving_pct' => $fuelAnnual > 0 ? $saving / $fuelAnnual * 100 : null,
            'saving_pct_abs' => $fuelAnnual > 0 ? abs($saving / $fuelAnnual * 100) : null,
        ];
        $out['flags']['saving_negative'] = $saving < 0;
        $out['roi'] = $this->roi($a, $overrides, $saving);

        return $out;
    }

    private function roi(array $a, array $o, float $energySaving): array
    {
        $evPrice = $o['ev_price'] ?? $a['budget'];
        $alt = $o['alt_price'] ?? null; // alternativa a combustão (caso A) ou valor de venda (caso B): sem valor por omissão
        $annual = $energySaving + $a['maintenance_saving'];
        $r = [
            'ev_price' => $evPrice, 'alt_price' => $alt, 'charger_cost' => $a['charger_cost'],
            'maintenance_saving' => $a['maintenance_saving'], 'annual_total' => $annual, 'five_years' => $annual * 5,
            'additional' => null, 'payback_years' => null,
        ];
        if ($alt === null || $evPrice <= 0) {
            return $r + ['status' => 'incomplete'];
        }
        $add = $evPrice - $alt + $a['charger_cost'];
        $r['additional'] = $add;
        if ($add <= 0) {
            return $r + ['status' => 'no_extra'];
        }
        if ($annual <= 0) {
            return $r + ['status' => 'no_return'];
        }
        $r['payback_years'] = $add / $annual;

        return $r + ['status' => $r['payback_years'] > 20 ? 'long' : 'ok'];
    }

    // ---------------------------------------------------------------- compatibilidade

    public function compatibility(array $answers, array $a): array
    {
        $home = $answers['home'];
        $work = $answers['work'];
        $pub = $answers['public'] ?? null;
        $homeOk = in_array($home, ['yes', 'install'], true);
        $workOk = $work === 'yes';

        // Carregamento
        $charging = match (true) {
            $home === 'yes' || $workOk => 'favorable',
            $home === 'install', $pub === 'yes' => 'consider',
            $home === 'unknown' || $work === 'unknown' || $pub === 'unknown' => 'confirm',
            default => 'unfavorable',
        };

        // Utilização diária
        $daily = match ($answers['daily_km']) {
            'up_30', '30_70' => 'favorable',
            '70_150' => $charging === 'favorable' ? 'favorable' : 'consider',
            'gt150' => 'consider',
            default => 'confirm',
        };

        // Tempo de carregamento: energia diária / potência, face ao tempo disponível no melhor local.
        $needed = $a['daily_km'] !== null ? $a['daily_km'] * $a['ev_consumption'] / 100 : null;
        $places = [];
        if ($homeOk) {
            $places['home'] = [$a['power']['home'], $answers['home_time'] ?? 'unknown'];
        }
        if ($workOk) {
            $places['work'] = [$a['power']['work'], $answers['work_time'] ?? 'unknown'];
        }
        $hoursNeeded = null;
        $power = null;
        $time = 'confirm';
        if ($needed !== null && $places) {
            $power = max(array_column($places, 0));
            $hoursNeeded = $needed / $power;
            $best = 0.0;
            foreach ($places as [$kw, $slot]) {
                $best = max($best, $kw * ($a['hours'][$slot] ?? 0));
            }
            if ($best > 0) {
                $ratio = $best / $needed;
                $time = $ratio >= 1 ? 'favorable' : ($ratio >= 0.5 ? 'consider' : 'unfavorable');
            }
        }

        // Viagens longas
        $trips = match ($answers['long_trips']) {
            'rarely', 'few_year' => 'favorable',
            'monthly', 'weekly' => 'consider',
            default => 'confirm',
        };

        $cats = ['charging' => $charging, 'daily' => $daily, 'time' => $time, 'trips' => $trips];
        $c = array_count_values($cats);
        $u = $c['unfavorable'] ?? 0;
        $rating = match (true) {
            $charging === 'unfavorable' || $u >= 2 => 'unfavorable',
            $u === 1 || $charging === 'confirm' || ($c['confirm'] ?? 0) >= 2 || ($c['consider'] ?? 0) >= 3 => 'conditional',
            ($c['consider'] ?? 0) === 0 && ($c['confirm'] ?? 0) === 0 => 'very_favorable',
            default => 'favorable',
        };
        $recs = [];
        foreach ($cats as $k => $st) {
            if ($st !== 'favorable') {
                $recs[] = "$k.$st";
            }
        }

        return [
            'rating' => $rating, 'categories' => $cats, 'recommendations' => $recs,
            'needed_kwh' => $needed, 'charge_hours' => $hoursNeeded, 'charge_power' => $power,
        ];
    }

    // ---------------------------------------------------------------- persistência

    public function create(array $answers, array $overrides = [], ?array $assumptions = null, ?array $compat = null): EvSimulation
    {
        $answers = $this->normalizeAnswers($answers);
        $assumptions ??= $this->assumptions($answers);
        $compat ??= $this->compatibility($answers, $assumptions);
        $results = $this->calculate($answers, $assumptions, $overrides) + ['compat' => $compat];

        return EvSimulation::create([
            'reason' => $answers['reason'], 'fuel' => $answers['fuel'] ?? null, 'km_band' => $answers['km_band'] ?? null,
            'home' => $answers['home'], 'work' => $answers['work'], 'segment' => $answers['segment'],
            'budget' => (int) round($answers['budget']), 'rating' => $compat['rating'],
            'annual_saving' => $results['costs']['saving_annual'] ?? null,
            'answers' => $answers, 'assumptions' => $assumptions, 'overrides' => $overrides ?: null, 'results' => $results,
        ]);
    }

    /** Resultados atuais (com as alterações indicadas) sem gravar. */
    public function resultsFor(EvSimulation $sim, array $overrides): array
    {
        return $this->calculate($sim->answers, $sim->assumptions, $overrides) + ['compat' => $sim->results['compat']];
    }

    /** Acrescenta ao retorno do investimento a frase e o texto do prazo (traduzidos). */
    public function decorate(array $results): array
    {
        if ($results['roi']) {
            $r = &$results['roi'];
            $years = $r['payback_years'] !== null ? iz_number($r['payback_years'], 1) : '';
            $r['message'] = __('ev_simulator.roi.msg.'.$r['status'], ['years' => $years]);
            $r['payback_text'] = match ($r['status']) {
                'ok', 'long' => __('ev_simulator.roi.years', ['years' => $years]),
                'no_extra' => __('ev_simulator.roi.immediate'),
                default => __('ev_simulator.roi.none'),
            };
        }

        return $results;
    }
}

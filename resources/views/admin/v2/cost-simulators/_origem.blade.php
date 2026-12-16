{{-- Origem do contacto: de onde veio a simulação (UTM/campanha). Só aparece se houver dados. --}}
@php
    $origemLinhas = array_filter([
        'Origem' => $sim->utm_source,
        'Canal' => $sim->utm_medium,
        'Campanha' => $sim->utm_campaign,
        'Publicação/grupo' => $sim->utm_content,
        'Palavra-chave' => $sim->utm_term,
        'Click ID Google (gclid)' => $sim->gclid ? 'Sim' : null,
        'Click ID Facebook (fbclid)' => $sim->fbclid ? 'Sim' : null,
        'Primeira origem' => collect([$sim->first_utm_source, $sim->first_utm_medium, $sim->first_utm_campaign, $sim->first_utm_content])->filter()->implode(' / ') ?: null,
        'Primeira página visitada' => $sim->landing_page,
        'Referrer' => $sim->referrer,
        'Data de aquisição' => $sim->first_touch_at?->format('d/m/Y H:i'),
    ], fn ($v) => filled($v));
@endphp
@if($origemLinhas)
    @if($mobile ?? false)
        <dl class="m-dl mb-0">
            @foreach($origemLinhas as $rotulo => $valor)
                <dt>{{ $rotulo }}</dt><dd class="text-break">{{ $valor }}</dd>
            @endforeach
        </dl>
    @else
        @foreach($origemLinhas as $rotulo => $valor)
            <div class="col-md-6">
                <label class="form-label text-muted small">{{ $rotulo }}</label>
                <p class="mb-0 text-break">{{ $valor }}</p>
            </div>
        @endforeach
    @endif
@endif

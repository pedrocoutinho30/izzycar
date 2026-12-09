{{-- Pergunta de escolha única. Variáveis: $name, $label, $options (valor => texto), $when/$whenNot (condições JS), $value. --}}
@php($current = (string) old($name, $value ?? ''))
<fieldset class="ev-q" data-q="{{ $name }}" @isset($when) data-when="{{ $when }}" @endisset @isset($whenNot) data-when-not="{{ $whenNot }}" @endisset>
    <legend class="ev-q__label">{!! $label !!}</legend>
    <div class="ev-opts">
        @foreach($options as $val => $text)
        <label class="ev-opt">
            <input type="radio" name="{{ $name }}" value="{{ $val }}" @checked($current === (string) $val)>
            <span>{{ $text }}</span>
        </label>
        @endforeach
    </div>
    <p class="ev-error" role="alert" hidden>{{ __('ev_simulator.required') }}</p>
    @error($name)<p class="ev-error" role="alert">{{ $message }}</p>@enderror
</fieldset>

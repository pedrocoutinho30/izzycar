@props(['name', 'label', 'error' => null, 'hint' => null, 'id' => null, 'type' => 'text', 'optional' => false])
@php
    use App\Support\IzForm;

    $fid = $id ?? IzForm::id($name);
    $err = IzForm::error($name, $error);
@endphp
{{-- Rótulo + controlo + dica + erro. Sem slot, renderiza <x-iz.input> com os atributos extra;
     com slot, os controlos <x-iz.input|select> herdam name/id/error/hint via @aware. --}}
<div {{ $attributes->only('class')->class(['iz-field', 'is-invalid' => $err]) }}>
    <label for="{{ $fid }}" class="iz-field__label">{{ $label }}@if($optional) <span class="iz-field__optional">({{ __('site.form.optional') }})</span>@endif</label>
    @if($slot->isEmpty())
        <x-iz.input :name="$name" :id="$fid" :type="$type" :error="$err" :hint="$hint" :attributes="$attributes->except('class')" />
    @else
        {{ $slot }}
    @endif
    @if($hint)<p class="iz-field__hint" id="{{ $fid }}-hint">{{ $hint }}</p>@endif
    @if($err)<p class="iz-field__error" id="{{ $fid }}-error">{{ $err }}</p>@endif
</div>

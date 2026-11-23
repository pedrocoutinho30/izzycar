@props(['name', 'value' => '1', 'checked' => false, 'error' => null, 'hint' => null, 'id' => null])
@php
    use App\Support\IzForm;

    $fid = $id ?? IzForm::id($name);
    $err = IzForm::error($name, $error);
    $old = IzForm::old($name);
    $isChecked = $old !== null ? (string) $old === (string) $value : (bool) $checked;
    $aria = ['aria-invalid' => $err ? 'true' : null, 'aria-describedby' => IzForm::describedBy($fid, $hint, $err)];
@endphp
<div @class(['iz-check-field', 'is-invalid' => $err])>
    <label class="iz-check" for="{{ $fid }}">
        <input type="checkbox" name="{{ $name }}" id="{{ $fid }}" value="{{ $value }}" @checked($isChecked) {{ $attributes->merge($aria) }}>
        <span class="iz-check__label">{{ $slot }}</span>
    </label>
    @if($hint)<p class="iz-field__hint" id="{{ $fid }}-hint">{{ $hint }}</p>@endif
    @if($err)<p class="iz-field__error" id="{{ $fid }}-error">{{ $err }}</p>@endif
</div>

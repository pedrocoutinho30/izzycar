@aware(['name' => null, 'id' => null, 'error' => null, 'hint' => null])
@props(['name' => null, 'id' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'error' => null, 'hint' => null])
@php
    use App\Support\IzForm;

    $fid = $id ?? IzForm::id((string) $name);
    $err = IzForm::error($name, $error);
    $selected = (string) IzForm::old($name, $value);
    $aria = ['aria-invalid' => $err ? 'true' : null, 'aria-describedby' => IzForm::describedBy($fid, $hint, $err)];
@endphp
<select name="{{ $name }}" id="{{ $fid }}" {{ $attributes->merge($aria)->class('iz-input iz-select') }}>
    @if($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
    @foreach($options as $optValue => $optLabel)
    <option value="{{ $optValue }}" @selected($selected !== '' && (string) $optValue === $selected)>{{ $optLabel }}</option>
    @endforeach
    {{ $slot }}
</select>

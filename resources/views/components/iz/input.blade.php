@aware(['name' => null, 'id' => null, 'error' => null, 'hint' => null])
@props(['name' => null, 'id' => null, 'type' => 'text', 'value' => null, 'error' => null, 'hint' => null])
@php
    use App\Support\IzForm;

    $fid = $id ?? IzForm::id((string) $name);
    $err = IzForm::error($name, $error);
    $val = $type === 'password' ? null : IzForm::old($name, $value);
    $aria = ['aria-invalid' => $err ? 'true' : null, 'aria-describedby' => IzForm::describedBy($fid, $hint, $err)];
@endphp
@if($type === 'textarea')
<textarea name="{{ $name }}" id="{{ $fid }}" {{ $attributes->merge($aria)->class('iz-input iz-input--area') }}>{{ $val }}</textarea>
@else
<input type="{{ $type }}" name="{{ $name }}" id="{{ $fid }}" @if($val !== null && $val !== '') value="{{ $val }}" @endif {{ $attributes->merge($aria)->class('iz-input') }}>
@endif

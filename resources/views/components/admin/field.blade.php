@props(['label', 'name', 'id' => null, 'type' => 'text', 'required' => true])
@php($fieldId = $id ?? $name)
<div class="ts-field">
    <label for="{{ $fieldId }}">{{ $label }}@if($required) <span class="ts-required" aria-hidden="true">*</span>@endif</label>
    @if($type === 'select')
        <select id="{{ $fieldId }}" name="{{ $name }}" {{ $attributes->class(['form-select']) }} @required($required)>{{ $slot }}</select>
    @else
        <input id="{{ $fieldId }}" name="{{ $name }}" type="{{ $type }}" {{ $attributes->class(['form-control']) }} @required($required)>
    @endif
</div>

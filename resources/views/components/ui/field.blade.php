{{-- A form field with its label, hint and validation error.
     as: input, select, textarea (the slot holds the options or the text)
     bag: name of the error bag, for pages with several forms --}}
@props(['id', 'name', 'label', 'as' => 'input', 'type' => 'text', 'hint' => null, 'bag' => 'default'])

@php
    $error = isset($errors) ? $errors->getBag($bag)->first($name) : '';
    $describedBy = trim(($error !== '' ? "{$id}-error " : '').($hint ? "{$id}-hint" : ''));
    $control = $attributes->except('wrapper')->merge(array_filter([
        'class' => 'field',
        'aria-invalid' => $error !== '' ? 'true' : null,
        'aria-describedby' => $describedBy,
    ]));
@endphp

<div class="{{ $attributes->get('wrapper') }}">
    <label for="{{ $id }}" class="field-label">{{ $label }}</label>
    @if ($as === 'select')
    <select id="{{ $id }}" name="{{ $name }}" {{ $control }}>{{ $slot }}</select>
    @elseif ($as === 'textarea')
    <textarea id="{{ $id }}" name="{{ $name }}" {{ $control }}>{{ $slot }}</textarea>
    @else
    <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" {{ $control }}>
    @endif
    @if ($error !== '')
    <p id="{{ $id }}-error" class="field-error">{{ $error }}</p>
    @endif
    @if ($hint)
    <p id="{{ $id }}-hint" class="field-hint">{{ $hint }}</p>
    @endif
</div>

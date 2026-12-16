{{-- tone: up (success), down (error), warn, accent (information) --}}
@props(['tone' => 'accent', 'role' => 'status'])

<div role="{{ $role }}" {{ $attributes->merge(['class' => "alert tone-{$tone}"]) }}>{{ $slot }}</div>

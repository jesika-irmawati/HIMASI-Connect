@props([
    'type' => 'info',
    'icon' => null,
    'role' => null,
    'autoDismiss' => false,
])

@php
    $role ??= in_array($type, ['info', 'secondary', 'warning', 'light'], true) ? 'note' : ($type === 'danger' ? 'alert' : 'status');
@endphp

<div
    {{ $attributes->merge([
        'class' => 'alert alert-'.$type,
        'role' => $role,
    ]) }}
    @if ($autoDismiss) data-auto-dismiss @endif
>
    @if ($icon)
        <i class="bi {{ $icon }} me-1" aria-hidden="true"></i>
    @endif

    {{ $slot }}
</div>
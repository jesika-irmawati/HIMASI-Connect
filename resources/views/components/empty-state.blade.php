@props([
    'icon' => 'bi-inbox',
])

<div {{ $attributes->merge(['class' => 'text-center py-4']) }}>
    @if ($icon)
        <i class="bi {{ $icon }} display-6 text-secondary" aria-hidden="true"></i>
    @endif

    {{ $slot }}
</div>

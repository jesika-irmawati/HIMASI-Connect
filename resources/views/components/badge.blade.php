@props([
    'tone' => 'light',
    'pill' => false,
    'icon' => null,
])

<span {{ $attributes->merge(['class' => 'badge '.($pill ? 'rounded-pill ' : '').'text-bg-'.$tone]) }}>
    @if ($icon)
        <i class="bi {{ $icon }} me-1" aria-hidden="true"></i>
    @endif

    {{ $slot }}
</span>

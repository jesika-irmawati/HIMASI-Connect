@props([
    'label' => '',
    'value' => '',
    'hint' => null,
    'icon' => 'bi-info-circle',
    'tone' => 'primary',
])

<article {{ $attributes->merge(['class' => 'card dashboard-stat-card h-100']) }}>
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start gap-3">
            <div>
                <div class="small text-secondary mb-1">{{ $label }}</div>
                <div class="display-6 fw-bold lh-1 mb-2">{{ $value }}</div>

                @if ($hint !== null && $hint !== '')
                    <div class="small text-secondary">{{ $hint }}</div>
                @endif
            </div>

            <span class="stat-icon text-bg-{{ $tone }}">
                <i class="bi {{ $icon }}" aria-hidden="true"></i>
            </span>
        </div>
    </div>
</article>

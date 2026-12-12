@props([
    'title' => '',
    'description' => null,
    'badge' => null,
    'crumb' => null,
    'actionsClass' => 'text-lg-end',
    'showHome' => true,
])

@php
    $crumb ??= $title;
@endphp

@if ($showHome)

@endif

@if (isset($alerts) && trim((string) $alerts) !== '')
    {{ $alerts }}
@endif

<section class="card dashboard-hero mb-4">
    <div class="card-body p-4 p-lg-5">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-4 align-items-lg-start">
            <div>
                @if ($badge)
                    <span class="badge rounded-pill text-bg-light border mb-3">{{ $badge }}</span>
                @endif

                <h1 class="h2 fw-bold mb-2">{{ $title }}</h1>

                @if ($description)
                <p class="mb-0" style="color: #163A8A;">
                {{ $description }}</p>
                @endif
            </div>

            @if (trim((string) $slot) !== '')
                <div class="{{ $actionsClass }}">
                    {{ $slot }}
                </div>
            @endif
        </div>
    </div>
</section>

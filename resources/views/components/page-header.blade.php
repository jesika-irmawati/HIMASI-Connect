@props([
    'title' => '',
    'description' => null,
    'badge' => null,
    'crumb' => null,
    'actionsClass' => 'text-lg-end',
])

@php
    $crumb ??= $title;
@endphp

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Beranda') }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $crumb }}</li>
    </ol>
</nav>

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
                    <p class="text-secondary mb-0">{{ $description }}</p>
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

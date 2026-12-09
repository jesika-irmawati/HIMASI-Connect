@props([
    'id' => null,
    'action' => null,
    'method' => 'POST',
    'title' => 'Konfirmasi tindakan',
    'message' => 'Apakah Anda yakin ingin melanjutkan?',
    'confirmLabel' => __('Konfirmasi'),
    'confirmIcon' => 'bi-check2',
    'confirmVariant' => 'danger',
    'triggerLabel' => __('Konfirmasi'),
    'triggerIcon' => null,
    'triggerClass' => 'btn btn-outline-danger',
])

@php
    $modalId = $id ?? 'confirm-'.uniqid();
    $needsMethodSpoof = ! in_array(strtoupper($method), ['GET', 'POST'], true);
@endphp

<button
    type="button"
    class="{{ $triggerClass }}"
    data-bs-toggle="modal"
    data-bs-target="#{{ $modalId }}"
>
    @if ($triggerIcon)
        <i class="bi {{ $triggerIcon }} me-1" aria-hidden="true"></i>
    @endif
    {{ $triggerLabel }}
</button>

<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ $action }}">
                @csrf
                @if ($needsMethodSpoof)
                    @method($method)
                @endif

                <div class="modal-header">
                    <h2 class="modal-title h5" id="{{ $modalId }}Label">{{ $title }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                </div>

                <div class="modal-body">
                    <p class="mb-0">{{ $message }}</p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-{{ $confirmVariant }}">
                        @if ($confirmIcon)
                            <i class="bi {{ $confirmIcon }} me-1" aria-hidden="true"></i>
                        @endif
                        {{ $confirmLabel }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@php
    $isEdit = $task !== null;
    $fieldId = $task?->id ?? 'new';
    $startDateValue = old('start_date', $task?->start_date?->format('Y-m-d'));
    $dueDateValue = old('due_date', $task?->due_date?->format('Y-m-d'));
@endphp

<div class="row g-3">
    <div class="col-md-8">
        <label for="task-title-{{ $fieldId }}" class="form-label fw-semibold">
            Judul Tugas <span class="text-danger">*</span>
        </label>
        <input
            type="text"
            class="form-control @error('title') is-invalid @enderror"
            id="task-title-{{ $fieldId }}"
            name="title"
            value="{{ old('title', $task?->title) }}"
            maxlength="255"
            placeholder="Contoh: Menyiapkan materi kegiatan"
            required
        >
        @error('title')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="task-user-{{ $fieldId }}" class="form-label fw-semibold">
            Penanggung Jawab <span class="text-danger">*</span>
        </label>
        <select
            class="form-select @error('user_id') is-invalid @enderror"
            id="task-user-{{ $fieldId }}"
            name="user_id"
            required
        >
            <option value="">Pilih pengguna</option>
            @foreach ($assignees as $assignee)
                <option
                    value="{{ $assignee->id }}"
                    @selected((string) old('user_id', $task?->user_id) === (string) $assignee->id)
                >
                    {{ $assignee->name }}
                </option>
            @endforeach
        </select>
        @error('user_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="task-status-{{ $fieldId }}" class="form-label fw-semibold">
            Status <span class="text-danger">*</span>
        </label>
        <select
            class="form-select @error('status') is-invalid @enderror"
            id="task-status-{{ $fieldId }}"
            name="status"
            required
        >
            @foreach (['todo' => 'Belum dikerjakan', 'in_progress' => 'Sedang dikerjakan', 'done' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $statusValue => $statusLabel)
                <option
                    value="{{ $statusValue }}"
                    @selected(old('status', $task?->status ?? 'todo') === $statusValue)
                >
                    {{ $statusLabel }}
                </option>
            @endforeach
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="task-start-{{ $fieldId }}" class="form-label fw-semibold">Tanggal Mulai</label>
        <input
            type="date"
            class="form-control @error('start_date') is-invalid @enderror"
            id="task-start-{{ $fieldId }}"
            name="start_date"
            value="{{ $startDateValue }}"
        >
        @error('start_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="task-due-{{ $fieldId }}" class="form-label fw-semibold">Tanggal Tenggat</label>
        <input
            type="date"
            class="form-control @error('due_date') is-invalid @enderror"
            id="task-due-{{ $fieldId }}"
            name="due_date"
            value="{{ $dueDateValue }}"
        >
        @error('due_date')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="task-description-{{ $fieldId }}" class="form-label fw-semibold">Deskripsi</label>
        <textarea
            class="form-control @error('description') is-invalid @enderror"
            id="task-description-{{ $fieldId }}"
            name="description"
            rows="3"
            maxlength="5000"
            placeholder="Jelaskan rincian pekerjaan dan tanggung jawab..."
        >{{ old('description', $task?->description) }}</textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <div class="form-text">Maksimal 5.000 karakter.</div>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mt-3">
    <button type="submit" class="btn btn-primary btn-sm">
        <i class="bi bi-save me-1" aria-hidden="true"></i>
        {{ $submitLabel }}
    </button>

    @if ($isEdit)
        <button
            type="button"
            class="btn btn-outline-secondary btn-sm"
            data-bs-toggle="collapse"
            data-bs-target="#taskEdit{{ $task->id }}"
        >
            Batal
        </button>
    @endif
</div>

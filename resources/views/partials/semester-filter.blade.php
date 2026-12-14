@php
    $semesterFieldId = $id ?? 'semester_id';
    $semesterFieldName = $name ?? 'semester_id';
    $semesterSelectedId = $selectedSemesterId ?? null;
    $semesterEmptyLabel = $emptyLabel ?? 'Semua semester';
@endphp
<div class="{{ $wrapperClass ?? 'w-full sm:w-60' }}">
    <label for="{{ $semesterFieldId }}" class="form-label">{{ $label ?? 'Filter semester' }}</label>
    <select id="{{ $semesterFieldId }}" name="{{ $semesterFieldName }}" class="form-select">
        <option value="">{{ $semesterEmptyLabel }}</option>
        @foreach($semesterOptions as $semesterOption)
            <option value="{{ $semesterOption['id'] }}" @selected((string) $semesterSelectedId === (string) $semesterOption['id'])>
                {{ $semesterOption['label'] }}{{ $semesterOption['is_active'] ? ' (aktif)' : '' }}
            </option>
        @endforeach
    </select>
</div>

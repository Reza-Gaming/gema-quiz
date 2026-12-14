@php
    $remedialCode = $remedialCode ?? ($attempt->remedialCode ?? null);
    $type = $type ?? $remedialCode?->type;

    $badge = match ($type) {
        'susulan' => ['label' => 'Ujian Susulan', 'class' => 'badge-blue'],
        'remedial' => ['label' => 'Remedial', 'class' => 'badge-amber'],
        'both' => ['label' => 'Remedial & Susulan', 'class' => 'badge-purple'],
        default => null,
    };
@endphp

@if($badge)
    <span class="badge {{ $badge['class'] }} !text-[10px] !font-bold">{{ $badge['label'] }}</span>
@endif

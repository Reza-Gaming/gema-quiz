@php
    $remedialCode = $remedialCode ?? ($attempt->remedialCode ?? null);
    $type = $type ?? $remedialCode?->type;
@endphp

@if($type === 'remedial')
    type-remedial
@elseif($type === 'susulan')
    type-susulan
@elseif($type === 'both')
    type-both
@endif

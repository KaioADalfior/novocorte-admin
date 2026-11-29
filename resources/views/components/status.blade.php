{{-- <x-status kind="tenant|invoice|user" :value="'active'" /> --}}
@props(['kind', 'value'])
@php
    $map = match ($kind) {
        'tenant' => \App\Support\Labels::TENANT_STATUS,
        'invoice' => \App\Support\Labels::INVOICE_STATUS,
        'user' => \App\Support\Labels::USER_STATUS,
        default => [],
    };
    [$label, $tone] = $map[$value] ?? [$value, 'zinc'];
@endphp
<x-badge :tone="$tone">{{ $label }}</x-badge>

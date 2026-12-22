@props(['status'])
@php
    $value = $status instanceof \BackedEnum ? $status->value : $status;
    $labels = [
        'dibooking' => 'Dibooking',
        'terbit' => 'Terbit',
        'tidak_terpakai' => 'Tidak Terpakai',
        'kedaluwarsa' => 'Kedaluwarsa',
        'dibatalkan' => 'Dibatalkan',
    ];
    $colors = [
        'dibooking' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'terbit' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'tidak_terpakai' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        'kedaluwarsa' => 'bg-orange-50 text-orange-700 ring-orange-600/20',
        'dibatalkan' => 'bg-red-50 text-red-700 ring-red-600/20',
    ];
@endphp
<span {{ $attributes->class(['inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset', $colors[$value] ?? 'bg-slate-100 text-slate-600 ring-slate-500/20']) }}>{{ $labels[$value] ?? $value }}</span>

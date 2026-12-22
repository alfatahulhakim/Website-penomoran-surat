@props(['status'])
@if ($status)
    <div {{ $attributes->class(['rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700']) }}>
        {{ $status }}
    </div>
@endif

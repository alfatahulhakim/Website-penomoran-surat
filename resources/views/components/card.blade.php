@props(['title' => null, 'padded' => true])
<section {{ $attributes->class(['overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm']) }}>
    @if($title || isset($actions))
        <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">{{ $title }}</h2>
            {{ $actions ?? '' }}
        </header>
    @endif
    <div @class(['p-5' => $padded])>
        {{ $slot }}
    </div>
</section>

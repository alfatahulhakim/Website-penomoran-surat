<div {{ $attributes->class(['overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm']) }}>
    <div class="overflow-x-auto">
        <table class="min-w-full text-left text-sm text-slate-700
                      [&_thead]:bg-slate-50 [&_thead]:text-xs [&_thead]:text-slate-500
                      [&_th]:px-4 [&_th]:py-3 [&_th]:font-semibold
                      [&_td]:px-4 [&_td]:py-3 [&_td]:align-middle
                      [&_tbody_tr]:border-t [&_tbody_tr]:border-slate-100
                      [&_tbody_tr:hover]:bg-slate-50/70">
            {{ $slot }}
        </table>
    </div>
</div>

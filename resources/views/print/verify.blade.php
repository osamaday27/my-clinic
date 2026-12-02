<x-layouts.guest>
    <div class="card text-center">
        <span class="mx-auto mb-3 grid size-14 place-items-center rounded-full {{ ($void ?? false) ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600' }}"><x-icon :name="($void ?? false) ? 'ban' : 'shield-check'" class="size-7" /></span>
        <h1 class="text-lg font-semibold">{{ ($void ?? false) ? __('clinic.ui.doc_void') : __('clinic.ui.doc_valid') }}</h1>
        <dl class="kv mx-auto max-w-xs text-start">
            <dt>{{ __('clinic.ui.type') }}</dt><dd>{{ $type }}</dd>
            <dt>{{ __('clinic.ui.ref') }}</dt><dd class="num">{{ $ref }}</dd>
            <dt>{{ __('clinic.ui.date') }}</dt><dd class="num">{{ $date }}</dd>
            <dt>{{ __('clinic.ui.patient') }}</dt><dd>{{ $patient }}</dd>
            <dt>{{ __('clinic.ui.issuer') }}</dt><dd>{{ $issuer }}</dd>
        </dl>
    </div>
</x-layouts.guest>

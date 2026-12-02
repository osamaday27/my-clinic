<div @keydown.escape.window="$wire.close()">
@if ($patientId && ($p = $this->patient))
    <div class="scrim" wire:click="close"></div>
    <aside class="drawer" role="dialog" aria-modal="true" aria-label="{{ $p->name }}">
        <div class="drawer__h">
            <div>
                <h2 class="text-lg font-semibold">{{ $p->name }}</h2>
                <div class="sub num">{{ $p->file_number }} · {{ $p->age ?? '—' }} {{ __('clinic.ui.years') }} · {{ $p->phone }}</div>
            </div>
            <div class="row">
                @can('managePortal', $p)
                    <button class="btn btn--sm" wire:click="$dispatch('open-portal-account', { id: {{ $p->id }} })" aria-label="{{ __('clinic.ui.portal_account') }}" title="{{ __('clinic.ui.portal_account') }}"><x-icon name="key" class="size-5" /></button>
                @endcan
                @can('update', $p)
                    <button class="btn btn--sm" wire:click="$dispatch('open-patient-form', { id: {{ $p->id }} })" aria-label="edit"><x-icon name="pencil" class="size-5" /></button>
                @endcan
                @can('create', \App\Models\Appointment::class)
                    <button class="btn btn--sm btn--primary" wire:click="$dispatch('open-new-appointment', { patientId: {{ $p->id }} })"><x-icon name="plus" class="size-5" /></button>
                @endcan
                <a class="btn btn--sm" href="{{ route('patients.show', $p) }}" title="{{ __('clinic.ui.full_file') }}"><x-icon name="file-text" class="size-4" /></a>
                <button class="iconbtn" wire:click="close" aria-label="{{ __('clinic.ui.close') }}"><x-icon name="x" class="size-5" /></button>
            </div>
        </div>

        @if (filled($p->allergies) || filled($p->chronic_conditions))
            <div class="stack px-5 pt-3">
                @if (filled($p->allergies))<div class="alert alert--bad" role="alert"><x-icon name="alert" class="size-5" /><span>{{ __('clinic.ui.allergy') }}: {{ $p->allergies }}</span></div>@endif
                @if (filled($p->chronic_conditions))<div class="alert alert--warn"><x-icon name="heart-pulse" class="size-5" /><span>{{ __('clinic.ui.chronic') }}: {{ $p->chronic_conditions }}</span></div>@endif
            </div>
        @endif

        <div class="tabs" role="tablist">
            @php $clinical = auth()->user()->can('viewClinical', $p); @endphp
            @foreach (array_filter(['overview' => 'overview', 'history' => $clinical ? 'history' : null, 'appointments' => 'appointments', 'invoices' => 'invoices']) as $k => $l)
                <button role="tab" aria-selected="{{ $tab === $k ? 'true' : 'false' }}" wire:click="setTab('{{ $k }}')">{{ $k === 'appointments' ? __('clinic.nav.appointments') : __('clinic.ui.'.$l) }}</button>
            @endforeach
        </div>

        <div class="drawer__b">
        @if ($tab === 'overview')
            @if ($clinical)
            <h3 class="font-semibold">{{ __('clinic.ui.vitals') }}</h3>
            @php $v = $p->vitals->first(); @endphp
            @if ($v)
                <div class="grid grid-cols-2 gap-3">
                    <div class="card kpi"><span class="sub">{{ __('clinic.ui.bp') }}</span><span class="kpi__v" >{{ $v->blood_pressure ?? '—' }}</span></div>
                    <div class="card kpi"><span class="sub">{{ __('clinic.ui.hr') }}</span><span class="kpi__v" >{{ $v->heart_rate ?? '—' }}</span></div>
                    <div class="card kpi"><span class="sub">{{ __('clinic.ui.temp') }}</span><span class="kpi__v" >{{ $v->temperature ?? '—' }}°</span></div>
                    <div class="card kpi"><span class="sub">SpO₂ / {{ __('clinic.ui.weight') }}</span><span class="kpi__v" >{{ $v->spo2 ?? '—' }}% · {{ $v->weight ?? '—' }}</span></div>
                </div>
            @else<div class="sub">{{ __('clinic.ui.no_vitals') }}</div>@endif
            @endif
            <dl class="kv">
                <dt>{{ __('clinic.ui.blood_type') }}</dt><dd class="num">{{ $p->blood_type ?: '—' }}</dd>
                <dt>{{ __('clinic.ui.insurance') }}</dt><dd>{{ $p->insuranceCompany?->name ?? ($p->insurance_company ?: '—') }} <span class="num">{{ $p->insurance_number }}</span></dd>
            </dl>
        @elseif ($tab === 'history' && $clinical)
            @forelse ($p->records as $r)
                <div class="card card__b"><strong>{{ $r->diagnosis }}</strong> <span class="sub num">{{ $r->icd_code }}</span>
                    <div class="sub">{{ $r->doctor->name }} · <span class="num">{{ $r->created_at->format('Y-m-d') }}</span></div>@if ($r->notes)<p style="margin:6px 0 0">{{ $r->notes }}</p>@endif</div>
            @empty<div class="sub">{{ __('clinic.ui.empty') }}</div>@endforelse
            <h3 class="font-semibold mt-2">{{ __('clinic.ui.prescription') }}</h3>
            @forelse ($p->prescriptions as $rx)
                <div class="card card__b">
                    <div class="row justify-between"><span class="sub num">{{ $rx->created_at->format('Y-m-d') }} · {{ $rx->doctor->name }}</span>
                        <a class="btn btn--sm" target="_blank" href="{{ route('prescriptions.print', $rx) }}"><x-icon name="printer" class="size-5" />{{ __('clinic.ui.print') }}</a></div>
                    <ul style="margin:6px 0 0;padding-inline-start:18px">@foreach ($rx->items as $i)<li>{{ $i->medicine->name }} — {{ $i->dose }} / {{ $i->frequency }} / <span class="num">{{ $i->duration_days }}d</span></li>@endforeach</ul>
                </div>
            @empty<div class="sub">{{ __('clinic.ui.empty') }}</div>@endforelse
            <h3 class="font-semibold mt-2">{{ __('clinic.ui.tab_lab') }}</h3>
            @forelse ($p->labRequests as $lr)
                <div class="card card__b row justify-between"><span><strong>{{ $lr->test_name }}</strong> <span class="sub">{{ __('clinic.ui.'.$lr->type) }} · <span class="num">{{ $lr->created_at->format('Y-m-d') }}</span></span>
                    @if ($lr->result)<br><span class="sub">{{ \Illuminate\Support\Str::limit($lr->result, 120) }}</span>@endif</span>
                    <span class="row"><span class="badge badge--{{ $lr->status === 'resulted' ? 'ok' : 'warn' }}">{{ __('clinic.ui.'.$lr->status) }}</span>
                    @if ($lr->attachment_path)<a class="btn btn--sm" href="{{ route('labs.attachment', $lr) }}"><x-icon name="download" class="size-5" /></a>@endif</span></div>
            @empty<div class="sub">{{ __('clinic.ui.empty') }}</div>@endforelse
        @elseif ($tab === 'appointments')
            @forelse ($p->appointments as $a)
                <div class="card card__b row justify-between"><span><strong class="num">{{ $a->appointment_date->format('Y-m-d') }} {{ $a->time_label }}</strong><br><span class="sub">{{ $a->doctor->name }} · {{ $a->visit_type->label() }}</span></span>
                    <span class="badge badge--{{ $a->status->tone() }}">{{ $a->status->label() }}</span></div>
            @empty<div class="sub">{{ __('clinic.ui.empty') }}</div>@endforelse
        @else
            @forelse ($p->invoices as $inv)
                <div class="card card__b row justify-between"><span><strong class="num">{{ $inv->number }}</strong><br><span class="sub num">{{ $inv->total }} / {{ $inv->paid }}</span></span>
                    <span class="badge badge--{{ $inv->statusTone() }}">{{ __('clinic.inv.'.$inv->status) }}</span></div>
            @empty<div class="sub">{{ __('clinic.ui.empty') }}</div>@endforelse
        @endif
        </div>
    </aside>
@endif
</div>

{{--
SYSTEM DESIGN:
Patient profile drawer: tabbed (Overview & Vitals / History & Rx / Appointments / Invoices) with a persistent high-visibility allergy + chronic-condition banner under the header. Esc closes. Output is HTML-escaped by Blade ({{ }}) -> XSS-safe even for free-text clinical fields.

DATA STRUCTURE:
Tab = whitelisted string; each tab renders from the single eager-loaded Patient graph (no extra queries).
--}}

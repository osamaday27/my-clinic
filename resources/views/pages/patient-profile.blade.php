@php
    $p = $this->patient;
    $s = $this->stats;
    $clinical = $this->clinical;
    $tabs = ['overview' => ['user', __('clinic.ui.overview')], 'visits' => ['calendar', __('clinic.ui.visits')]];
    if ($clinical) {
        $tabs += ['prescriptions' => ['pill', __('clinic.ui.prescriptions')], 'labs' => ['flask', __('clinic.ui.tab_lab')], 'attachments' => ['paperclip', __('clinic.ui.attachments')]];
    }
    if (auth()->user()->can('billing.view')) { $tabs['invoices'] = ['receipt', __('clinic.ui.invoices')]; }
    $labels = ['title' => __('clinic.ui.confirm_title'), 'yes' => __('clinic.ui.yes'), 'no' => __('clinic.ui.no')];
@endphp
<div class="stack-lg">
    <div class="page-h">
        <div class="flex items-center gap-3">
            <a href="{{ route('patients') }}" class="iconbtn" aria-label="{{ __('clinic.ui.back') }}"><x-icon :name="app()->getLocale() === 'ar' ? 'chevron-right' : 'chevron-left'" /></a>
            <span class="avatar size-12 text-lg">{{ mb_substr($p->name, 0, 1) }}</span>
            <div><h1>{{ $p->name }}</h1><p class="num">{{ $p->file_number }} · {{ $p->phone }} · {{ $p->age ?? '—' }} {{ __('clinic.ui.years') }}</p></div>
        </div>
        <div class="row">
            @can('update', $p)<button class="btn" wire:click="$dispatch('open-patient-form', { id: {{ $p->id }} })"><x-icon name="pencil" />{{ __('clinic.ui.edit') }}</button>@endcan
            @can('managePortal', $p)<button class="btn" wire:click="$dispatch('open-portal-account', { id: {{ $p->id }} })"><x-icon name="key" />{{ __('clinic.ui.portal_account') }}</button>@endcan
            @can('create', \App\Models\Appointment::class)<button class="btn btn--primary" wire:click="$dispatch('open-new-appointment', { patientId: {{ $p->id }} })"><x-icon name="calendar-check" />{{ __('clinic.ui.new_appointment') }}</button>@endcan
        </div>
    </div>

    <div class="feature-grid">
        <x-feature-card icon="calendar" :title="__('clinic.ui.visits')" :desc="__('clinic.ui.last_visit').': '.($s['last'] ?? '—')" :meta="$s['done'].'/'.$s['total']" wire:click="setTab('visits')" :active="$tab === 'visits'" />
        @if ($clinical)
            <x-feature-card icon="pill" :title="__('clinic.ui.prescriptions')" :desc="__('clinic.feat.rx_hist_d')" :meta="$this->prescriptions->count()" wire:click="setTab('prescriptions')" :active="$tab === 'prescriptions'" />
            <x-feature-card icon="paperclip" :title="__('clinic.ui.attachments')" :desc="__('clinic.feat.att_d')" :meta="$this->attachments->count()" wire:click="setTab('attachments')" :active="$tab === 'attachments'" />
        @endif
        @can('billing.view')
            <x-feature-card icon="receipt" :title="__('clinic.ui.balance')" :desc="__('clinic.feat.balance_d')" :meta="number_format($s['balance'], 2)" wire:click="setTab('invoices')" :active="$tab === 'invoices'" />
        @endcan
    </div>

    <section class="card">
        <div class="tabs" role="tablist">
            @foreach ($tabs as $k => [$icon, $label])
                <button role="tab" class="flex items-center gap-1.5" aria-selected="{{ $tab === $k ? 'true' : 'false' }}" wire:click="setTab('{{ $k }}')"><x-icon :name="$icon" class="size-4" />{{ $label }}</button>
            @endforeach
        </div>

        <div class="card__b">
        @if ($tab === 'overview')
            <div class="grid gap-5 lg:grid-cols-2">
                <div>
                    <h3 class="mb-2 font-semibold">{{ __('clinic.ui.demographics') }}</h3>
                    <dl class="kv">
                        <dt>{{ __('clinic.ui.file') }}</dt><dd class="num">{{ $p->file_number }}</dd>
                        <dt>{{ __('clinic.ui.name_en') }}</dt><dd>{{ $p->name_en ?: '—' }}</dd>
                        <dt>{{ __('clinic.ui.national_id') }}</dt><dd class="num">{{ $p->national_id ? '•••• '.mb_substr($p->national_id, -4) : '—' }}</dd>
                        <dt>{{ __('clinic.ui.birth_date') }}</dt><dd class="num">{{ $p->birth_date?->format('Y-m-d') ?? '—' }}</dd>
                        <dt>{{ __('clinic.ui.gender') }}</dt><dd>{{ $p->gender ? __('clinic.ui.'.$p->gender) : '—' }}</dd>
                        <dt>{{ __('clinic.ui.blood_type') }}</dt><dd class="num">{{ $p->blood_type ?: '—' }}</dd>
                        <dt>{{ __('clinic.ui.insurance') }}</dt><dd>{{ $p->insuranceCompany?->name ?? __('clinic.ui.no_insurance') }} <span class="sub num">{{ $p->insurance_number }}</span></dd>
                    </dl>
                </div>
                <div class="stack">
                    <h3 class="font-semibold">{{ __('clinic.ui.medical_alerts') }}</h3>
                    <div class="alert {{ filled($p->allergies) ? 'alert--bad' : 'alert--ok' }}"><x-icon name="alert" class="size-4 mt-0.5" /><span><strong>{{ __('clinic.ui.allergy') }}:</strong> {{ $p->allergies ?: __('clinic.ui.none_known') }}</span></div>
                    <div class="alert {{ filled($p->chronic_conditions) ? 'alert--warn' : 'alert--info' }}"><x-icon name="heart-pulse" class="size-4 mt-0.5" /><span><strong>{{ __('clinic.ui.chronic') }}:</strong> {{ $p->chronic_conditions ?: __('clinic.ui.none_known') }}</span></div>
                </div>
            </div>
            @if ($clinical)
                <h3 class="mt-6 mb-2 font-semibold">{{ __('clinic.ui.vitals_history') }}</h3>
                <div class="tablewrap rounded-md border border-slate-200 dark:border-slate-800"><table>
                    <thead><tr><th>{{ __('clinic.ui.date') }}</th><th>{{ __('clinic.ui.bp') }}</th><th>{{ __('clinic.ui.hr') }}</th><th>{{ __('clinic.ui.temp') }}</th><th>{{ __('clinic.ui.sugar') }}</th><th>SpO₂</th><th>{{ __('clinic.ui.weight') }}</th></tr></thead>
                    <tbody>@forelse ($this->vitals as $v)
                        <tr><td class="num">{{ $v->created_at->format('Y-m-d H:i') }}</td><td class="num">{{ $v->blood_pressure ?? '—' }}</td><td class="num">{{ $v->heart_rate ?? '—' }}</td><td class="num">{{ $v->temperature ?? '—' }}</td><td class="num">{{ $v->blood_sugar ?? '—' }}</td><td class="num">{{ $v->spo2 ?? '—' }}</td><td class="num">{{ $v->weight ?? '—' }}</td></tr>
                    @empty<tr><td colspan="7" class="empty">{{ __('clinic.ui.no_vitals') }}</td></tr>@endforelse</tbody>
                </table></div>
            @endif

        @elseif ($tab === 'visits')
            <ol class="relative grid gap-4 border-s border-slate-200 ps-5 dark:border-slate-800">
                @forelse ($this->visits as $v)
                    <li class="relative" wire:key="v-{{ $v->id }}">
                        <span class="absolute -start-[27px] top-1.5 size-3 rounded-full border-2 border-white bg-primary-500 dark:border-slate-900"></span>
                        <div class="row justify-between">
                            <span class="font-semibold num">{{ $v->appointment_date->format('Y-m-d') }} · {{ $v->time_label }}</span>
                            <span class="badge badge--{{ $v->status->tone() }}">{{ $v->status->label() }}</span>
                        </div>
                        <div class="sub">{{ $v->doctor->name }} · {{ $v->clinic->name }} · {{ $v->visit_type->label() }}</div>
                        @if ($clinical)
                            @foreach ($v->records as $r)
                                <div class="mt-1.5 rounded-md bg-slate-50 p-2.5 dark:bg-slate-800/60"><strong>{{ $r->diagnosis }}</strong> @if ($r->icd_code)<span class="chip num">{{ $r->icd_code }}</span>@endif
                                    @if ($r->examination)<div class="sub">{{ $r->examination }}</div>@endif</div>
                            @endforeach
                        @endif
                    </li>
                @empty
                    <li class="empty">{{ __('clinic.ui.empty') }}</li>
                @endforelse
            </ol>

        @elseif ($tab === 'prescriptions' && $clinical)
            <div class="stack">
                @forelse ($this->prescriptions as $rx)
                    <div class="rounded-md border border-slate-200 p-3.5 dark:border-slate-800" wire:key="rx-{{ $rx->id }}">
                        <div class="row justify-between"><span class="sub num">RX-{{ str_pad($rx->id, 6, '0', STR_PAD_LEFT) }} · {{ $rx->created_at->format('Y-m-d') }} · {{ $rx->doctor->name }}</span>
                            <span class="row"><a class="btn btn--sm" target="_blank" href="{{ route('prescriptions.print', $rx) }}"><x-icon name="printer" class="size-4" />A5</a><a class="btn btn--sm" target="_blank" href="{{ route('prescriptions.print', [$rx, 'size' => 'a4']) }}">A4</a></span></div>
                        <ul class="mt-2 list-disc ps-5">@foreach ($rx->items as $i)<li>{{ $i->medicine->name }} {{ $i->medicine->strength }} — {{ $i->dose }} · {{ $i->frequency }} · <span class="num">{{ $i->duration_days }}</span> {{ __('clinic.rx.days') }}</li>@endforeach</ul>
                    </div>
                @empty<div class="empty">{{ __('clinic.ui.empty') }}</div>@endforelse
            </div>

        @elseif ($tab === 'labs' && $clinical)
            <div class="tablewrap"><table>
                <thead><tr><th>{{ __('clinic.ui.test_name') }}</th><th>{{ __('clinic.ui.type') }}</th><th>{{ __('clinic.ui.doctor') }}</th><th>{{ __('clinic.ui.date') }}</th><th>{{ __('clinic.ui.status') }}</th><th></th></tr></thead>
                <tbody>@forelse ($this->labs as $l)
                    <tr><td class="font-semibold">{{ $l->test_name }}@if ($l->result)<div class="sub">{{ \Illuminate\Support\Str::limit($l->result, 120) }}</div>@endif</td><td>{{ __('clinic.ui.'.$l->type) }}</td><td>{{ $l->doctor->name }}</td><td class="num">{{ $l->created_at->format('Y-m-d') }}</td>
                        <td><span class="badge badge--{{ $l->status === 'resulted' ? 'ok' : 'warn' }}">{{ __('clinic.ui.'.$l->status) }}</span></td>
                        <td>@if ($l->attachment_path)<a class="btn btn--sm" href="{{ route('labs.attachment', $l) }}"><x-icon name="download" class="size-4" /></a>@endif</td></tr>
                @empty<tr><td colspan="6" class="empty">{{ __('clinic.ui.empty') }}</td></tr>@endforelse</tbody>
            </table></div>

        @elseif ($tab === 'attachments' && $clinical)
            @can('attach', $p)
                <div class="mb-4 grid gap-3 rounded-md border border-dashed border-slate-300 p-4 md:grid-cols-[1fr_1fr_auto] md:items-end dark:border-slate-700">
                    <div class="field"><label for="at">{{ __('clinic.ui.title') }}</label><input id="at" class="input" wire:model="attTitle" placeholder="{{ __('clinic.ui.att_hint') }}">@error('attTitle')<div class="err">{{ $message }}</div>@enderror</div>
                    <div class="field"><label for="af">{{ __('clinic.ui.attachment') }}</label><input id="af" type="file" class="input py-1.5" wire:model="attFile" accept=".pdf,.jpg,.jpeg,.png">@error('attFile')<div class="err">{{ $message }}</div>@enderror</div>
                    <button class="btn btn--primary" wire:click="upload" wire:loading.attr="disabled" wire:target="upload,attFile"><x-icon name="upload" />{{ __('clinic.ui.upload') }}</button>
                </div>
            @endcan
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($this->attachments as $f)
                    <div class="feature-card" wire:key="att-{{ $f->id }}">
                        <span class="feature-card__i"><x-icon :name="str_contains((string) $f->mime, 'pdf') ? 'file-text' : 'scan'" /></span>
                        <span class="min-w-0 grow"><span class="feature-card__t block truncate">{{ $f->title }}</span><span class="feature-card__d block num">{{ $f->created_at->format('Y-m-d') }} · {{ $f->size_kb }} KB · {{ $f->uploader?->name }}</span></span>
                        <span class="flex flex-col gap-1">
                            <a class="btn btn--sm" href="{{ route('patients.attachment', [$p, $f]) }}" aria-label="{{ __('clinic.ui.download') }}"><x-icon name="download" class="size-4" /></a>
                            @can('attach', $p)<button class="btn btn--sm btn--danger" type="button" aria-label="{{ __('clinic.ui.delete') }}" @click="confirmThen(@js(__('clinic.confirm.delete_attachment')), () => $wire.removeAttachment({{ $f->id }}), @js($labels))"><x-icon name="trash" class="size-4" /></button>@endcan
                        </span>
                    </div>
                @empty<div class="empty sm:col-span-3"><x-icon name="paperclip" class="size-9 text-slate-300 dark:text-slate-600" />{{ __('clinic.ui.empty') }}</div>@endforelse
            </div>

        @elseif ($tab === 'invoices')
            <div class="tablewrap"><table>
                <thead><tr><th>{{ __('clinic.ui.invoice') }}</th><th>{{ __('clinic.ui.date') }}</th><th>{{ __('clinic.ui.total') }}</th><th>{{ __('clinic.ui.paid') }}</th><th>{{ __('clinic.ui.status') }}</th><th></th></tr></thead>
                <tbody>@forelse ($this->invoices as $i)
                    <tr><td class="num">{{ $i->number }}</td><td class="num">{{ $i->created_at->format('Y-m-d') }}</td><td class="num">{{ $i->total }}</td><td class="num">{{ $i->paid }}</td>
                        <td><span class="badge badge--{{ $i->statusTone() }}">{{ __('clinic.inv.'.$i->status) }}</span></td>
                        <td><a class="btn btn--sm" target="_blank" href="{{ route('invoices.print', $i) }}"><x-icon name="printer" class="size-4" /></a></td></tr>
                @empty<tr><td colspan="6" class="empty">{{ __('clinic.ui.empty') }}</td></tr>@endforelse</tbody>
            </table></div>
        @endif
        </div>
    </section>
</div>

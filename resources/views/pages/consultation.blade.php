@use('App\Enums\AppointmentStatus', 'S')
@php $labels = ['title' => __('clinic.ui.confirm_title'), 'yes' => __('clinic.ui.yes'), 'no' => __('clinic.ui.no'), 'tone' => 'info']; @endphp
<div class="stack-lg">
@if (! $appointmentId)
    {{-- ================= Queue picker ================= --}}
    <x-page-header :title="__('clinic.nav.consultation')" :subtitle="__('clinic.hub.consultation')" icon="stethoscope" />

    <div class="feature-grid">
        <x-feature-card icon="clipboard" :title="__('clinic.feat.note')" :desc="__('clinic.feat.note_d')" />
        <x-feature-card icon="pill" :title="__('clinic.feat.rx')" :desc="__('clinic.feat.rx_d')" />
        <x-feature-card icon="flask" :title="__('clinic.feat.orders')" :desc="__('clinic.feat.orders_d')" :href="route('lab')" />
        <x-feature-card icon="printer" :title="__('clinic.feat.print')" :desc="__('clinic.feat.print_d')" />
    </div>

    <section class="card">
        <div class="card__h"><h2>{{ __('clinic.ui.my_queue') }}</h2><span class="sub num">{{ today()->format('Y-m-d') }}</span></div>
        <div class="tablewrap"><table>
            <thead><tr><th>{{ __('clinic.ui.token') }}</th><th>{{ __('clinic.ui.patient') }}</th><th>{{ __('clinic.ui.doctor') }}</th><th>{{ __('clinic.ui.time') }}</th><th>{{ __('clinic.ui.status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($this->queue as $q)
                <tr wire:key="cq-{{ $q->id }}">
                    <td><span class="tok num">{{ $q->token_number }}</span></td>
                    <td class="font-semibold">{{ $q->patient->name }}<div class="sub num">{{ $q->patient->file_number }}</div></td>
                    <td>{{ $q->doctor->name }}</td>
                    <td class="num">{{ $q->time_label }}</td>
                    <td><span class="badge badge--{{ $q->status->tone() }}">{{ $q->status->label() }}</span></td>
                    <td class="text-end">
                        @if (in_array($q->status, [S::CheckedIn, S::InProgress], true))
                            <a class="btn btn--sm btn--primary" href="{{ route('consultation', $q->id) }}"><x-icon name="stethoscope" class="size-4" />{{ __('clinic.ui.open_consultation') }}</a>
                        @else
                            <span class="sub">{{ __('clinic.ui.not_arrived') }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><x-icon name="armchair" class="size-9 text-slate-300 dark:text-slate-600" />{{ __('clinic.ui.no_active') }}</div></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
@else
    @php $a = $this->appointment; $p = $a->patient; $open = in_array($a->status, [S::CheckedIn, S::InProgress], true); @endphp
    <div class="page-h">
        <div class="flex items-center gap-3">
            <a href="{{ route('consultation') }}" class="iconbtn" aria-label="{{ __('clinic.ui.back') }}"><x-icon :name="app()->getLocale() === 'ar' ? 'chevron-right' : 'chevron-left'" /></a>
            <div><h1>{{ $p->name }}</h1><p class="num">{{ $p->file_number }} · #{{ $a->token_number }} · {{ $a->time_label }} · {{ $a->visit_type->label() }}</p></div>
            <span class="badge badge--{{ $a->status->tone() }}">{{ $a->status->label() }}</span>
        </div>
        <div class="row">
            @if ($a->status === S::CheckedIn)
                <button class="btn btn--primary" wire:click="start"><x-icon name="play" />{{ __('clinic.ui.start_visit') }}</button>
            @elseif ($a->status === S::InProgress)
                <button class="btn btn--primary" type="button" @click="confirmThen(@js(__('clinic.confirm.complete')), () => $wire.finish(), @js($labels))"><x-icon name="check-circle" />{{ __('clinic.ui.complete') }}</button>
            @endif
        </div>
    </div>
    @error('action')<div class="alert alert--bad" role="alert"><x-icon name="alert-circle" />{{ $message }}</div>@enderror

    <div class="grid items-start gap-5 lg:grid-cols-[320px_minmax(0,1fr)]">
        {{-- ================= Side: patient summary (sticky) ================= --}}
        <aside class="stack lg:sticky lg:top-20">
            <section class="card">
                <div class="card__b">
                    <div class="flex items-center gap-3">
                        <span class="avatar size-12 text-lg">{{ mb_substr($p->name, 0, 1) }}</span>
                        <div class="min-w-0"><div class="font-semibold">{{ $p->name }}</div><div class="sub num">{{ $p->phone }}</div></div>
                    </div>
                    <dl class="kv text-[13px]">
                        <dt>{{ __('clinic.ui.age') }}</dt><dd class="num">{{ $p->age ?? '—' }} {{ __('clinic.ui.years') }}</dd>
                        <dt>{{ __('clinic.ui.gender') }}</dt><dd>{{ $p->gender ? __('clinic.ui.'.$p->gender) : '—' }}</dd>
                        <dt>{{ __('clinic.ui.blood_type') }}</dt><dd class="num">{{ $p->blood_type ?: '—' }}</dd>
                        <dt>{{ __('clinic.ui.insurance') }}</dt><dd>{{ $p->insuranceCompany?->name ?? __('clinic.ui.no_insurance') }}</dd>
                    </dl>
                    <div class="stack">
                        <div class="alert {{ filled($p->allergies) ? 'alert--bad' : 'alert--ok' }}" role="{{ filled($p->allergies) ? 'alert' : 'note' }}">
                            <x-icon name="alert" class="size-4 mt-0.5" /><span><strong>{{ __('clinic.ui.allergy') }}:</strong> {{ $p->allergies ?: __('clinic.ui.none_known') }}</span></div>
                        <div class="alert {{ filled($p->chronic_conditions) ? 'alert--warn' : 'alert--info' }}">
                            <x-icon name="heart-pulse" class="size-4 mt-0.5" /><span><strong>{{ __('clinic.ui.chronic') }}:</strong> {{ $p->chronic_conditions ?: __('clinic.ui.none_known') }}</span></div>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card__h"><h2>{{ __('clinic.ui.vitals') }}</h2>
                    @if ($open)<button class="btn btn--sm" type="button" @click="Livewire.dispatch('open-visit-chart', { appointmentId: {{ $a->id }} })"><x-icon name="plus" class="size-4" />{{ __('clinic.ui.record') }}</button>@endif
                </div>
                @if ($v = $this->vitals->first())
                    <div class="grid grid-cols-2 gap-px bg-slate-200 dark:bg-slate-800">
                        @foreach ([['activity', 'bp', $v->blood_pressure, 'mmHg'], ['heart-pulse', 'hr', $v->heart_rate, 'bpm'], ['thermometer', 'temp', $v->temperature, '°C'], ['droplet', 'sugar', $v->blood_sugar, 'mg/dL'], ['gauge', 'spo2', $v->spo2, '%'], ['scale', 'weight', $v->weight, 'kg']] as [$ic, $k, $val, $unit])
                            <div class="bg-white p-3 dark:bg-slate-900">
                                <div class="sub flex items-center gap-1"><x-icon :name="$ic" class="size-3.5" />{{ __('clinic.ui.'.$k) }}</div>
                                <div class="font-semibold num">{{ $val ?? '—' }} <span class="sub">{{ $val ? $unit : '' }}</span></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="sub px-4 py-2 num">{{ $v->created_at->format('Y-m-d H:i') }}</div>
                @else
                    <div class="empty py-5">{{ __('clinic.ui.no_vitals') }}</div>
                @endif
            </section>

            <section class="card">
                <div class="card__h"><h2>{{ __('clinic.ui.last_visits') }}</h2>
                    @can('view', $p)<a class="btn btn--sm btn--ghost" href="{{ route('patients.show', $p) }}">{{ __('clinic.ui.full_file') }}<x-icon name="arrow-right" class="size-4 rtl:rotate-180" /></a>@endcan
                </div>
                <ul class="qlist">
                    @forelse ($this->history as $h)
                        <li class="block">
                            <div class="flex justify-between"><span class="font-semibold num">{{ $h->appointment_date->format('Y-m-d') }}</span><span class="sub">{{ $h->doctor->name }}</span></div>
                            @forelse ($h->records as $r)<div class="sub">{{ $r->diagnosis }} @if ($r->icd_code)<span class="chip num">{{ $r->icd_code }}</span>@endif</div>@empty<div class="sub">—</div>@endforelse
                        </li>
                    @empty
                        <li class="sub">{{ __('clinic.ui.first_visit') }}</li>
                    @endforelse
                </ul>
            </section>
        </aside>

        {{-- ================= Main: note, prescription, orders ================= --}}
        <div class="stack-lg" x-data="{ tab: 'note' }">
            <div class="seg self-start" role="tablist">
                <button type="button" :aria-pressed="tab === 'note'" @click="tab = 'note'">{{ __('clinic.feat.note') }}</button>
                <button type="button" :aria-pressed="tab === 'rx'" @click="tab = 'rx'">{{ __('clinic.feat.rx') }} <span class="num">({{ $this->prescriptions->count() }})</span></button>
                <button type="button" :aria-pressed="tab === 'orders'" @click="tab = 'orders'">{{ __('clinic.feat.orders') }} <span class="num">({{ $this->labs->count() }})</span></button>
            </div>

            {{-- Clinical note --}}
            <section class="card" x-show="tab === 'note'">
                <div class="card__h"><h2 class="flex items-center gap-2"><x-icon name="clipboard" class="size-5 text-primary-600" />{{ __('clinic.feat.note') }}</h2></div>
                @if ($open)
                <div class="form">
                    <div class="field full"><label for="n-c">{{ __('clinic.ui.complaint') }}</label><textarea id="n-c" class="input" rows="2" wire:model="note.complaint"></textarea>@error('note.complaint')<div class="err">{{ $message }}</div>@enderror</div>
                    <div class="field full"><label for="n-e">{{ __('clinic.ui.examination') }}</label><textarea id="n-e" class="input" rows="3" wire:model="note.examination"></textarea>@error('note.examination')<div class="err">{{ $message }}</div>@enderror</div>
                    <div class="field"><label for="n-d">{{ __('clinic.ui.diagnosis') }} *</label><input id="n-d" class="input" wire:model="note.diagnosis">@error('note.diagnosis')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
                    <div class="field"><label for="n-i">{{ __('clinic.ui.icd') }}</label><input id="n-i" class="input num" dir="ltr" placeholder="J06.9" wire:model="note.icd_code">@error('note.icd_code')<div class="err">{{ $message }}</div>@enderror</div>
                    <div class="field full"><label for="n-n">{{ __('clinic.ui.clin_notes') }}</label><textarea id="n-n" class="input" rows="2" wire:model="note.notes"></textarea></div>
                    <div class="full row justify-end"><button class="btn btn--primary" wire:click="saveNote" wire:loading.attr="disabled"><x-icon name="check" />{{ __('clinic.ui.save_note') }}</button></div>
                </div>
                @endif
                <ul class="qlist">
                    @forelse ($this->records as $r)
                        <li class="block" wire:key="rec-{{ $r->id }}">
                            <div class="font-semibold">{{ $r->diagnosis }} @if ($r->icd_code)<span class="chip num">{{ $r->icd_code }}</span>@endif</div>
                            @if ($r->complaint)<div class="sub"><strong>{{ __('clinic.ui.complaint') }}:</strong> {{ $r->complaint }}</div>@endif
                            @if ($r->examination)<div class="sub"><strong>{{ __('clinic.ui.examination') }}:</strong> {{ $r->examination }}</div>@endif
                            @if ($r->notes)<div class="sub">{{ $r->notes }}</div>@endif
                        </li>
                    @empty
                        @unless ($open)<li class="sub">{{ __('clinic.ui.empty') }}</li>@endunless
                    @endforelse
                </ul>
            </section>

            {{-- E-prescription with drug autocomplete --}}
            <section class="card" x-show="tab === 'rx'" x-cloak>
                <div class="card__h"><h2 class="flex items-center gap-2"><x-icon name="pill" class="size-5 text-primary-600" />{{ __('clinic.feat.rx') }}</h2>
                    <select class="select h-9" wire:model="language" aria-label="{{ __('clinic.ui.language_label') }}"><option value="ar">العربية</option><option value="en">English</option></select>
                </div>
                @if ($open)
                <div class="card__b stack">
                    <div class="relative">
                        <div class="search max-w-none">
                            <x-icon name="search" />
                            <input type="search" wire:model.live.debounce.200ms="medSearch" placeholder="{{ __('clinic.ui.search_drug') }}" aria-label="{{ __('clinic.ui.search_drug') }}" autocomplete="off">
                        </div>
                        @if ($this->medResults->isNotEmpty())
                            <div class="search__pop" role="listbox">
                                @foreach ($this->medResults as $m)
                                    <button type="button" role="option" wire:click="addMedicine({{ $m->id }})">
                                        <span><strong>{{ $m->name }}</strong> <span class="sub">{{ $m->strength }} · {{ $m->form }}</span><br><span class="sub">{{ $m->generic_name }}</span></span>
                                        <x-icon name="plus" class="size-4 text-primary-600" />
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if ($this->conflicts->isNotEmpty())
                        <div class="alert alert--bad" role="alert"><x-icon name="alert" /><div>{{ __('clinic.rx.alert', ['names' => $this->conflicts->pluck('name')->join(', ')]) }}
                            <label class="mt-1 flex items-center gap-2 font-normal"><input type="checkbox" wire:model="acknowledged" class="size-4 accent-rose-600"> {{ __('clinic.ui.ack') }}</label></div></div>
                    @endif
                    @error('items')<div class="alert alert--bad" role="alert">{{ $message }}</div>@enderror

                    @if ($items)
                        <div class="tablewrap rounded-md border border-slate-200 dark:border-slate-800"><table>
                            <thead><tr><th>{{ __('clinic.rx.medicine') }}</th><th>{{ __('clinic.rx.dose') }}</th><th>{{ __('clinic.rx.frequency') }}</th><th>{{ __('clinic.rx.days') }}</th><th>{{ __('clinic.rx.instructions') }}</th><th></th></tr></thead>
                            <tbody>
                            @foreach ($items as $i => $it)
                                <tr wire:key="rxl-{{ $i }}-{{ $it['medicine_id'] }}">
                                    <td class="font-semibold">{{ $it['name'] }}</td>
                                    <td><input class="input h-9 w-28" wire:model="items.{{ $i }}.dose" placeholder="1 tab">@error("items.$i.dose")<div class="err">{{ $message }}</div>@enderror</td>
                                    <td><input class="input h-9 w-32" wire:model="items.{{ $i }}.frequency" placeholder="{{ __('clinic.ui.freq_hint') }}">@error("items.$i.frequency")<div class="err">{{ $message }}</div>@enderror</td>
                                    <td><input class="input h-9 w-20 num" type="number" min="1" max="365" wire:model="items.{{ $i }}.duration_days"></td>
                                    <td><input class="input h-9 w-40" wire:model="items.{{ $i }}.instructions" placeholder="{{ __('clinic.ui.instr_hint') }}"></td>
                                    <td><button class="iconbtn size-8 text-rose-600" wire:click="removeItem({{ $i }})" aria-label="{{ __('clinic.ui.remove') }}"><x-icon name="trash" class="size-4" /></button></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table></div>
                        <div class="field"><label for="rxn">{{ __('clinic.ui.notes') }}</label><textarea id="rxn" class="input" rows="2" wire:model="rxNotes"></textarea></div>
                        <div class="row justify-end"><button class="btn btn--primary" wire:click="issue" wire:loading.attr="disabled"><x-icon name="send" />{{ __('clinic.ui.issue') }}</button></div>
                    @else
                        <div class="empty py-4"><x-icon name="pill" class="size-8 text-slate-300 dark:text-slate-600" />{{ __('clinic.ui.rx_empty') }}</div>
                    @endif
                </div>
                @endif
                <ul class="qlist">
                    @foreach ($this->prescriptions as $rx)
                        <li class="justify-between" wire:key="rx-{{ $rx->id }}">
                            <span><strong class="num">RX-{{ str_pad($rx->id, 6, '0', STR_PAD_LEFT) }}</strong> <span class="sub">{{ $rx->items->map(fn ($i) => $i->medicine->name)->join('، ') }}</span></span>
                            <span class="row">
                                <a class="btn btn--sm" target="_blank" href="{{ route('prescriptions.print', $rx) }}"><x-icon name="printer" class="size-4" />A5</a>
                                <a class="btn btn--sm" target="_blank" href="{{ route('prescriptions.print', [$rx, 'size' => 'a4']) }}">A4</a>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Lab & radiology orders --}}
            <section class="card" x-show="tab === 'orders'" x-cloak>
                <div class="card__h"><h2 class="flex items-center gap-2"><x-icon name="flask" class="size-5 text-primary-600" />{{ __('clinic.feat.orders') }}</h2></div>
                @if ($open)
                <div class="form">
                    <div class="field"><label for="lt">{{ __('clinic.ui.type') }}</label>
                        <select id="lt" class="select" wire:model="labType"><option value="lab">{{ __('clinic.ui.lab') }}</option><option value="radiology">{{ __('clinic.ui.radiology') }}</option></select></div>
                    <div class="field"><label for="tn">{{ __('clinic.ui.test_name') }}</label>
                        <input id="tn" class="input" list="tests" maxlength="150" wire:model="testName" placeholder="CBC / X-Ray Chest">
                        <datalist id="tests">@foreach ($this->testSuggestions as $t)<option value="{{ $t->name }}">@endforeach</datalist>
                        @error('testName')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
                    <div class="full row justify-end"><button class="btn btn--primary" wire:click="requestLab" wire:loading.attr="disabled"><x-icon name="plus" />{{ __('clinic.ui.request_lab') }}</button></div>
                </div>
                @endif
                <ul class="qlist">
                    @forelse ($this->labs as $l)
                        <li class="justify-between" wire:key="lab-{{ $l->id }}">
                            <span class="flex items-center gap-2"><x-icon :name="$l->type === 'radiology' ? 'scan' : 'flask'" class="size-4 text-slate-400" />{{ $l->test_name }}</span>
                            <span class="row">
                                <span class="badge badge--{{ $l->status === 'resulted' ? 'ok' : 'warn' }}">{{ __('clinic.ui.'.$l->status) }}</span>
                                @if ($l->attachment_path)<a class="btn btn--sm" href="{{ route('labs.attachment', $l) }}"><x-icon name="download" class="size-4" /></a>@endif
                            </span>
                        </li>
                    @empty
                        <li class="sub">{{ __('clinic.ui.empty') }}</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endif
</div>

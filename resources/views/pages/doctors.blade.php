@php
    $can = auth()->user()->can('catalog.manage');
    $labels = ['title' => __('clinic.ui.confirm_title'), 'yes' => __('clinic.ui.yes'), 'no' => __('clinic.ui.no'), 'tone' => 'info'];
    $toggle = fn ($type, $m) => "confirmThen(".\Illuminate\Support\Js::from(__('clinic.confirm.toggle')).", () => \$wire.toggle('$type', {$m->id}), ".\Illuminate\Support\Js::from($labels).")";
    $cur = __('clinic.kpi.currency');
@endphp
<div class="stack-lg">
    <x-page-header :title="__('clinic.nav.doctors')" :subtitle="__('clinic.hub.doctors')" icon="building">
        @if ($can)
            @if ($tab === 'services')<button class="btn btn--primary" wire:click="edit('service')"><x-icon name="plus" />{{ __('clinic.ui.add_service') }}</button>@endif
            @if ($tab === 'specialties')<button class="btn btn--primary" wire:click="edit('specialty')"><x-icon name="plus" />{{ __('clinic.ui.add_specialty') }}</button>@endif
            @if ($tab === 'clinics')<button class="btn btn--primary" wire:click="edit('clinic')"><x-icon name="plus" />{{ __('clinic.ui.add_clinic') }}</button>@endif
            @if ($tab === 'doctors')<a class="btn btn--primary" href="{{ route('users') }}"><x-icon name="user-plus" />{{ __('clinic.ui.add_doctor') }}</a>@endif
        @endif
    </x-page-header>

    <div class="feature-grid">
        <x-feature-card icon="stethoscope" :title="__('clinic.feat.doctors')" :desc="__('clinic.feat.doctors_d')" :meta="$this->doctors->count()" wire:click="setTab('doctors')" :active="$tab === 'doctors'" />
        <x-feature-card icon="briefcase" :title="__('clinic.feat.services')" :desc="__('clinic.feat.services_d')" wire:click="setTab('services')" :active="$tab === 'services'" />
        <x-feature-card icon="layers" :title="__('clinic.feat.specialties')" :desc="__('clinic.feat.specialties_d')" :meta="$this->specialties->count()" wire:click="setTab('specialties')" :active="$tab === 'specialties'" />
        <x-feature-card icon="building" :title="__('clinic.feat.clinics')" :desc="__('clinic.feat.clinics_d')" :meta="$this->clinics->count()" wire:click="setTab('clinics')" :active="$tab === 'clinics'" />
    </div>

    <section class="card">
    @if ($tab === 'doctors')
        <div class="tablewrap"><table>
            <thead><tr><th>{{ __('clinic.ui.doctor') }}</th><th>{{ __('clinic.ui.clinic') }}</th><th>{{ __('clinic.ui.schedule_hours') }}</th><th>{{ __('clinic.ui.consultation_fee') }}</th><th>{{ __('clinic.ui.follow_up_fee') }}</th><th>{{ __('clinic.ui.today_visits') }}</th><th>{{ __('clinic.ui.status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($this->doctors as $d)
                @php $h = $d->working_hours ?: config('clinic.working_hours'); @endphp
                <tr wire:key="d-{{ $d->id }}">
                    <td><div class="flex items-center gap-2.5"><span class="avatar">{{ mb_substr((string) $d->name, 0, 1) }}</span><div><strong>{{ $d->name }}</strong><div class="sub">{{ $d->specialty }}</div></div></div></td>
                    <td>{{ $d->clinic->name }}</td>
                    <td class="num">{{ $h['start'] }}–{{ $h['end'] }} <span class="sub">· {{ $d->slot_minutes }}′</span></td>
                    <td class="num">{{ $d->consultation_fee ? number_format($d->consultation_fee).' '.$cur : __('clinic.ui.default') }}</td>
                    <td class="num">{{ $d->follow_up_fee !== null ? number_format($d->follow_up_fee).' '.$cur : __('clinic.ui.default') }} <span class="sub">/ {{ $d->follow_up_days }}{{ __('clinic.ui.days_short') }}</span></td>
                    <td class="num">{{ $d->today_count }}</td>
                    <td><span class="badge badge--{{ $d->is_active ? 'ok' : 'muted' }}">{{ $d->is_active ? __('clinic.ui.active') : __('clinic.ui.inactive') }}</span></td>
                    <td>@if ($can)<div class="rowact justify-end">
                        <button class="btn btn--sm" wire:click="edit('doctor', {{ $d->id }})"><x-icon name="pencil" class="size-4" />{{ __('clinic.ui.edit') }}</button>
                        <button class="btn btn--sm" type="button" @click="{{ $toggle('doctor', $d) }}">{{ $d->is_active ? __('clinic.ui.disable') : __('clinic.ui.enable') }}</button>
                    </div>@endif</td>
                </tr>
            @empty<tr><td colspan="8"><div class="empty">{{ __('clinic.ui.empty') }}</div></td></tr>@endforelse
            </tbody></table></div>

    @elseif ($tab === 'services')
        <div class="tablewrap"><table>
            <thead><tr><th>{{ __('clinic.ui.code') }}</th><th>{{ __('clinic.ui.service') }}</th><th>{{ __('clinic.ui.category') }}</th><th>{{ __('clinic.ui.clinic') }}</th><th>{{ __('clinic.ui.price') }}</th><th>{{ __('clinic.ui.status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($this->services as $s)
                <tr wire:key="s-{{ $s->id }}">
                    <td class="num">{{ $s->code }}</td><td class="font-semibold">{{ $s->name }}</td>
                    <td><span class="chip">{{ __('clinic.svc.'.$s->category) }}</span></td><td>{{ $s->clinic?->name ?? __('clinic.ui.all') }}</td>
                    <td class="num">{{ number_format($s->price, 2) }} {{ $cur }}</td>
                    <td><span class="badge badge--{{ $s->is_active ? 'ok' : 'muted' }}">{{ $s->is_active ? __('clinic.ui.active') : __('clinic.ui.inactive') }}</span></td>
                    <td>@if ($can)<div class="rowact justify-end">
                        <button class="btn btn--sm" wire:click="edit('service', {{ $s->id }})"><x-icon name="pencil" class="size-4" /></button>
                        <button class="btn btn--sm" type="button" @click="{{ $toggle('service', $s) }}">{{ $s->is_active ? __('clinic.ui.disable') : __('clinic.ui.enable') }}</button>
                    </div>@endif</td>
                </tr>
            @empty<tr><td colspan="7"><div class="empty"><x-icon name="briefcase" class="size-9 text-slate-300 dark:text-slate-600" />{{ __('clinic.ui.empty') }}</div></td></tr>@endforelse
            </tbody></table></div>
        @if ($this->services->hasPages())<div class="simple-pager"><button class="btn btn--sm" wire:click="previousPage" @disabled($this->services->onFirstPage())>{{ __('clinic.ui.prev') }}</button><button class="btn btn--sm" wire:click="nextPage" @disabled(! $this->services->hasMorePages())>{{ __('clinic.ui.next') }}</button></div>@endif

    @elseif ($tab === 'specialties')
        <div class="tablewrap"><table>
            <thead><tr><th>{{ __('clinic.ui.name_ar') }}</th><th>{{ __('clinic.ui.name_en_req') }}</th><th>{{ __('clinic.feat.doctors') }}</th><th>{{ __('clinic.ui.status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($this->specialties as $sp)
                <tr wire:key="sp-{{ $sp->id }}"><td>{{ $sp->name_ar }}</td><td>{{ $sp->name_en }}</td><td class="num">{{ $sp->doctors_count }}</td>
                    <td><span class="badge badge--{{ $sp->is_active ? 'ok' : 'muted' }}">{{ $sp->is_active ? __('clinic.ui.active') : __('clinic.ui.inactive') }}</span></td>
                    <td>@if ($can)<div class="rowact justify-end"><button class="btn btn--sm" wire:click="edit('specialty', {{ $sp->id }})"><x-icon name="pencil" class="size-4" /></button>
                        <button class="btn btn--sm" type="button" @click="{{ $toggle('specialty', $sp) }}">{{ $sp->is_active ? __('clinic.ui.disable') : __('clinic.ui.enable') }}</button></div>@endif</td></tr>
            @empty<tr><td colspan="5"><div class="empty">{{ __('clinic.ui.empty') }}</div></td></tr>@endforelse
            </tbody></table></div>

    @else
        <div class="tablewrap"><table>
            <thead><tr><th>{{ __('clinic.ui.name_ar') }}</th><th>{{ __('clinic.ui.name_en_req') }}</th><th>{{ __('clinic.ui.branch') }}</th><th>{{ __('clinic.feat.doctors') }}</th><th>{{ __('clinic.ui.status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($this->clinics as $c)
                <tr wire:key="c-{{ $c->id }}"><td>{{ $c->name_ar }}</td><td>{{ $c->name_en }}</td><td>{{ $c->branch->name }}</td><td class="num">{{ $c->doctors_count }}</td>
                    <td><span class="badge badge--{{ $c->is_active ? 'ok' : 'muted' }}">{{ $c->is_active ? __('clinic.ui.active') : __('clinic.ui.inactive') }}</span></td>
                    <td>@if ($can)<div class="rowact justify-end"><button class="btn btn--sm" wire:click="edit('clinic', {{ $c->id }})"><x-icon name="pencil" class="size-4" /></button>
                        <button class="btn btn--sm" type="button" @click="{{ $toggle('clinic', $c) }}">{{ $c->is_active ? __('clinic.ui.disable') : __('clinic.ui.enable') }}</button></div>@endif</td></tr>
            @empty<tr><td colspan="6"><div class="empty">{{ __('clinic.ui.empty') }}</div></td></tr>@endforelse
            </tbody></table></div>
    @endif
    </section>

    @if ($editing)
        <div class="scrim" wire:click="cancel"></div>
        <div class="modal" role="dialog" aria-modal="true" @keydown.escape.window="$wire.cancel()"><div class="modal__box w-[min(640px,100%)]">
            <div class="card__h"><h2>{{ __('clinic.ui.edit_'.$editing) }}</h2><button class="iconbtn" wire:click="cancel" aria-label="{{ __('clinic.ui.close') }}"><x-icon name="x" /></button></div>
            <div class="form">
            @if ($editing === 'doctor')
                <div class="field"><label>{{ __('clinic.ui.clinic') }}</label><select class="select" wire:model="form.clinic_id">@foreach ($this->clinics as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>@error('form.clinic_id')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.specialty') }}</label><select class="select" wire:model="form.specialty_id"><option value="">—</option>@foreach ($this->specialties as $sp)<option value="{{ $sp->id }}">{{ $sp->name }}</option>@endforeach</select></div>
                <div class="field"><label>{{ __('clinic.ui.shift_start') }}</label><input type="time" class="input" wire:model="form.start">@error('form.start')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.shift_end') }}</label><input type="time" class="input" wire:model="form.end">@error('form.end')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.slot_minutes') }}</label><input type="number" class="input num" wire:model="form.slot_minutes">@error('form.slot_minutes')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.commission') }} %</label><input type="number" step="0.5" class="input num" wire:model="form.commission_rate">@error('form.commission_rate')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.consultation_fee') }}</label><input type="number" step="0.01" class="input num" wire:model="form.consultation_fee" placeholder="{{ __('clinic.ui.default') }}"><div class="hint">{{ __('clinic.ui.fee_hint') }}</div>@error('form.consultation_fee')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.follow_up_fee') }}</label><input type="number" step="0.01" class="input num" wire:model="form.follow_up_fee" placeholder="{{ __('clinic.ui.default') }}"><div class="hint">{{ __('clinic.ui.follow_up_hint') }}</div>@error('form.follow_up_fee')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.follow_up_days') }}</label><input type="number" class="input num" wire:model="form.follow_up_days">@error('form.follow_up_days')<div class="err">{{ $message }}</div>@enderror</div>
            @elseif ($editing === 'service')
                <div class="field"><label>{{ __('clinic.ui.code') }}</label><input class="input num" dir="ltr" wire:model="form.code">@error('form.code')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.category') }}</label><select class="select" wire:model="form.category">@foreach (\App\Models\Service::CATEGORIES as $cat)<option value="{{ $cat }}">{{ __('clinic.svc.'.$cat) }}</option>@endforeach</select></div>
                <div class="field"><label>{{ __('clinic.ui.name_ar') }}</label><input class="input" wire:model="form.name_ar">@error('form.name_ar')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.name_en_req') }}</label><input class="input" dir="ltr" wire:model="form.name_en">@error('form.name_en')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.clinic') }}</label><select class="select" wire:model="form.clinic_id"><option value="">{{ __('clinic.ui.all') }}</option>@foreach ($this->clinics as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                <div class="field"><label>{{ __('clinic.ui.price') }}</label><input type="number" step="0.01" class="input num" wire:model="form.price">@error('form.price')<div class="err">{{ $message }}</div>@enderror</div>
            @else
                <div class="field"><label>{{ __('clinic.ui.name_ar') }}</label><input class="input" wire:model="form.name_ar">@error('form.name_ar')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.name_en_req') }}</label><input class="input" dir="ltr" wire:model="form.name_en">@error('form.name_en')<div class="err">{{ $message }}</div>@enderror</div>
                @if ($editing === 'clinic')
                    <div class="field"><label>{{ __('clinic.ui.branch') }}</label><select class="select" wire:model="form.branch_id">@foreach ($this->branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
                @endif
            @endif
                <div class="full row justify-end"><button class="btn" wire:click="cancel">{{ __('clinic.ui.close') }}</button><button class="btn btn--primary" wire:click="save" wire:loading.attr="disabled"><x-icon name="check" />{{ __('clinic.ui.save') }}</button></div>
            </div>
        </div></div>
    @endif
</div>

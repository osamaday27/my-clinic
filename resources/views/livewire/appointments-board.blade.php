@use('App\Enums\AppointmentStatus', 'S')
@php
    $labels = ['title' => __('clinic.ui.confirm_title'), 'yes' => __('clinic.ui.yes'), 'no' => __('clinic.ui.no')];
    $tabs = ['' => __('clinic.ui.all'), 'scheduled' => __('clinic.status.scheduled'), 'checked_in' => __('clinic.status.checked_in'),
        'in_progress' => __('clinic.status.in_progress'), 'completed' => __('clinic.status.completed'), 'cancelled' => __('clinic.status.cancelled')];
    $counts = $this->counts;
@endphp
<div class="{{ $compact ? '' : 'split' }}" wire:poll.15s>
    <section class="card">
        <div class="card__h">
            <h2 class="flex items-center gap-2"><x-icon name="list-checks" class="size-5 text-primary-600" />{{ $compact ? __('clinic.ui.live_queue') : __('clinic.ui.schedule') }} <span class="sub num">{{ $date }}</span></h2>
            <div class="filters">
                @if ($pickDate)
                    <input type="date" class="input h-9" wire:model.live="date" aria-label="{{ __('clinic.ui.date') }}">
                @endif
                @if (! $compact && auth()->user()->role !== \App\Enums\Role::Doctor)
                    <select class="select h-9" wire:model.live="doctorFilter" aria-label="{{ __('clinic.ui.doctor') }}">
                        <option value="">{{ __('clinic.ui.doctor') }}: {{ __('clinic.ui.all') }}</option>
                        @foreach ($this->doctors as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                    </select>
                @endif
            </div>
        </div>

        <div class="tabs" role="tablist" aria-label="{{ __('clinic.ui.status') }}">
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $statusFilter === $key ? 'true' : 'false' }}" wire:click="setStatus('{{ $key }}')">
                    {{ $label }} <span class="ms-1 rounded bg-slate-100 px-1.5 text-[11px] num dark:bg-slate-800">{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </div>

        @error('action')<div class="alert alert--bad m-4" role="alert"><x-icon name="alert-circle" />{{ $message }}</div>@enderror

        <div class="tablewrap">
        <table>
            <thead><tr>
                <th>{{ __('clinic.ui.token') }}</th><th>{{ __('clinic.ui.patient') }}</th><th>{{ __('clinic.ui.doctor') }}</th>
                <th>{{ __('clinic.ui.time') }}</th>@unless ($compact)<th>{{ __('clinic.ui.type') }}</th>@endunless<th>{{ __('clinic.ui.status') }}</th><th class="text-end">{{ __('clinic.ui.actions') }}</th>
            </tr></thead>
            <tbody>
            @forelse ($this->appointments as $a)
                <tr wire:key="appt-{{ $a->id }}">
                    <td><span class="tok num">{{ $a->token_number }}</span></td>
                    <td>
                        <button class="pname" type="button" wire:click="$dispatch('open-patient', { id: {{ $a->patient_id }} })">{{ $a->patient->name }}</button>
                        @if ($a->patient->hasAlerts())<x-icon name="alert" class="size-4 text-rose-600 dark:text-rose-400" label="{{ __('clinic.ui.allergy') }}" />@endif
                        <div class="sub num">{{ $a->patient->file_number }}</div>
                    </td>
                    <td>{{ $a->doctor->name }}<div class="sub">{{ $a->clinic->name }}</div></td>
                    <td class="num">{{ $a->time_label }}</td>
                    @unless ($compact)<td><span class="chip">{{ $a->visit_type->label() }}</span></td>@endunless
                    <td><span class="badge badge--{{ $a->status->tone() }}">{{ $a->status->label() }}</span></td>
                    <td>
                        <div class="rowact justify-end">
                            @can('manage', $a)
                                @if (in_array($a->status, [S::Scheduled, S::Confirmed], true))
                                    <button class="btn btn--sm btn--primary" wire:click="checkIn({{ $a->id }})" wire:loading.attr="disabled"><x-icon name="door" class="size-4" />{{ __('clinic.ui.check_in') }}</button>
                                    @unless ($compact)
                                        <button class="btn btn--sm" wire:click="openReschedule({{ $a->id }})" title="{{ __('clinic.ui.reschedule') }}"><x-icon name="clock" class="size-4" /><span class="hide-m">{{ __('clinic.ui.reschedule') }}</span></button>
                                        <button class="btn btn--sm" type="button" title="{{ __('clinic.status.no_show') }}"
                                            @click="confirmThen(@js(__('clinic.confirm.no_show')), () => $wire.noShow({{ $a->id }}), @js($labels + ['tone' => 'info']))"><x-icon name="calendar-x" class="size-4" /></button>
                                    @endunless
                                @endif
                                @if (in_array($a->status, [S::Scheduled, S::Confirmed, S::CheckedIn], true))
                                    <button class="btn btn--sm btn--danger" type="button" title="{{ __('clinic.ui.cancel') }}"
                                        @click="confirmThen(@js(__('clinic.confirm.cancel')), () => $wire.cancel({{ $a->id }}), @js($labels))"><x-icon name="x" class="size-4" /><span class="hide-m">{{ __('clinic.ui.cancel') }}</span></button>
                                @endif
                            @endcan
                            @can('treat', $a)
                                @if ($a->status === S::CheckedIn)
                                    <button class="btn btn--sm btn--primary" wire:click="start({{ $a->id }})"><x-icon name="play" class="size-4" />{{ __('clinic.ui.start_visit') }}</button>
                                @elseif ($a->status === S::InProgress && auth()->user()->can('consultation.access'))
                                    <a class="btn btn--sm btn--secondary" href="{{ route('consultation', $a) }}"><x-icon name="stethoscope" class="size-4" />{{ __('clinic.ui.open_consultation') }}</a>
                                @endif
                            @endcan
                            @can('chart', $a)
                                @if (in_array($a->status, [S::CheckedIn, S::InProgress], true) && ! auth()->user()->can('treat', $a))
                                    <button class="btn btn--sm" type="button" @click="Livewire.dispatch('open-visit-chart', { appointmentId: {{ $a->id }} })"><x-icon name="heart-pulse" class="size-4" />{{ __('clinic.ui.vitals') }}</button>
                                @endif
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty"><x-icon name="calendar" class="size-9 text-slate-300 dark:text-slate-600" />{{ __('clinic.ui.empty_day') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </section>

    @unless ($compact)
    <aside class="stack">
        <section class="card">
            <div class="card__h"><h2>{{ __('clinic.ui.next_patient') }}</h2></div>
            @if ($a = $this->active)
                <div class="card__b">
                    <div class="row justify-between">
                        <strong class="text-[17px]">{{ $a->patient->name }}</strong>
                        <span class="badge badge--{{ $a->status->tone() }}">{{ $a->status->label() }}</span>
                    </div>
                    <div class="stack mt-3">
                        @if (filled($a->patient->allergies))
                            <div class="alert alert--bad" role="alert"><x-icon name="alert" /><span>{{ __('clinic.ui.allergy') }}: {{ $a->patient->allergies }}</span></div>
                        @endif
                        @if (filled($a->patient->chronic_conditions))
                            <div class="alert alert--warn"><x-icon name="heart-pulse" /><span>{{ __('clinic.ui.chronic') }}: {{ $a->patient->chronic_conditions }}</span></div>
                        @endif
                    </div>
                    <dl class="kv">
                        <dt>{{ __('clinic.ui.age') }}</dt><dd class="num">{{ $a->patient->age ?? '—' }} {{ __('clinic.ui.years') }}</dd>
                        <dt>{{ __('clinic.ui.last_visit') }}</dt><dd class="num">{{ $this->lastVisit ? \Illuminate\Support\Carbon::parse($this->lastVisit)->format('Y-m-d') : '—' }}</dd>
                        <dt>{{ __('clinic.ui.complaint') }}</dt><dd>{{ $a->chief_complaint ?: '—' }}</dd>
                        <dt>{{ __('clinic.ui.doctor') }}</dt><dd>{{ $a->doctor->name }}</dd>
                        <dt>{{ __('clinic.ui.token') }}</dt><dd class="num">#{{ $a->token_number }} · {{ $a->time_label }}</dd>
                    </dl>
                    <div class="rowact">
                        @can('chart', $a)
                            <button class="btn" type="button" @click="Livewire.dispatch('open-visit-chart', { appointmentId: {{ $a->id }} })"><x-icon name="heart-pulse" />{{ __('clinic.ui.vitals') }}</button>
                        @endcan
                        @can('treat', $a)
                            @if ($a->status === S::CheckedIn)
                                <button class="btn btn--primary" wire:click="start({{ $a->id }})"><x-icon name="play" />{{ __('clinic.ui.start_visit') }}</button>
                            @elseif ($a->status === S::InProgress)
                                <a class="btn btn--primary" href="{{ route('consultation', $a) }}"><x-icon name="stethoscope" />{{ __('clinic.ui.open_consultation') }}</a>
                            @endif
                        @endcan
                    </div>
                </div>
            @else
                <div class="empty"><x-icon name="armchair" class="size-9 text-slate-300 dark:text-slate-600" />{{ __('clinic.ui.no_active') }}</div>
            @endif
        </section>

        <section class="card">
            <div class="card__h"><h2>{{ __('clinic.ui.waiting_queue') }}</h2><span class="badge badge--ok num">{{ $this->queue->count() }}</span></div>
            <ul class="qlist">
                @forelse ($this->queue as $q)
                    <li wire:key="q-{{ $q->id }}"><span class="tok num">{{ $q->token_number }}</span>
                        <span class="grow"><strong>{{ $q->patient->name }}</strong><br><span class="sub">{{ $q->doctor->name }}</span></span>
                        <span class="chip num" title="{{ __('clinic.ui.waiting_for') }}"><x-icon name="clock" class="size-3.5" />{{ $q->checked_in_at ? (int) $q->checked_in_at->diffInMinutes(now()) : 0 }}′</span></li>
                @empty
                    <li class="sub">{{ __('clinic.ui.empty') }}</li>
                @endforelse
            </ul>
        </section>
    </aside>
    @endunless

    @if ($rescheduleId)
        <div class="scrim" wire:click="$set('rescheduleId', null)"></div>
        <div class="modal" role="dialog" aria-modal="true"><div class="modal__box w-[min(420px,100%)]">
            <div class="card__h"><h2>{{ __('clinic.ui.reschedule') }}</h2><button class="iconbtn" wire:click="$set('rescheduleId', null)" aria-label="{{ __('clinic.ui.close') }}"><x-icon name="x" /></button></div>
            <div class="stack p-5">
                <div class="field"><label>{{ __('clinic.attributes.appointment_date') }}</label><input type="date" class="input" wire:model="newDate">@error('newDate')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.attributes.start_time') }}</label><input type="time" class="input" wire:model="newTime">@error('newTime')<div class="err">{{ $message }}</div>@enderror
                    @error('start_time')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
                <div class="row justify-end"><button class="btn" wire:click="$set('rescheduleId', null)">{{ __('clinic.ui.close') }}</button>
                    <button class="btn btn--primary" wire:click="saveReschedule">{{ __('clinic.ui.save') }}</button></div>
            </div>
        </div></div>
    @endif
</div>

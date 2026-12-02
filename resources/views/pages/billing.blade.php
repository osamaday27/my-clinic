@php
    $sum = $this->summary;
    $cur = __('clinic.kpi.currency');
    $statuses = ['' => __('clinic.ui.all'), 'unpaid' => __('clinic.inv.unpaid'), 'partial' => __('clinic.inv.partial'), 'paid' => __('clinic.inv.paid'), 'void' => __('clinic.inv.void')];
@endphp
<div class="stack-lg">
    <x-page-header :title="__('clinic.nav.billing')" :subtitle="__('clinic.hub.billing')" icon="receipt">
        @can('create', \App\Models\Invoice::class)
            <button class="btn btn--primary" wire:click="startInvoice"><x-icon name="file-plus" />{{ __('clinic.ui.new_invoice') }}</button>
        @endcan
    </x-page-header>

    @unless ($this->shift)
        @can('treasury.manage')
            <div class="alert alert--warn"><x-icon name="wallet" /><span class="grow">{{ __('clinic.ui.no_shift_hint') }}</span><a class="btn btn--sm" href="{{ route('treasury') }}">{{ __('clinic.ui.open_shift') }}</a></div>
        @endcan
    @endunless

    <div class="feature-grid">
        <x-feature-card icon="file-plus" :title="__('clinic.feat.invoice')" :desc="__('clinic.feat.invoice_d')" :meta="$sum['n']" wire:click="startInvoice" />
        <x-feature-card icon="banknote" :title="__('clinic.feat.collected')" :desc="__('clinic.feat.collected_d')" :meta="number_format($sum['paid'])" />
        <x-feature-card icon="clock" :title="__('clinic.feat.outstanding')" :desc="__('clinic.feat.outstanding_d')" :meta="number_format($sum['open'])" wire:click="$set('status', 'unpaid')" :active="$status === 'unpaid'" />
        <x-feature-card icon="shield-check" :title="__('clinic.nav.insurance')" :desc="__('clinic.feat.claims_d')" :meta="number_format($sum['insurance'])" :href="route('insurance')" />
    </div>

    <section class="card">
        <div class="card__h">
            <div class="seg" role="tablist">
                @foreach ($statuses as $k => $label)
                    <button type="button" :aria-pressed="@js($status === $k)" aria-pressed="{{ $status === $k ? 'true' : 'false' }}" wire:click="$set('status', '{{ $k }}')">{{ $label }}</button>
                @endforeach
            </div>
            <div class="search max-w-xs"><x-icon name="search" /><input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('clinic.ui.search_invoice') }}" aria-label="{{ __('clinic.ui.search_invoice') }}"></div>
        </div>
        <div class="tablewrap"><table>
            <thead><tr><th>{{ __('clinic.ui.invoice') }}</th><th>{{ __('clinic.ui.patient') }}</th><th>{{ __('clinic.ui.subtotal') }}</th><th>{{ __('clinic.ui.insurance_share') }}</th><th>{{ __('clinic.ui.patient_share') }}</th><th>{{ __('clinic.ui.paid') }}</th><th>{{ __('clinic.ui.status') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($this->invoices as $i)
                <tr wire:key="i-{{ $i->id }}" @class(['opacity-60' => $i->isVoid()])>
                    <td><span class="num font-semibold">{{ $i->number }}</span><div class="sub num">{{ $i->created_at->format('Y-m-d H:i') }}</div></td>
                    <td><button class="pname" wire:click="$dispatch('open-patient', { id: {{ $i->patient_id }} })">{{ $i->patient->name }}</button></td>
                    <td class="num">{{ number_format($i->subtotal, 2) }}@if ((float) $i->discount > 0)<div class="sub">−{{ number_format($i->discount, 2) }}</div>@endif</td>
                    <td class="num">{{ number_format($i->insurance_covered, 2) }}</td>
                    <td class="num font-semibold">{{ number_format($i->total, 2) }}</td>
                    <td class="num">{{ number_format($i->paid, 2) }}</td>
                    <td><span class="badge badge--{{ $i->statusTone() }}" @if ($i->void_reason) title="{{ $i->void_reason }}" @endif>{{ __('clinic.inv.'.$i->status) }}</span></td>
                    <td><div class="rowact justify-end">
                        @if (in_array($i->status, ['unpaid', 'partial'], true))
                            @can('pay', $i)<button class="btn btn--sm btn--primary" wire:click="collect({{ $i->id }})"><x-icon name="banknote" class="size-4" />{{ __('clinic.ui.collect') }}</button>@endcan
                        @endif
                        <a class="btn btn--sm" target="_blank" href="{{ route('invoices.print', $i) }}" title="{{ __('clinic.ui.print') }}"><x-icon name="printer" class="size-4" /></a>
                        @if (! $i->isVoid() && (float) $i->paid == 0)
                            @can('void', $i)<button class="btn btn--sm btn--danger" wire:click="openVoid({{ $i->id }})" title="{{ __('clinic.ui.void') }}"><x-icon name="ban" class="size-4" /></button>@endcan
                        @endif
                    </div></td>
                </tr>
            @empty<tr><td colspan="8"><div class="empty"><x-icon name="receipt" class="size-9 text-slate-300 dark:text-slate-600" />{{ __('clinic.ui.empty') }}</div></td></tr>@endforelse
            </tbody></table></div>
        <div class="simple-pager"><button class="btn btn--sm" wire:click="previousPage" @disabled($this->invoices->onFirstPage())>{{ __('clinic.ui.prev') }}</button>
            <button class="btn btn--sm" wire:click="nextPage" @disabled(! $this->invoices->hasMorePages())>{{ __('clinic.ui.next') }}</button></div>
    </section>

    {{-- Collect payment --}}
    @if ($payId)
        <div class="scrim" wire:click="$set('payId', null)"></div>
        <div class="modal" role="dialog" aria-modal="true"><div class="modal__box w-[min(440px,100%)]">
            <div class="card__h"><h2>{{ __('clinic.ui.collect') }}</h2><button class="iconbtn" wire:click="$set('payId', null)" aria-label="{{ __('clinic.ui.close') }}"><x-icon name="x" /></button></div>
            <div class="stack p-5">
                <div class="field"><label>{{ __('clinic.ui.amount') }}</label><input class="input num" wire:model="amount" inputmode="decimal">@error('amount')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.method') }}</label><select class="select" wire:model="method"><option value="cash">{{ __('clinic.ui.cash') }}</option><option value="card">{{ __('clinic.ui.card') }}</option><option value="insurance">{{ __('clinic.ui.insurance_m') }}</option></select></div>
                @if ($this->shift)<div class="sub flex items-center gap-1"><x-icon name="wallet" class="size-4" />{{ __('clinic.ui.linked_shift', ['id' => $this->shift->id]) }}</div>@endif
                <div class="row justify-end"><button class="btn" wire:click="$set('payId', null)">{{ __('clinic.ui.close') }}</button><button class="btn btn--primary" wire:click="pay" wire:loading.attr="disabled"><x-icon name="check" />{{ __('clinic.ui.confirm_payment') }}</button></div>
            </div>
        </div></div>
    @endif

    {{-- Void --}}
    @if ($voidId)
        <div class="scrim" wire:click="$set('voidId', null)"></div>
        <div class="modal" role="alertdialog" aria-modal="true"><div class="modal__box w-[min(460px,100%)] p-6">
            <div class="flex items-start gap-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-lg bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-300"><x-icon name="ban" class="size-6" /></span>
                <div class="grow"><h2 class="text-base font-semibold">{{ __('clinic.ui.void_invoice') }}</h2><p class="sub mt-1">{{ __('clinic.confirm.void') }}</p>
                    <div class="field mt-3"><label for="vr">{{ __('clinic.ui.reason') }}</label><input id="vr" class="input" wire:model="voidReason" maxlength="255">@error('voidReason')<div class="err">{{ $message }}</div>@enderror @error('void')<div class="err" role="alert">{{ $message }}</div>@enderror</div></div>
            </div>
            <div class="mt-5 flex justify-end gap-2"><button class="btn" wire:click="$set('voidId', null)">{{ __('clinic.ui.no') }}</button><button class="btn btn--danger-solid" wire:click="void" wire:loading.attr="disabled">{{ __('clinic.ui.void') }}</button></div>
        </div></div>
    @endif

    {{-- New service invoice --}}
    @if ($creating)
        @php $pv = $this->preview; $sp = $this->selectedPatient; @endphp
        <div class="scrim" wire:click="$set('creating', false)"></div>
        <div class="modal" role="dialog" aria-modal="true" @keydown.escape.window="$wire.set('creating', false)"><div class="modal__box w-[min(820px,100%)]">
            <div class="card__h"><h2>{{ __('clinic.ui.new_invoice') }}</h2><button class="iconbtn" wire:click="$set('creating', false)" aria-label="{{ __('clinic.ui.close') }}"><x-icon name="x" /></button></div>
            <div class="form">
                <div class="field relative">
                    <label>{{ __('clinic.ui.patient') }}</label>
                    @if ($sp)
                        <div class="flex items-center justify-between rounded-md border border-slate-300 px-3 py-2 dark:border-slate-700"><span><strong>{{ $sp->name }}</strong> <span class="sub num">{{ $sp->file_number }}</span>
                            @if ($sp->insuranceCompany)<span class="chip ms-1"><x-icon name="shield-check" class="size-3.5" />{{ $sp->insuranceCompany->name }} · {{ (float) $sp->insuranceCompany->coverage_percent }}%</span>@endif</span>
                            <button class="iconbtn size-7" wire:click="$set('inv.patient_id', null)" aria-label="{{ __('clinic.ui.change') }}"><x-icon name="x" class="size-4" /></button></div>
                    @else
                        <div class="search max-w-none"><x-icon name="search" /><input type="search" wire:model.live.debounce.250ms="patientSearch" placeholder="{{ __('clinic.ui.search') }}" autocomplete="off"></div>
                        @if ($this->patientResults->isNotEmpty())
                            <div class="search__pop">@foreach ($this->patientResults as $r)<button type="button" wire:click="pickPatient({{ $r->id }})"><span><strong>{{ $r->name }}</strong> <span class="sub num">{{ $r->file_number }}</span></span><span class="sub num">{{ $r->phone }}</span></button>@endforeach</div>
                        @endif
                    @endif
                    @error('inv.patient_id')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div class="field"><label>{{ __('clinic.ui.doctor') }} <span class="sub">({{ __('clinic.ui.optional') }})</span></label>
                    <select class="select" wire:model="inv.doctor_id"><option value="">—</option>@foreach ($this->doctors as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>

                <div class="full">
                    <label class="mb-1 block text-[13px] font-semibold">{{ __('clinic.ui.services') }}</label>
                    <div class="stack">
                        @foreach ($inv['lines'] as $i => $l)
                            <div class="grid grid-cols-[1fr_90px_110px_40px] items-start gap-2" wire:key="ln-{{ $i }}">
                                <select class="select" wire:model.live="inv.lines.{{ $i }}.service_id">
                                    <option value="">{{ __('clinic.ui.choose_service') }}</option>
                                    @foreach ($this->catalogue->groupBy('category') as $cat => $items)
                                        <optgroup label="{{ __('clinic.svc.'.$cat) }}">@foreach ($items as $s)<option value="{{ $s->id }}">{{ $s->name }} — {{ number_format($s->price) }}</option>@endforeach</optgroup>
                                    @endforeach
                                </select>
                                <input type="number" min="1" max="100" class="input num" wire:model.live.debounce.300ms="inv.lines.{{ $i }}.quantity" aria-label="{{ __('clinic.ui.qty') }}">
                                <div class="input num flex items-center bg-slate-50 dark:bg-slate-800">{{ number_format((float) ($this->catalogue->get((int) $l['service_id'])?->price ?? 0) * max(1, (int) $l['quantity']), 2) }}</div>
                                <button class="iconbtn text-rose-600" wire:click="removeLine({{ $i }})" aria-label="{{ __('clinic.ui.remove') }}"><x-icon name="trash" class="size-4" /></button>
                            </div>
                            @error("inv.lines.$i.service_id")<div class="err">{{ $message }}</div>@enderror
                        @endforeach
                        @error('inv.lines')<div class="err">{{ $message }}</div>@enderror
                        <button class="btn btn--sm btn--ghost self-start" wire:click="addLine"><x-icon name="plus" class="size-4" />{{ __('clinic.ui.add_line_service') }}</button>
                    </div>
                </div>

                <div class="field"><label>{{ __('clinic.ui.discount') }}</label><input type="number" min="0" step="0.01" class="input num" wire:model.live.debounce.400ms="inv.discount">@error('inv.discount')<div class="err">{{ $message }}</div>@enderror @error('discount')<div class="err">{{ $message }}</div>@enderror</div>
                <dl class="preview grid grid-cols-2 gap-x-4 gap-y-1 text-[13px]">
                    <dt>{{ __('clinic.ui.subtotal') }}</dt><dd class="text-end num">{{ number_format($pv['subtotal'], 2) }}</dd>
                    <dt>{{ __('clinic.ui.discount') }}</dt><dd class="text-end num">−{{ number_format($pv['discount'], 2) }}</dd>
                    <dt>{{ __('clinic.ui.insurance_share') }}</dt><dd class="text-end num">−{{ number_format($pv['insurance'], 2) }}</dd>
                    <dt class="font-semibold">{{ __('clinic.ui.patient_share') }}</dt><dd class="text-end text-base font-bold num">{{ number_format($pv['total'], 2) }} {{ $cur }}</dd>
                </dl>
                <div class="full row justify-end"><button class="btn" wire:click="$set('creating', false)">{{ __('clinic.ui.close') }}</button>
                    <button class="btn btn--primary" wire:click="storeInvoice" wire:loading.attr="disabled"><x-icon name="check" />{{ __('clinic.ui.issue_invoice') }}</button></div>
            </div>
        </div></div>
    @endif
</div>

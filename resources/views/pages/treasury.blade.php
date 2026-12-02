@php
    $cur = __('clinic.kpi.currency');
    $shift = $this->shift;
    $sm = $this->summary;
    $labels = ['title' => __('clinic.ui.confirm_title'), 'yes' => __('clinic.ui.yes'), 'no' => __('clinic.ui.no')];
@endphp
<div class="stack-lg">
    <x-page-header :title="__('clinic.nav.treasury')" :subtitle="__('clinic.hub.treasury')" icon="wallet">
        @if ($shift)<span class="badge badge--ok">{{ __('clinic.ui.shift_open_since', ['time' => $shift->opened_at->format('H:i')]) }}</span>@else<span class="badge badge--muted">{{ __('clinic.ui.shift_none') }}</span>@endif
    </x-page-header>

    @error('shift')<div class="alert alert--bad" role="alert"><x-icon name="alert-circle" />{{ $message }}</div>@enderror

    @if (! $shift)
        <section class="card">
            <div class="card__b grid items-end gap-4 md:grid-cols-[1fr_220px_auto]">
                <div class="flex items-start gap-3"><span class="feature-card__i"><x-icon name="lock" /></span><div><h2 class="font-semibold">{{ __('clinic.ui.open_shift') }}</h2><p class="sub">{{ __('clinic.ui.open_shift_hint') }}</p></div></div>
                <div class="field"><label for="ob">{{ __('clinic.ui.opening_balance') }}</label><input id="ob" class="input num" inputmode="decimal" wire:model="openingBalance">@error('openingBalance')<div class="err">{{ $message }}</div>@enderror</div>
                <button class="btn btn--primary" wire:click="open" wire:loading.attr="disabled"><x-icon name="play" />{{ __('clinic.ui.open_shift') }}</button>
            </div>
        </section>
    @else
        <div class="kpis 2xl:grid-cols-5">
            @foreach ([['banknote', 'cash', $sm['cash']], ['wallet', 'card', $sm['card']], ['shield-check', 'insurance_m', $sm['insurance']], ['minus', 'expenses', $sm['expenses']], ['coins', 'expected_cash', $sm['expected']]] as [$ic, $k, $v])
                <article class="card kpi"><div class="kpi__l"><span class="kpi__i bg-primary-50 text-primary-700 dark:bg-primary-900/40 dark:text-primary-300"><x-icon :name="$ic" /></span><span class="text-[13px]">{{ __('clinic.ui.'.$k) }}</span></div>
                    <div class="kpi__v num">{{ number_format($v, 2) }} <span class="sub">{{ $cur }}</span></div></article>
            @endforeach
        </div>

        <section class="card">
            <div class="card__h"><h2>{{ __('clinic.ui.shift_payments') }} <span class="sub num">#{{ $shift->id }} · {{ __('clinic.ui.opening_balance') }}: {{ number_format($shift->opening_balance, 2) }}</span></h2>
                <button class="btn btn--danger" wire:click="$set('closing', true)"><x-icon name="lock" />{{ __('clinic.ui.close_shift') }}</button></div>
            <div class="tablewrap max-h-80 overflow-y-auto"><table>
                <thead><tr><th>{{ __('clinic.ui.time') }}</th><th>{{ __('clinic.ui.invoice') }}</th><th>{{ __('clinic.ui.patient') }}</th><th>{{ __('clinic.ui.method') }}</th><th>{{ __('clinic.ui.amount') }}</th></tr></thead>
                <tbody>@forelse ($this->payments as $pm)
                    <tr><td class="num">{{ $pm->paid_at->format('H:i') }}</td><td class="num">{{ $pm->invoice->number }}</td><td>{{ $pm->invoice->patient->name }}</td><td><span class="chip">{{ __('clinic.ui.'.($pm->method === 'insurance' ? 'insurance_m' : $pm->method)) }}</span></td><td class="num font-semibold">{{ number_format($pm->amount, 2) }}</td></tr>
                @empty<tr><td colspan="5"><div class="empty">{{ __('clinic.ui.empty') }}</div></td></tr>@endforelse</tbody>
            </table></div>
        </section>
    @endif

    <div class="grid items-start gap-5 lg:grid-cols-2">
        <section class="card">
            <div class="card__h"><h2 class="flex items-center gap-2"><x-icon name="minus" class="size-5 text-rose-600" />{{ __('clinic.ui.expenses') }}</h2></div>
            <div class="form">
                <div class="field"><label>{{ __('clinic.ui.category') }}</label><select class="select" wire:model="expense.category">@foreach (\App\Models\Expense::CATEGORIES as $c)<option value="{{ $c }}">{{ __('clinic.exp.'.$c) }}</option>@endforeach</select></div>
                <div class="field"><label>{{ __('clinic.ui.amount') }}</label><input class="input num" inputmode="decimal" wire:model="expense.amount">@error('expense.amount')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.description') }}</label><input class="input" wire:model="expense.description" maxlength="200">@error('expense.description')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.date') }}</label><input type="date" class="input" wire:model="expense.spent_on">@error('expense.spent_on')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="full row justify-end"><button class="btn btn--primary" wire:click="addExpense" wire:loading.attr="disabled"><x-icon name="plus" />{{ __('clinic.ui.add_expense') }}</button></div>
            </div>
            @error('expense')<div class="alert alert--bad mx-5 mb-3">{{ $message }}</div>@enderror
            <ul class="qlist">
                @forelse ($this->expenses as $e)
                    <li wire:key="e-{{ $e->id }}"><span class="chip">{{ __('clinic.exp.'.$e->category) }}</span><span class="grow">{{ $e->description }}<br><span class="sub num">{{ $e->spent_on->format('Y-m-d') }} · {{ $e->creator?->name }}</span></span>
                        <span class="font-semibold num">{{ number_format($e->amount, 2) }}</span>
                        @if ($e->created_by === auth()->id() || auth()->user()->isAdmin())
                            <button class="iconbtn size-8 text-rose-600" aria-label="{{ __('clinic.ui.delete') }}" @click="confirmThen(@js(__('clinic.confirm.delete_expense')), () => $wire.deleteExpense({{ $e->id }}), @js($labels))"><x-icon name="trash" class="size-4" /></button>
                        @endif
                    </li>
                @empty<li class="sub">{{ __('clinic.ui.empty') }}</li>@endforelse
            </ul>
        </section>

        <section class="card">
            <div class="card__h"><h2 class="flex items-center gap-2"><x-icon name="history" class="size-5 text-primary-600" />{{ __('clinic.ui.shift_history') }}</h2></div>
            <div class="tablewrap"><table>
                <thead><tr><th>#</th><th>{{ __('clinic.ui.cashier') }}</th><th>{{ __('clinic.ui.closed_at') }}</th><th>{{ __('clinic.ui.expected_cash') }}</th><th>{{ __('clinic.ui.counted_cash') }}</th><th>{{ __('clinic.ui.difference') }}</th></tr></thead>
                <tbody>@forelse ($this->history as $h)
                    <tr wire:key="h-{{ $h->id }}"><td class="num">{{ $h->id }}</td><td>{{ $h->opener->name }}</td><td class="num">{{ $h->closed_at->format('Y-m-d H:i') }}</td><td class="num">{{ number_format($h->expected_cash, 2) }}</td><td class="num">{{ number_format($h->counted_cash, 2) }}</td>
                        <td><span class="badge badge--{{ (float) $h->difference == 0 ? 'ok' : ((float) $h->difference > 0 ? 'info' : 'bad') }} num">{{ number_format($h->difference, 2) }}</span></td></tr>
                @empty<tr><td colspan="6"><div class="empty">{{ __('clinic.ui.empty') }}</div></td></tr>@endforelse</tbody>
            </table></div>
            <div class="simple-pager"><button class="btn btn--sm" wire:click="previousPage" @disabled($this->history->onFirstPage())>{{ __('clinic.ui.prev') }}</button><button class="btn btn--sm" wire:click="nextPage" @disabled(! $this->history->hasMorePages())>{{ __('clinic.ui.next') }}</button></div>
        </section>
    </div>

    @if ($closing && $shift)
        <div class="scrim" wire:click="$set('closing', false)"></div>
        <div class="modal" role="dialog" aria-modal="true"><div class="modal__box w-[min(460px,100%)]">
            <div class="card__h"><h2>{{ __('clinic.ui.close_shift') }}</h2><button class="iconbtn" wire:click="$set('closing', false)" aria-label="{{ __('clinic.ui.close') }}"><x-icon name="x" /></button></div>
            <div class="stack p-5">
                <div class="alert alert--info"><x-icon name="info" /><span>{{ __('clinic.ui.expected_cash') }}: <strong class="num">{{ number_format($sm['expected'], 2) }} {{ $cur }}</strong></span></div>
                <div class="field"><label for="cc">{{ __('clinic.ui.counted_cash') }}</label><input id="cc" class="input num" inputmode="decimal" wire:model.live.debounce.300ms="counted">@error('counted')<div class="err">{{ $message }}</div>@enderror
                    @if ($counted !== '' && is_numeric($counted))<div class="hint num">{{ __('clinic.ui.difference') }}: {{ number_format((float) $counted - $sm['expected'], 2) }}</div>@endif</div>
                <div class="field"><label for="cn">{{ __('clinic.ui.notes') }}</label><input id="cn" class="input" wire:model="closeNotes" maxlength="255"></div>
                <div class="row justify-end"><button class="btn" wire:click="$set('closing', false)">{{ __('clinic.ui.no') }}</button><button class="btn btn--danger-solid" wire:click="close" wire:loading.attr="disabled"><x-icon name="lock" />{{ __('clinic.ui.close_shift') }}</button></div>
            </div>
        </div></div>
    @endif
</div>

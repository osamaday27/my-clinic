@php
    $r = $this->report;
    $cur = __('clinic.kpi.currency');
    $types = ['revenue' => ['banknote', 'rep_revenue'], 'doctors' => ['stethoscope', 'rep_doctors'], 'appointments' => ['calendar', 'rep_appointments'], 'patients' => ['users', 'rep_patients'], 'insurance' => ['shield-check', 'rep_insurance']];
    $money = ['cash', 'card', 'insurance', 'total', 'expenses', 'net', 'revenue', 'commission', 'claimed', 'approved', 'paid', 'due'];
@endphp
<div class="stack-lg">
    <x-page-header :title="__('clinic.nav.reports')" :subtitle="__('clinic.hub.reports')" icon="chart">
        <button class="btn no-print" onclick="window.print()"><x-icon name="printer" />{{ __('clinic.ui.print') }}</button>
        <button class="btn btn--primary no-print" wire:click="export" wire:loading.attr="disabled"><x-icon name="download" />{{ __('clinic.ui.export_csv') }}</button>
    </x-page-header>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 no-print">
        @foreach ($types as $k => [$icon, $label])
            <x-feature-card :icon="$icon" :title="__('clinic.feat.'.$label)" :desc="__('clinic.feat.'.$label.'_d')" wire:click="setType('{{ $k }}')" :active="$type === $k" />
        @endforeach
    </div>

    <section class="card no-print">
        <div class="card__b flex flex-wrap items-end gap-3">
            <div class="field"><label for="rf">{{ __('clinic.ui.from') }}</label><input id="rf" type="date" class="input" wire:model.live="from"></div>
            <div class="field"><label for="rt">{{ __('clinic.ui.to') }}</label><input id="rt" type="date" class="input" wire:model.live="to"></div>
            <div class="seg">
                @foreach (['today', 'week', 'month', 'last_month'] as $p)<button type="button" wire:click="preset('{{ $p }}')">{{ __('clinic.ui.range_'.$p) }}</button>@endforeach
            </div>
            @error('to')<div class="err">{{ $message }}</div>@enderror
        </div>
    </section>

    <div class="hidden print:block"><h2 class="text-xl font-bold">DocDesk — {{ __('clinic.feat.'.$types[$type][1]) }}</h2><p class="num">{{ $from }} → {{ $to }}</p></div>

    <div class="kpis 2xl:grid-cols-5">
        @foreach ($r['totals'] as $k => $v)
            <article class="card kpi"><div class="kpi__l text-[13px]">{{ __('clinic.report_cols.'.$k) }}</div>
                <div class="kpi__v num">{{ is_float($v) ? number_format($v, 2) : number_format($v) }}@if (in_array($k, ['collected', 'expenses', 'net', 'gross', 'outstanding', 'revenue', 'claimed', 'due'], true)) <span class="sub">{{ $cur }}</span>@elseif ($k === 'loss_rate')%@endif</div></article>
        @endforeach
    </div>

    <section class="card">
        <div class="card__h"><h2>{{ __('clinic.feat.'.$types[$type][1]) }}</h2><span class="sub num">{{ $from }} → {{ $to }} · {{ count($r['rows']) }} {{ __('clinic.ui.rows') }}</span></div>
        <div class="tablewrap"><table>
            <thead><tr>@foreach ($r['columns'] as $c)<th>{{ __('clinic.report_cols.'.$c) }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($r['rows'] as $row)
                <tr>@foreach ($r['columns'] as $c)
                    <td class="{{ is_numeric($row[$c]) ? 'num' : '' }}">{{ in_array($c, $money, true) ? number_format((float) $row[$c], 2) : ($c === 'share' || $c === 'completion_rate' ? $row[$c].'%' : $row[$c]) }}</td>
                @endforeach</tr>
            @empty
                <tr><td colspan="{{ count($r['columns']) }}"><div class="empty"><x-icon name="chart" class="size-9 text-slate-300 dark:text-slate-600" />{{ __('clinic.ui.no_data') }}</div></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>

    @if ($this->exports)
        <section class="card no-print">
            <div class="card__h"><h2 class="flex items-center gap-2"><x-icon name="download" class="size-5 text-primary-600" />{{ __('clinic.ui.recent_exports') }}</h2><button class="btn btn--sm btn--ghost" wire:click="$refresh"><x-icon name="refresh" class="size-4" /></button></div>
            <ul class="qlist">@foreach ($this->exports as $f)
                <li><x-icon name="file-text" class="size-4 text-slate-400" /><span class="grow num">{{ $f['name'] }}</span><span class="sub num">{{ $f['kb'] }} KB</span>
                    <a class="btn btn--sm" href="{{ route('reports.download', $f['name']) }}"><x-icon name="download" class="size-4" /></a></li>
            @endforeach</ul>
        </section>
    @endif
</div>

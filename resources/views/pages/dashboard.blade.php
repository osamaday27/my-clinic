@php
    $k = $this->kpis;
    $series = $this->revenue;
    $max = max(1, max(array_column($series, 'total')));
    $a = $k['appointments'];
    $statuses = [
        ['pending', $a['pending'], 'bg-slate-400', 'calendar'],
        ['checked_in', $a['checked_in'], 'bg-emerald-500', 'door'],
        ['in_progress', $a['in_progress'], 'bg-amber-500', 'stethoscope'],
        ['completed', $a['completed'], 'bg-sky-500', 'check-circle'],
        ['cancelled', $a['cancelled'] + $a['no_show'], 'bg-rose-500', 'calendar-x'],
    ];
    $cur = __('clinic.kpi.currency');
@endphp
<div class="stack-lg">
    <div class="page-h">
        <div>
            <h1>{{ __('clinic.ui.greeting', ['name' => auth()->user()->name]) }}</h1>
            <p class="num">{{ now()->translatedFormat('l, j F Y') }}</p>
        </div>
        <div class="row">
            @can('appointments.view')<a class="btn" href="{{ route('appointments') }}"><x-icon name="calendar" />{{ __('clinic.ui.open_queue') }}</a>@endcan
            @can('consultation.access')<a class="btn btn--primary" href="{{ route('consultation') }}"><x-icon name="stethoscope" />{{ __('clinic.nav.consultation') }}</a>@endcan
        </div>
    </div>

    <livewire:kpi-strip />

    <div class="grid gap-5 lg:grid-cols-3" wire:poll.60s>
        {{-- Revenue, last 7 days: single series -> one hue, no legend; per-bar hover tooltip; table for screen readers --}}
        <section class="card lg:col-span-2">
            <div class="card__h"><h2>{{ __('clinic.dash.revenue_7d') }}</h2><span class="sub num">{{ number_format(array_sum(array_column($series, 'total'))) }} {{ $cur }}</span></div>
            <div class="card__b">
                <div class="bars" role="img" aria-label="{{ __('clinic.dash.revenue_7d') }}">
                    @foreach ($series as $p)
                        <div class="bars__c group relative" x-data="{ tip: false }" @mouseenter="tip = true" @mouseleave="tip = false">
                            <div x-show="tip" x-cloak class="absolute -top-8 z-10 rounded-md bg-slate-900 px-2 py-1 text-xs font-semibold whitespace-nowrap text-white shadow-lg dark:bg-slate-700 num">{{ number_format($p['total']) }} {{ $cur }}</div>
                            <div class="bars__b" style="height: {{ max(1, round($p['total'] / $max * 100)) }}%"></div>
                            <span class="text-[11px] text-slate-500 num">{{ \Illuminate\Support\Carbon::parse($p['date'])->translatedFormat('D') }}</span>
                        </div>
                    @endforeach
                </div>
                <table class="sr-only"><caption>{{ __('clinic.dash.revenue_7d') }}</caption>
                    <tbody>@foreach ($series as $p)<tr><th>{{ $p['date'] }}</th><td>{{ $p['total'] }}</td></tr>@endforeach</tbody></table>
            </div>
        </section>

        {{-- Visit status today: labelled meters (identity never by color alone) --}}
        <section class="card">
            <div class="card__h"><h2>{{ __('clinic.dash.status_today') }}</h2><span class="badge badge--muted badge--plain num">{{ $a['total'] }}</span></div>
            <ul class="card__b grid gap-3.5">
                @foreach ($statuses as [$key, $n, $bar, $icon])
                    <li>
                        <div class="mb-1 flex items-center justify-between text-[13px]">
                            <span class="flex items-center gap-2 text-slate-700 dark:text-slate-300"><x-icon :name="$icon" class="size-4 text-slate-400" />{{ __('clinic.dash.st_'.$key) }}</span>
                            <span class="font-semibold num">{{ $n }}</span>
                        </div>
                        <div class="meter"><span class="{{ $bar }}" style="width: {{ $a['total'] ? round($n / $a['total'] * 100) : 0 }}%"></span></div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="lg:col-span-2"><livewire:appointments-board :compact="true" /></div>
        <section class="card self-start">
            <div class="card__h"><h2>{{ __('clinic.dash.occupancy') }}</h2><span class="sub num">{{ $k['occupancy']['rate'] }}%</span></div>
            <ul class="card__b grid gap-3.5">
                @forelse ($k['occupancy']['doctors'] as $d)
                    <li>
                        <div class="mb-1 flex justify-between text-[13px]"><span class="truncate font-medium">{{ $d['name'] }}</span><span class="sub num">{{ $d['booked'] }}/{{ $d['capacity'] }}</span></div>
                        <div class="meter" title="{{ $d['rate'] }}%"><span class="{{ $d['rate'] >= 85 ? 'bg-amber-500' : 'bg-primary-500' }}" style="width: {{ $d['rate'] }}%"></span></div>
                    </li>
                @empty
                    <li class="empty"><x-icon name="stethoscope" class="size-8 text-slate-300" />{{ __('clinic.ui.empty') }}</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>

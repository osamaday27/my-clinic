@php
    $k = $this->kpis;
    $cur = __('clinic.kpi.currency');
    $trend = function ($v, $goodUp = true) {
        $cls = $v == 0 ? 'flat' : ((($v > 0) === $goodUp) ? 'good' : 'bad');
        return [$cls, $v > 0 ? 'trending-up' : ($v < 0 ? 'trending-down' : 'minus')];
    };
    $cards = [
        ['appointments', 'calendar-check', 'bg-sky-50 text-sky-700 dark:bg-sky-950/50 dark:text-sky-300', $k['appointments']['total'], $k['appointments']['trend'], true,
            ($k['appointments']['pending']).' '.__('clinic.kpi.pending')],
        ['waiting', 'armchair', 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300', $k['waiting']['count'], $k['waiting']['trend'], false,
            $k['appointments']['in_progress'].' '.__('clinic.kpi.with_doctor')],
        ['completed', 'check-circle', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300', $k['completed']['count'], $k['completed']['trend'], true,
            __('clinic.ui.vs_yesterday')],
        ['revenue', 'banknote', 'bg-primary-50 text-primary-700 dark:bg-primary-900/40 dark:text-primary-300', number_format($k['revenue']['amount']).' '.$cur, $k['revenue']['trend'], true,
            __('clinic.ui.vs_yesterday')],
        ['insurance', 'shield-check', 'bg-violet-50 text-violet-700 dark:bg-violet-950/50 dark:text-violet-300', number_format($k['insurance']['receivable']).' '.$cur, null, true,
            number_format($k['insurance']['pending']).' '.__('clinic.kpi.under_review')],
        ['occupancy', 'gauge', 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300', $k['occupancy']['rate'].'%', null, true,
            count($k['occupancy']['doctors']).' '.__('clinic.kpi.doctors_on_duty')],
    ];
@endphp
<section class="kpis" wire:poll.30s aria-label="{{ __('clinic.ui.kpis') }}">
    @foreach ($cards as [$key, $icon, $tone, $value, $t, $goodUp, $foot])
        <article class="card kpi transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
            <div class="kpi__l"><span class="kpi__i {{ $tone }}"><x-icon :name="$icon" /></span><span class="text-[13px]">{{ __('clinic.kpi.'.$key) }}</span></div>
            <div class="kpi__v num">{{ $value }}</div>
            <div class="kpi__f">
                <span class="truncate">{{ $foot }}</span>
                @if ($t !== null)
                    @php [$cls, $ic] = $trend($t, $goodUp); @endphp
                    <span class="trend trend--{{ $cls }}" title="{{ __('clinic.ui.vs_yesterday') }}"><x-icon :name="$ic" class="size-4" />{{ abs($t) }}%</span>
                @endif
            </div>
        </article>
    @endforeach
</section>

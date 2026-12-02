<div class="stack-lg">
    <x-page-header :title="__('clinic.nav.patients')" :subtitle="__('clinic.hub.patients')" icon="users">
        @can('create', \App\Models\Patient::class)
            <button class="btn btn--primary" type="button" @click="Livewire.dispatch('open-patient-form')"><x-icon name="user-plus" />{{ __('clinic.ui.new_patient') }}</button>
        @endcan
    </x-page-header>
    @php $st = $this->stats; @endphp
    <div class="feature-grid">
        @can('create', \App\Models\Patient::class)
            <x-feature-card icon="user-plus" :title="__('clinic.ui.new_patient')" :desc="__('clinic.feat.register_d')" x-on:click="Livewire.dispatch('open-patient-form')" />
        @endcan
        <x-feature-card icon="users" :title="__('clinic.feat.registry')" :desc="__('clinic.feat.registry_d')" :meta="number_format($st['total'])" />
        <x-feature-card icon="trending-up" :title="__('clinic.feat.new_month')" :desc="__('clinic.feat.new_month_d')" :meta="number_format($st['fresh'])" />
        <x-feature-card icon="shield-check" :title="__('clinic.feat.insured')" :desc="__('clinic.feat.insured_d')" :meta="number_format($st['insured'])" />
    </div>
    <section class="card">
        <div class="card__h">
            <h2>{{ __('clinic.feat.registry') }}</h2>
            <div class="search max-w-xs"><x-icon name="search" /><input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('clinic.ui.search') }}" aria-label="{{ __('clinic.ui.search') }}"></div>
        </div>
        <div class="tablewrap"><table>
            <thead><tr><th>{{ __('clinic.ui.file') }}</th><th>{{ __('clinic.ui.name') }}</th><th>{{ __('clinic.ui.phone') }}</th><th>{{ __('clinic.ui.age') }}</th><th>{{ __('clinic.ui.insurance') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($this->patients as $p)
                <tr wire:key="p-{{ $p->id }}"><td class="num">{{ $p->file_number }}</td>
                    <td><button class="pname" wire:click="$dispatch('open-patient', { id: {{ $p->id }} })">{{ $p->name }}</button></td>
                    <td class="num">{{ $p->phone }}</td><td class="num">{{ $p->age ?? '—' }}</td><td>{{ $p->insuranceCompany?->name ?? ($p->insurance_company ?: '—') }}</td>
                    <td><div class="rowact justify-end">@if ($p->hasAlerts())<span class="badge badge--bad">{{ __('clinic.ui.alerts') }}</span>@endif
                        <a class="btn btn--sm" href="{{ route('patients.show', $p) }}"><x-icon name="file-text" class="size-4" />{{ __('clinic.ui.full_file') }}</a></div></td></tr>
            @empty<tr><td colspan="6"><div class="empty"><x-icon name="users" class="size-9 text-slate-300 dark:text-slate-600" />{{ __('clinic.ui.empty') }}</div></td></tr>@endforelse
            </tbody></table></div>
        <div class="simple-pager">
            <button class="btn btn--sm" wire:click="previousPage" @disabled($this->patients->onFirstPage())>{{ __('clinic.ui.prev') }}</button>
            <button class="btn btn--sm" wire:click="nextPage" @disabled(! $this->patients->hasMorePages())>{{ __('clinic.ui.next') }}</button>
        </div>
    </section>
</div>

{{--
SYSTEM DESIGN:
Patient directory (server-side search + simple pagination).

DATA STRUCTURE:
Page of 15 rows.
--}}

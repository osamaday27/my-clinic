<div class="stack-lg">
    <x-page-header :title="__('clinic.nav.appointments')" :subtitle="__('clinic.hub.appointments')" icon="calendar">
        @can('create', \App\Models\Appointment::class)
            <button type="button" class="btn btn--primary" @click="Livewire.dispatch('open-new-appointment')"><x-icon name="plus" />{{ __('clinic.ui.new_appointment') }}</button>
        @endcan
    </x-page-header>

    <div class="feature-grid no-print">
        @can('create', \App\Models\Appointment::class)
            <x-feature-card icon="calendar-check" :title="__('clinic.feat.book')" :desc="__('clinic.feat.book_d')" x-on:click="Livewire.dispatch('open-new-appointment')" />
        @endcan
        <x-feature-card icon="door" :title="__('clinic.feat.queue')" :desc="__('clinic.feat.queue_d')" href="#board" />
        @can('vitals.record')
            <x-feature-card icon="heart-pulse" :title="__('clinic.feat.vitals')" :desc="__('clinic.feat.vitals_d')" href="#board" />
        @endcan
        @can('consultation.access')
            <x-feature-card icon="stethoscope" :title="__('clinic.nav.consultation')" :desc="__('clinic.feat.consult_d')" :href="route('consultation')" />
        @endcan
    </div>

    <div id="board"><livewire:appointments-board :pick-date="true" /></div>
</div>

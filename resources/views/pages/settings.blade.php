@php $labels = ['title' => __('clinic.ui.confirm_title'), 'yes' => __('clinic.ui.yes'), 'no' => __('clinic.ui.no'), 'tone' => 'info']; @endphp
<div class="stack-lg" x-data="{ section: 'center' }">
    <x-page-header :title="__('clinic.nav.settings')" :subtitle="__('clinic.hub.settings')" icon="settings" />

    <div class="feature-grid">
        <x-feature-card icon="building" :title="__('clinic.feat.center')" :desc="__('clinic.feat.center_d')" x-on:click="section = 'center'" ::aria-current="section === 'center'" />
        <x-feature-card icon="coins" :title="__('clinic.feat.pricing')" :desc="__('clinic.feat.pricing_d')" x-on:click="section = 'pricing'" ::aria-current="section === 'pricing'" />
        <x-feature-card icon="printer" :title="__('clinic.feat.printing')" :desc="__('clinic.feat.printing_d')" x-on:click="section = 'printing'" ::aria-current="section === 'printing'" />
        <x-feature-card icon="layers" :title="__('clinic.ui.branches')" :desc="__('clinic.feat.branches_d')" :meta="$this->branches->count()" x-on:click="section = 'branches'" ::aria-current="section === 'branches'" />
    </div>

    <section class="card" x-show="section !== 'branches'">
        <div class="form">
            <div class="field" x-show="section === 'center'"><label>{{ __('clinic.settings.center_name') }}</label><input class="input" wire:model="prefs.center_name">@error('prefs.center_name')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="field" x-show="section === 'center'"><label>{{ __('clinic.settings.center_phone') }}</label><input class="input num" dir="ltr" wire:model="prefs.center_phone"></div>
            <div class="field full" x-show="section === 'center'"><label>{{ __('clinic.settings.center_address') }}</label><input class="input" wire:model="prefs.center_address"></div>
            <div class="field" x-show="section === 'pricing'"><label>{{ __('clinic.settings.currency') }}</label><input class="input" dir="ltr" wire:model="prefs.currency">@error('prefs.currency')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="field" x-show="section === 'pricing'"><label>{{ __('clinic.settings.consultation_fee') }}</label><input type="number" step="0.01" class="input num" wire:model="prefs.consultation_fee">@error('prefs.consultation_fee')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="field" x-show="section === 'pricing'"><label>{{ __('clinic.settings.follow_up_fee') }}</label><input type="number" step="0.01" class="input num" wire:model="prefs.follow_up_fee"><div class="hint">{{ __('clinic.ui.follow_up_hint') }}</div>@error('prefs.follow_up_fee')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="field" x-show="section === 'pricing'"><label>{{ __('clinic.settings.follow_up_days') }}</label><input type="number" class="input num" wire:model="prefs.follow_up_days">@error('prefs.follow_up_days')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="field full" x-show="section === 'printing'"><label>{{ __('clinic.settings.rx_footer') }}</label><textarea class="input" rows="2" wire:model="prefs.rx_footer"></textarea></div>
            <div class="field full" x-show="section === 'printing'"><label>{{ __('clinic.settings.invoice_footer') }}</label><textarea class="input" rows="2" wire:model="prefs.invoice_footer"></textarea></div>
            <div class="full row justify-end"><button class="btn btn--primary" wire:click="save" wire:loading.attr="disabled"><x-icon name="check" />{{ __('clinic.ui.save') }}</button></div>
        </div>
    </section>

    <section class="card" x-show="section === 'branches'" x-cloak>
        <div class="card__h"><h2>{{ __('clinic.ui.branches') }}</h2><button class="btn btn--sm btn--primary" wire:click="editBranch"><x-icon name="plus" class="size-4" />{{ __('clinic.ui.add_branch') }}</button></div>
        <div class="tablewrap"><table>
            <thead><tr><th>{{ __('clinic.ui.name') }}</th><th>{{ __('clinic.ui.phone') }}</th><th>{{ __('clinic.feat.clinics') }}</th><th>{{ __('clinic.ui.status') }}</th><th></th></tr></thead>
            <tbody>@foreach ($this->branches as $b)
                <tr wire:key="b-{{ $b->id }}"><td>{{ $b->name }}</td><td class="num">{{ $b->phone }}</td><td class="num">{{ $b->clinics_count }}</td>
                    <td><span class="badge badge--{{ $b->is_active ? 'ok' : 'muted' }}">{{ $b->is_active ? __('clinic.ui.active') : __('clinic.ui.inactive') }}</span></td>
                    <td><div class="rowact justify-end"><button class="btn btn--sm" wire:click="editBranch({{ $b->id }})"><x-icon name="pencil" class="size-4" /></button>
                        <button class="btn btn--sm" @click="confirmThen(@js(__('clinic.confirm.toggle')), () => $wire.toggleBranch({{ $b->id }}), @js($labels))">{{ $b->is_active ? __('clinic.ui.disable') : __('clinic.ui.enable') }}</button></div></td></tr>
            @endforeach</tbody></table></div>
    </section>

    @if ($editingBranch)
        <div class="scrim" wire:click="$set('editingBranch', false)"></div>
        <div class="modal" role="dialog" aria-modal="true"><div class="modal__box w-[min(520px,100%)]">
            <div class="card__h"><h2>{{ __('clinic.ui.branches') }}</h2><button class="iconbtn" wire:click="$set('editingBranch', false)" aria-label="{{ __('clinic.ui.close') }}"><x-icon name="x" /></button></div>
            <div class="form">
                <div class="field"><label>{{ __('clinic.ui.name_ar') }}</label><input class="input" wire:model="branch.name_ar">@error('branch.name_ar')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.name_en_req') }}</label><input class="input" dir="ltr" wire:model="branch.name_en">@error('branch.name_en')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label>{{ __('clinic.ui.phone') }}</label><input class="input num" dir="ltr" wire:model="branch.phone"></div>
                <div class="full row justify-end"><button class="btn" wire:click="$set('editingBranch', false)">{{ __('clinic.ui.close') }}</button><button class="btn btn--primary" wire:click="saveBranch"><x-icon name="check" />{{ __('clinic.ui.save') }}</button></div>
            </div>
        </div></div>
    @endif
</div>

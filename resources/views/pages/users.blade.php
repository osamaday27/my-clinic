@php
    $labels = ['title' => __('clinic.ui.confirm_title'), 'yes' => __('clinic.ui.yes'), 'no' => __('clinic.ui.no')];
    $roles = \App\Enums\Role::assignable();
    $me = auth()->user();
@endphp
<div class="stack-lg">
    <x-page-header :title="__('clinic.nav.users')" :subtitle="__('clinic.hub.users')" icon="user-cog">
        @if ($tab === 'users')<button class="btn btn--primary" wire:click="create"><x-icon name="user-plus" />{{ __('clinic.ui.add_user') }}</button>@endif
    </x-page-header>

    <div class="feature-grid">
        <x-feature-card icon="users" :title="__('clinic.feat.staff')" :desc="__('clinic.feat.staff_d')" :meta="$this->roleCounts->sum()" wire:click="setTab('users')" :active="$tab === 'users'" />
        <x-feature-card icon="shield" :title="__('clinic.feat.matrix')" :desc="__('clinic.feat.matrix_d')" :meta="count(config('permissions.abilities'))" wire:click="setTab('roles')" :active="$tab === 'roles'" />
        <x-feature-card icon="history" :title="__('clinic.feat.audit')" :desc="__('clinic.feat.audit_d')" wire:click="setTab('audit')" :active="$tab === 'audit'" />
        <x-feature-card icon="lock" :title="__('clinic.ui.security')" :desc="__('clinic.feat.security_d')" :href="route('security')" />
    </div>

    <section class="card">
    @if ($tab === 'users')
        <div class="card__h">
            <div class="search max-w-xs"><x-icon name="search" /><input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('clinic.ui.search_user') }}" aria-label="{{ __('clinic.ui.search_user') }}"></div>
            <select class="select h-9" wire:model.live="roleFilter" aria-label="{{ __('clinic.ui.role') }}"><option value="">{{ __('clinic.ui.role') }}: {{ __('clinic.ui.all') }}</option>
                @foreach ($roles as $r)<option value="{{ $r->value }}">{{ $r->label() }} ({{ $this->roleCounts[$r->value] ?? 0 }})</option>@endforeach</select>
        </div>
        @error('user')<div class="alert alert--bad m-4">{{ $message }}</div>@enderror
        <div class="tablewrap"><table>
            <thead><tr><th>{{ __('clinic.ui.name') }}</th><th>{{ __('clinic.ui.role') }}</th><th>{{ __('clinic.ui.branch') }}</th><th>2FA</th><th>{{ __('clinic.ui.status') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($this->users as $u)
                <tr wire:key="u-{{ $u->id }}">
                    <td><div class="flex items-center gap-2.5"><span class="avatar">{{ $u->initials() }}</span><div><strong>{{ $u->name }}</strong><div class="sub" dir="ltr">{{ $u->email }}</div></div></div></td>
                    <td><span class="chip">{{ $u->role->label() }}</span></td>
                    <td>{{ $u->branch?->name ?? '—' }}</td>
                    <td>@if ($u->hasTwoFactor())<x-icon name="shield-check" class="size-4 text-emerald-600" label="2FA" />@else<span class="sub">—</span>@endif</td>
                    <td><span class="badge badge--{{ $u->is_active ? 'ok' : 'muted' }}">{{ $u->is_active ? __('clinic.ui.active') : __('clinic.ui.inactive') }}</span></td>
                    <td><div class="rowact justify-end">
                        @if (! $u->isSuperAdmin() || $me->isSuperAdmin())
                            <button class="btn btn--sm" wire:click="edit({{ $u->id }})"><x-icon name="pencil" class="size-4" /></button>
                            <button class="btn btn--sm" title="{{ __('clinic.ui.reset_password') }}" @click="confirmThen(@js(__('clinic.confirm.reset_password')), () => $wire.resetPassword({{ $u->id }}), @js($labels + ['tone' => 'info']))"><x-icon name="key" class="size-4" /></button>
                            @if ($u->id !== $me->id)
                                <button class="btn btn--sm {{ $u->is_active ? 'btn--danger' : '' }}" @click="confirmThen(@js(__('clinic.confirm.toggle')), () => $wire.toggle({{ $u->id }}), @js($labels))">{{ $u->is_active ? __('clinic.ui.disable') : __('clinic.ui.enable') }}</button>
                            @endif
                        @endif
                    </div></td>
                </tr>
            @endforeach
            </tbody></table></div>
        @if ($this->users->hasPages())<div class="simple-pager"><button class="btn btn--sm" wire:click="previousPage" @disabled($this->users->onFirstPage())>{{ __('clinic.ui.prev') }}</button><button class="btn btn--sm" wire:click="nextPage" @disabled(! $this->users->hasMorePages())>{{ __('clinic.ui.next') }}</button></div>@endif

    @elseif ($tab === 'roles')
        <div class="card__h"><h2>{{ __('clinic.feat.matrix') }}</h2><span class="sub">{{ __('clinic.ui.matrix_hint') }}</span></div>
        <div class="tablewrap"><table>
            <thead><tr><th>{{ __('clinic.ui.permission') }}</th><th class="text-center">{{ \App\Enums\Role::SuperAdmin->label() }}</th>
                @foreach ($roles as $r)@continue($r === \App\Enums\Role::SuperAdmin)<th class="text-center">{{ $r->label() }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach (config('permissions.groups') as $group => $abilities)
                <tr><td colspan="{{ count($roles) + 1 }}" class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/50">{{ __('clinic.nav_groups.'.$group) }}</td></tr>
                @foreach ($abilities as $ability)
                    <tr><td><div class="font-medium">{{ __('clinic.perm.'.str_replace('.', '_', $ability)) }}</div><div class="sub num" dir="ltr">{{ $ability }}</div></td>
                        <td class="text-center"><x-icon name="check" class="size-4 text-emerald-600 inline" label="✓" /></td>
                        @foreach ($roles as $r)@continue($r === \App\Enums\Role::SuperAdmin)
                            <td class="text-center">@if (in_array($r->value, (config('permissions.abilities')[$ability] ?? []), true))<x-icon name="check" class="size-4 text-emerald-600 inline" label="✓" />@else<span class="text-slate-300 dark:text-slate-600">—</span>@endif</td>
                        @endforeach</tr>
                @endforeach
            @endforeach
            </tbody></table></div>

    @else
        <div class="card__h"><h2>{{ __('clinic.feat.audit') }}</h2>
            <select class="select h-9" wire:model.live="auditAction" aria-label="{{ __('clinic.ui.action') }}"><option value="">{{ __('clinic.ui.all') }}</option>
                @foreach (['patient', 'invoice', 'prescription', 'diagnosis', 'vitals', 'lab', 'attachment', 'user', 'shift', 'expense', 'claim', 'settings', 'report'] as $a)<option value="{{ $a }}">{{ __('clinic.audit.'.$a) }}</option>@endforeach</select></div>
        <div class="tablewrap"><table>
            <thead><tr><th>{{ __('clinic.ui.time') }}</th><th>{{ __('clinic.ui.user') }}</th><th>{{ __('clinic.ui.action') }}</th><th>{{ __('clinic.ui.subject') }}</th><th>IP</th></tr></thead>
            <tbody>@forelse ($this->logs as $l)
                <tr wire:key="l-{{ $l->id }}"><td class="num whitespace-nowrap">{{ $l->created_at?->format('Y-m-d H:i:s') }}</td><td>{{ $l->user?->name ?? '—' }}</td>
                    <td><span class="badge badge--{{ str_contains($l->action, 'void') || str_contains($l->action, 'delete') || str_contains($l->action, 'disabled') ? 'bad' : (str_contains($l->action, 'viewed') ? 'muted' : 'info') }} badge--plain" dir="ltr">{{ $l->action }}</span></td>
                    <td class="num">{{ $l->auditable_type }}{{ $l->auditable_id ? ' #'.$l->auditable_id : '' }}</td><td class="num sub" dir="ltr">{{ $l->ip }}</td></tr>
            @empty<tr><td colspan="5"><div class="empty">{{ __('clinic.ui.empty') }}</div></td></tr>@endforelse</tbody>
        </table></div>
        <div class="simple-pager"><button class="btn btn--sm" wire:click="previousPage" @disabled($this->logs->onFirstPage())>{{ __('clinic.ui.prev') }}</button><button class="btn btn--sm" wire:click="nextPage" @disabled(! $this->logs->hasMorePages())>{{ __('clinic.ui.next') }}</button></div>
    @endif
    </section>

    @if ($editing)
        <div class="scrim" wire:click="close"></div>
        <div class="modal" role="dialog" aria-modal="true" @keydown.escape.window="$wire.close()"><div class="modal__box w-[min(600px,100%)]">
            <div class="card__h"><h2>{{ $editId ? __('clinic.ui.edit_user') : __('clinic.ui.add_user') }}</h2><button class="iconbtn" wire:click="close" aria-label="{{ __('clinic.ui.close') }}"><x-icon name="x" /></button></div>
            @if ($tempPassword)
                <div class="stack p-5">
                    <div class="alert alert--warn"><x-icon name="key" /><span>{{ __('clinic.ui.temp_password') }}</span></div>
                    <div class="rounded-md border border-dashed border-slate-300 p-4 text-center text-xl font-bold tracking-widest num dark:border-slate-600" dir="ltr">{{ $tempPassword }}</div>
                    <div class="sub text-center" dir="ltr">{{ $form['email'] }}</div>
                    <div class="row justify-end"><button class="btn btn--primary" wire:click="close">{{ __('clinic.ui.done') }}</button></div>
                </div>
            @else
                <div class="form">
                    <div class="field"><label>{{ __('clinic.ui.name') }}</label><input class="input" wire:model="form.name">@error('form.name')<div class="err">{{ $message }}</div>@enderror</div>
                    <div class="field"><label>{{ __('clinic.ui.email') }}</label><input class="input" dir="ltr" type="email" wire:model="form.email">@error('form.email')<div class="err">{{ $message }}</div>@enderror</div>
                    <div class="field"><label>{{ __('clinic.ui.phone') }}</label><input class="input num" dir="ltr" wire:model="form.phone">@error('form.phone')<div class="err">{{ $message }}</div>@enderror</div>
                    <div class="field"><label>{{ __('clinic.ui.role') }}</label><select class="select" wire:model="form.role">
                        @foreach ($roles as $r)@if ($r !== \App\Enums\Role::SuperAdmin || $me->isSuperAdmin())<option value="{{ $r->value }}">{{ $r->label() }}</option>@endif @endforeach</select>@error('form.role')<div class="err">{{ $message }}</div>@enderror</div>
                    <div class="field"><label>{{ __('clinic.ui.branch') }}</label><select class="select" wire:model="form.branch_id"><option value="">—</option>@foreach ($this->branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
                    @if (($form['role'] ?? '') === 'doctor' && ! $editId)<div class="field"><div class="hint mt-6">{{ __('clinic.ui.doctor_profile_hint') }}</div></div>@endif
                    <div class="full row justify-end"><button class="btn" wire:click="close">{{ __('clinic.ui.close') }}</button><button class="btn btn--primary" wire:click="save" wire:loading.attr="disabled"><x-icon name="check" />{{ __('clinic.ui.save') }}</button></div>
                </div>
            @endif
        </div></div>
    @endif
</div>

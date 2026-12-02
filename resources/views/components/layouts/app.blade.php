@php
    $user = auth()->user();
    $rtl = app()->getLocale() === 'ar';
    $branchId = \App\Support\CurrentBranch::id();
    $alerts = $user->can('inventory.view') ? \Illuminate\Support\Facades\Cache::remember('alerts:'.$branchId, 60, fn () =>
        \App\Models\StockItem::where('branch_id', $branchId)->expiringSoon()->count() + \App\Models\StockItem::where('branch_id', $branchId)->low()->count()) : 0;
    $branches = $user->isAdmin() ? \Illuminate\Support\Facades\Cache::remember('branches:active', 3600, fn () => \App\Models\Branch::where('is_active', true)->get(['id', 'name_ar', 'name_en'])) : collect();
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.head')
    @livewireStyles
</head>
<body>
<a class="skip" href="#main">{{ __('clinic.ui.skip') }}</a>
<div class="shell" x-data="navState()" :class="{ 'nav-collapsed': collapsed, 'nav-open': open }">
    <aside class="sidebar" aria-label="{{ __('clinic.ui.primary_nav') }}">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand__mark"><x-icon name="logo" class="size-5" /></span>
            <span class="brand__t">DocDesk<small>{{ __('clinic.tagline') }}</small></span>
        </a>
        <nav class="nav">
            @foreach (\App\Support\Navigation::for($user) as $group => $items)
                @if ($group !== '')<div class="nav__group">{{ __('clinic.nav_groups.'.$group) }}</div>@endif
                @foreach ($items as [$route, $key, $icon])
                    <a href="{{ route($route) }}" @if (request()->routeIs($route, $route.'.*')) aria-current="page" @endif title="{{ __('clinic.nav.'.$key) }}">
                        <x-icon :name="$icon" /><span class="nav__t">{{ __('clinic.nav.'.$key) }}</span>
                    </a>
                @endforeach
            @endforeach
        </nav>
        <div class="side-foot">
            <a class="btn" href="{{ route('security') }}"><x-icon name="lock" /><span class="nav__t">{{ __('clinic.ui.security') }}</span></a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="btn"><x-icon name="log-out" /><span class="nav__t">{{ __('clinic.ui.logout') }}</span></button>
            </form>
        </div>
    </aside>
    <div class="scrim md:hidden" x-show="open" x-cloak @click="open = false"></div>

    <div class="main">
        <header class="topbar">
            <button class="iconbtn" type="button" @click="toggle()" aria-label="{{ __('clinic.ui.menu') }}"><x-icon name="panel" /></button>
            @can('patients.view')<livewire:global-search />@else<span class="grow"></span>@endcan
            <span class="grow"></span>

            @if ($user->isAdmin() && $branches->count() > 1)
                <form method="POST" action="{{ route('branch') }}" class="hide-m">@csrf
                    <select name="branch_id" class="select h-9" onchange="this.form.submit()" aria-label="{{ __('clinic.ui.branch') }}">
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}" @selected($b->id === $branchId)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </form>
            @elseif ($user->branch_id)
                <span class="chip hide-m"><x-icon name="building" class="size-3.5" />{{ $user->branch?->name }}</span>
            @endif

            @can('create', \App\Models\Appointment::class)
                <button type="button" class="btn btn--primary" @click="Livewire.dispatch('open-new-appointment')">
                    <x-icon name="plus" /><span class="hide-m">{{ __('clinic.ui.new_appointment') }}</span>
                </button>
            @endcan

            <button type="button" class="iconbtn" @click="toggleTheme()" :aria-label="dark ? @js(__('clinic.ui.light_mode')) : @js(__('clinic.ui.dark_mode'))" :title="dark ? @js(__('clinic.ui.light_mode')) : @js(__('clinic.ui.dark_mode'))">
                <span x-show="!dark"><x-icon name="moon" /></span><span x-show="dark" x-cloak><x-icon name="sun" /></span>
            </button>
            <form method="POST" action="{{ route('locale') }}">@csrf
                <input type="hidden" name="locale" value="{{ $rtl ? 'en' : 'ar' }}">
                <button class="iconbtn w-auto px-2 gap-1 flex items-center font-semibold text-[13px]" type="submit" title="{{ __('clinic.ui.language') }}"><x-icon name="languages" class="size-4" />{{ $rtl ? 'EN' : 'ع' }}</button>
            </form>
            @if ($user->can('inventory.view'))
                <a class="iconbtn" href="{{ route('inventory') }}" aria-label="{{ __('clinic.ui.notifications') }}">
                    <x-icon name="bell" />
                    @if ($alerts > 0)<span class="badge-dot num">{{ $alerts }}</span>@endif
                </a>
            @endif
            <a class="who" href="{{ route('security') }}" title="{{ __('clinic.ui.security') }}">
                <span class="avatar">{{ $user->initials() }}</span>
                <span class="hide-m"><strong class="text-slate-900 dark:text-slate-100">{{ $user->name }}</strong><br><small>{{ $user->role->label() }}</small></span>
            </a>
        </header>

        <main class="canvas" id="main">{{ $slot }}</main>
    </div>
</div>

<livewire:patient-drawer />
@can('create', \App\Models\Appointment::class)<livewire:new-appointment />@endcan
<livewire:prescription-builder />
<livewire:visit-chart />
<livewire:patient-form />
<livewire:portal-account-modal />

@include('partials.overlays')
@livewireScripts
</body>
</html>

{{--
SYSTEM DESIGN:
DocDesk application shell: grouped, ability-filtered sidebar (Deep Slate), sticky top bar (search, branch switch, quick booking,
dark-mode + language toggles, alerts, profile). Direction (RTL/LTR) and lang follow the active locale.

DATA STRUCTURE:
Navigation::GROUPS = ordered map group => [route, i18n key, icon, ability]. Alert badge + branch list cached per branch.
--}}

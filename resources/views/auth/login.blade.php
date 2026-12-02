@php
    $rtl = app()->getLocale() === 'ar';
    $demo = app()->environment('local') ? [
        ['super_admin', 'admin@clinic.test', 'shield'], ['manager', 'manager@clinic.test', 'building'], ['doctor', 'doctor1@clinic.test', 'stethoscope'],
        ['reception', 'reception@clinic.test', 'calendar-check'], ['nurse', 'nurse@clinic.test', 'heart-pulse'], ['accountant', 'accountant@clinic.test', 'wallet'],
    ] : [];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.head', ['title' => __('clinic.ui.login')])
    <style>
        .dd-grid { background-image: linear-gradient(rgba(255,255,255,.07) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.07) 1px, transparent 1px); background-size: 32px 32px; }
        @keyframes dd-float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
        .dd-float { animation: dd-float 6s ease-in-out infinite; }
        .dd-float-2 { animation: dd-float 7s ease-in-out infinite .8s; }
        .dd-float-3 { animation: dd-float 8s ease-in-out infinite 1.6s; }
        @keyframes dd-pulse { 0% { box-shadow: 0 0 0 0 rgba(52,211,153,.6); } 100% { box-shadow: 0 0 0 10px rgba(52,211,153,0); } }
        .dd-live { animation: dd-pulse 1.8s infinite; }
    </style>
</head>
<body class="min-h-screen bg-white dark:bg-slate-950">
<div class="grid min-h-screen lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]" x-data="navState()">

    {{-- ===================== Brand / showcase panel ===================== --}}
    <aside class="relative hidden overflow-hidden bg-gradient-to-br from-primary-700 via-primary-600 to-secondary-700 text-white lg:flex lg:flex-col">
        <div class="dd-grid absolute inset-0"></div>
        <div class="absolute -top-32 -end-32 size-96 rounded-full bg-white/10 blur-3xl"></div>
        <div class="absolute -bottom-40 -start-24 size-[28rem] rounded-full bg-secondary-500/30 blur-3xl"></div>

        <div class="relative z-10 flex flex-1 flex-col justify-between p-12 xl:p-16">
            <div class="flex items-center gap-3">
                <span class="grid size-11 place-items-center rounded-lg bg-white/15 ring-1 ring-white/25 backdrop-blur"><x-icon name="logo" class="size-6" /></span>
                <div><div class="text-xl font-bold tracking-tight">DocDesk</div><div class="text-xs text-white/70">{{ __('clinic.tagline') }}</div></div>
            </div>

            <div class="max-w-xl">
                <span class="inline-flex items-center gap-2 rounded-md bg-white/10 px-3 py-1 text-xs font-semibold ring-1 ring-white/20 backdrop-blur">
                    <span class="dd-live size-2 rounded-full bg-emerald-400"></span>{{ __('clinic.login.badge') }}
                </span>
                <h1 class="mt-5 text-4xl leading-tight font-bold tracking-tight xl:text-5xl">{{ __('clinic.login.headline') }}</h1>
                <p class="mt-4 max-w-lg text-lg text-white/80">{{ __('clinic.login.subline') }}</p>

                {{-- Product preview cards --}}
                <div class="relative mt-10 h-64">
                    <div class="dd-float absolute start-0 top-0 w-72 rounded-lg bg-white p-4 text-slate-800 shadow-2xl shadow-primary-950/40">
                        <div class="mb-3 flex items-center justify-between"><span class="text-sm font-semibold">{{ __('clinic.ui.live_queue') }}</span><span class="badge badge--ok">{{ __('clinic.login.live') }}</span></div>
                        @foreach ([['12', 'م. علي', 'ok', __('clinic.status.checked_in')], ['13', 'ف. محمود', 'warn', __('clinic.status.in_progress')], ['14', 'ي. أحمد', 'info', __('clinic.status.completed')]] as [$t, $n, $tone, $s])
                            <div class="flex items-center gap-2.5 border-t border-slate-100 py-2 text-sm">
                                <span class="tok num text-xs">{{ $t }}</span><span class="grow font-medium">{{ $n }}</span><span class="badge badge--{{ $tone }}">{{ $s }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="dd-float-2 absolute end-0 top-6 w-56 rounded-lg bg-white/95 p-4 text-slate-800 shadow-2xl shadow-primary-950/40">
                        <div class="flex items-center gap-2 text-xs text-slate-500"><span class="grid size-7 place-items-center rounded-md bg-primary-50 text-primary-700"><x-icon name="banknote" class="size-4" /></span>{{ __('clinic.kpi.revenue') }}</div>
                        <div class="mt-2 text-2xl font-bold num">12,450 <span class="text-sm font-medium text-slate-400">{{ __('clinic.kpi.currency') }}</span></div>
                        <div class="mt-3 flex h-12 items-end gap-1.5">
                            @foreach ([40, 65, 50, 80, 60, 92, 74] as $h)<span class="flex-1 rounded-t-[3px] bg-primary-500" style="height: {{ $h }}%"></span>@endforeach
                        </div>
                        <div class="mt-2 flex items-center gap-1 text-xs font-semibold text-emerald-600"><x-icon name="trending-up" class="size-3.5" />+18%</div>
                    </div>
                    <div class="dd-float-3 absolute bottom-0 start-24 flex w-64 items-center gap-3 rounded-lg bg-white/95 p-3.5 text-slate-800 shadow-2xl shadow-primary-950/40">
                        <span class="grid size-10 place-items-center rounded-md bg-secondary-600 text-white"><x-icon name="pill" class="size-5" /></span>
                        <div class="min-w-0"><div class="text-sm font-semibold">{{ __('clinic.login.rx_card') }}</div><div class="text-xs text-slate-500">{{ __('clinic.login.rx_card_d') }}</div></div>
                        <x-icon name="check-circle" class="size-5 text-emerald-500" />
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-4 border-t border-white/15 pt-6 text-sm">
                @foreach ([['lock', 'trust_encrypted'], ['shield-check', 'trust_2fa'], ['history', 'trust_audit']] as [$ic, $k])
                    <div class="flex items-center gap-2 text-white/85"><x-icon :name="$ic" class="size-4 shrink-0" />{{ __('clinic.login.'.$k) }}</div>
                @endforeach
            </div>
        </div>
    </aside>

    {{-- ===================== Sign-in form ===================== --}}
    <main class="relative flex flex-col px-6 py-8 sm:px-12">
        <div class="flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 lg:invisible">
                <span class="grid size-9 place-items-center rounded-lg bg-gradient-to-br from-primary-500 to-primary-700 text-white"><x-icon name="logo" class="size-5" /></span>
                <span class="text-lg font-bold text-slate-900 dark:text-white">DocDesk</span>
            </a>
            <div class="flex items-center gap-1">
                <button type="button" class="iconbtn" @click="toggleTheme()" :aria-label="dark ? @js(__('clinic.ui.light_mode')) : @js(__('clinic.ui.dark_mode'))">
                    <span x-show="!dark"><x-icon name="moon" /></span><span x-show="dark" x-cloak><x-icon name="sun" /></span>
                </button>
                <form method="POST" action="{{ route('locale') }}">@csrf
                    <input type="hidden" name="locale" value="{{ $rtl ? 'en' : 'ar' }}">
                    <button class="btn btn--ghost btn--sm"><x-icon name="languages" class="size-4" />{{ $rtl ? 'English' : 'العربية' }}</button>
                </form>
            </div>
        </div>

        <div class="flex flex-1 items-center justify-center py-10">
            <div class="w-full max-w-[400px]">
                <div class="mb-8">
                    <h2 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('clinic.ui.welcome_back') }} 👋</h2>
                    <p class="mt-2 text-slate-500 dark:text-slate-400">{{ __('clinic.ui.login_hint') }}</p>
                </div>

                @if (session('status'))<div class="alert alert--ok mb-5"><x-icon name="check-circle" class="size-4 mt-0.5" />{{ session('status') }}</div>@endif
                @error('email')<div class="alert alert--bad mb-5" role="alert"><x-icon name="alert-circle" class="size-4 mt-0.5" /><span>{{ $message }}</span></div>@enderror

                <form method="POST" action="{{ url('/login') }}" class="grid gap-5" x-data="{ show: false, caps: false, busy: false }" @submit="busy = true">
                    @csrf
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-300">{{ __('clinic.ui.email') }}</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 start-3 flex items-center text-slate-400"><x-icon name="mail" class="size-[18px]" /></span>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" dir="ltr"
                                   placeholder="name@clinic.com" x-ref="email"
                                   class="input h-12 w-full ps-10 text-[15px] {{ $errors->has('email') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : '' }}">
                        </div>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <label for="password" class="text-sm font-semibold text-slate-700 dark:text-slate-300">{{ __('clinic.ui.password') }}</label>
                            <span class="text-xs text-slate-400">{{ __('clinic.login.forgot') }}</span>
                        </div>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 start-3 flex items-center text-slate-400"><x-icon name="lock" class="size-[18px]" /></span>
                            <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" required autocomplete="current-password" dir="ltr"
                                   placeholder="••••••••••" x-ref="password"
                                   @keyup="caps = $event.getModifierState && $event.getModifierState('CapsLock')"
                                   class="input h-12 w-full ps-10 pe-11 text-[15px]">
                            <button type="button" @click="show = !show" class="absolute inset-y-0 end-1 my-1 grid w-10 place-items-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800"
                                    :aria-label="show ? @js(__('clinic.login.hide')) : @js(__('clinic.login.show'))">
                                <span x-show="!show"><x-icon name="eye" class="size-[18px]" /></span><span x-show="show" x-cloak><x-icon name="ban" class="size-[18px]" /></span>
                            </button>
                        </div>
                        <p x-show="caps" x-cloak class="mt-1.5 flex items-center gap-1 text-xs font-semibold text-amber-600"><x-icon name="alert" class="size-3.5" />{{ __('clinic.login.caps') }}</p>
                    </div>

                    <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600 dark:text-slate-300">
                        <input type="checkbox" name="remember" value="1" class="size-4 rounded accent-primary-600"> {{ __('clinic.ui.remember') }}
                    </label>

                    <button class="btn btn--primary h-12 w-full text-[15px] shadow-lg shadow-primary-600/25" :disabled="busy">
                        <svg x-show="busy" x-cloak class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 1-10 10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                        <span x-text="busy ? @js(__('clinic.login.signing_in')) : @js(__('clinic.ui.login'))">{{ __('clinic.ui.login') }}</span>
                        <span x-show="!busy"><x-icon name="arrow-right" class="size-4 rtl:rotate-180" /></span>
                    </button>

                    @if ($demo)
                        <div class="rounded-lg border border-dashed border-slate-300 p-3.5 dark:border-slate-700">
                            <div class="mb-2.5 flex items-center gap-1.5 text-xs font-semibold text-slate-500"><x-icon name="info" class="size-3.5" />{{ __('clinic.login.demo') }}</div>
                            <div class="grid grid-cols-2 gap-1.5 sm:grid-cols-3">
                                @foreach ($demo as [$role, $email, $icon])
                                    <button type="button" class="chip justify-start py-1.5 transition-colors hover:border-primary-400 hover:text-primary-700 dark:hover:text-primary-300"
                                            @click="$refs.email.value = @js($email); $refs.password.value = 'Clinic@12345'; $refs.password.focus()">
                                        <x-icon :name="$icon" class="size-3.5" />{{ __('clinic.roles.'.$role) }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </form>

                <div class="mt-8 flex items-center justify-center gap-2 text-xs text-slate-400">
                    <x-icon name="shield-check" class="size-4 text-emerald-500" />{{ __('clinic.login.secure') }}
                </div>
            </div>
        </div>

        <footer class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
            <span>© {{ date('Y') }} DocDesk</span>
            <span>{{ __('clinic.tagline') }}</span>
        </footer>
    </main>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</body>
</html>

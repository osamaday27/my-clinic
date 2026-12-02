<x-layouts.guest>
    <div class="card">
        <h1 class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('clinic.ui.welcome_back') }}</h1>
        <p class="sub mt-1">{{ __('clinic.ui.login_hint') }}</p>
        <form method="POST" action="{{ url('/login') }}" class="stack mt-5">
            @csrf
            <div class="field">
                <label for="email">{{ __('clinic.ui.email') }}</label>
                <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" dir="ltr">
                @error('email')<div class="err" role="alert">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="password">{{ __('clinic.ui.password') }}</label>
                <input class="input" id="password" name="password" type="password" required autocomplete="current-password" dir="ltr">
            </div>
            <label class="row text-[13px] text-slate-600 dark:text-slate-300"><input type="checkbox" name="remember" value="1" class="size-4 rounded accent-primary-600"> {{ __('clinic.ui.remember') }}</label>
            <button class="btn btn--primary w-full">{{ __('clinic.ui.login') }}</button>
        </form>
    </div>
    <form method="POST" action="{{ route('locale') }}" class="mt-3 text-center">@csrf
        <input type="hidden" name="locale" value="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}">
        <button class="btn btn--ghost btn--sm"><x-icon name="languages" class="size-4" />{{ __('clinic.ui.language') }}</button>
    </form>
</x-layouts.guest>

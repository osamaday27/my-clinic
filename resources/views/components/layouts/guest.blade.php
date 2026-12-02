<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.head')
</head>
<body>
<main class="auth">
    <div class="w-full max-w-[420px]">
        <div class="mb-6 flex items-center justify-center gap-2.5">
            <span class="grid size-11 place-items-center rounded-lg bg-gradient-to-br from-primary-500 to-primary-700 text-white shadow-sm"><x-icon name="logo" class="size-6" /></span>
            <span class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">DocDesk</span>
        </div>
        {{ $slot }}
        <p class="mt-6 text-center text-xs text-slate-500">{{ __('clinic.tagline') }}</p>
    </div>
</main>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</body>
</html>
